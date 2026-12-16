<?php

namespace App\Services;

use App\Support\VerificationTools;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AchievementCalculator
{
    private ?string $qc2DateColumn = null;

    public function __construct(
        private string $company = 'HAMATETSU',
        private string $jenis = 'verifikasi',
    ) {
        $verificationOnly = ['verifikasi_qc2', 'kalibrasi_eksternal'];

        if ($this->company === 'NISSO GIKEN' && in_array($this->jenis, $verificationOnly, true)) {
            $this->jenis = 'verifikasi';
        }
    }

    private function scheduleTable(): string
    {
        return match ($this->jenis) {
            'verifikasi_qc2' => 'verifikasi_qc2',
            'kalibrasi' => 'kalibrasi_internal_list_ups',
            'kalibrasi_eksternal' => 'external_calibration_list_ups',
            default => 'verifikasi_internal_schedules',
        };
    }

    private function scheduleQuery(): \Illuminate\Database\Query\Builder
    {
        $query = DB::table($this->scheduleTable());

        // Tabel list up external calibration tidak punya kolom company.
        if ($this->jenis !== 'kalibrasi_eksternal') {
            $query->where('company', $this->company);
        }

        return $query;
    }
        

    public function toolNames(int $year): array
    {
        $names = $this->company === 'HAMATETSU' && $this->jenis === 'verifikasi'
            ? VerificationTools::sheets()
            : [];
        $names = array_merge(
            $names,
            $this->scheduleQuery()
                ->where('tahun', $year)
                ->whereNotNull('tool_name')
                ->distinct()
                ->orderBy('tool_name')
                ->pluck('tool_name')
                ->all(),
            DB::table('tool_targets')
                ->where('tahun', $year)
                ->where('company', $this->company)
                ->where('jenis', $this->jenis)
                ->whereNotNull('tool_name')
                ->distinct()
                ->orderBy('tool_name')
                ->pluck('tool_name')
                ->all(),
        );

        $tools = [];
        foreach ($names as $name) {
            $tool = VerificationTools::canonical((string) $name);
            if ($tool !== '' && $tool !== 'SEMUA' && ! in_array($tool, $tools, true)) {
                $tools[] = $tool;
            }
        }

        return $tools;
    }

    private function dateColumn(int $month): string
    {
        if ($this->jenis === 'verifikasi_qc2') {
            if ($this->qc2DateColumn === null) {
                $this->qc2DateColumn = Schema::hasColumn('verifikasi_qc2', 'period1_verification_date')
                    ? 'period1_verification_date'
                    : 'verification_date';
            }

            return $this->qc2DateColumn;
        }

        if ($this->jenis === 'kalibrasi_eksternal') {
            return 'calibration_date';
        }

        if ($this->jenis === 'kalibrasi') {
            return $month <= 6 ? 'calibration_date' : 'period2_calibration_date';
        }

        return $month <= 6 ? 'period1_verification_date' : 'period2_verification_date';
    }

    /** Hitung item per tool dalam rentang hari pada satu bulan. */
    private function countByTool(int $year, int $month, int $fromDay, int $toDay): array
    {
        $start = sprintf('%04d-%02d-%02d', $year, $month, $fromDay);
        $end   = sprintf('%04d-%02d-%02d', $year, $month, $toDay);

        $rows = $this->scheduleQuery()
            ->select('tool_name', DB::raw('COUNT(*) as n'))
            ->where('tahun', $year)
            ->whereBetween($this->dateColumn($month), [$start, $end])
            ->groupBy('tool_name')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $tool = VerificationTools::canonical($row->tool_name);
            $out[$tool] = ($out[$tool] ?? 0) + (int) $row->n;
        }
        return $out;
    }

    /** [tool][bulan] => jumlah verifikasi */
    public function actualByToolAndMonth(int $year): array
    {
        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $lastDay = (int) date('t', strtotime(sprintf('%04d-%02d-01', $year, $m)));
            foreach ($this->countByTool($year, $m, 1, $lastDay) as $tool => $n) {
                $result[$tool][$m] = $n;
            }
        }
        return $result;
    }

    /** [tool][minggu] => jumlah verifikasi */
    private function actualByToolWeek(int $year, int $month, array $periods): array
    {
        $result = [];
        foreach ($periods as $week => $period) {
            $rows = $this->countByTool($year, $month, $period['from_day'], $period['to_day']);
            foreach ($rows as $tool => $count) {
                $result[$tool][$week] = $count;
            }
        }

        return $result;
    }

    /** @return array{monthly: array, weekly: array, annual: array, weekly_before: array, annual_before: array} */
    private function targets(int $year): array
    {
        $monthly = [];
        $weekly  = [];
        $annual = [];
        $weeklyBefore = [];
        $annualBefore = [];
        foreach (DB::table('tool_targets')
            ->where('tahun', $year)
            ->where('company', $this->company)
            ->where('jenis', $this->jenis)
            ->get() as $t) {
            $tool = VerificationTools::canonical($t->tool_name);
            $m    = (int) $t->bulan;
            $week = (int) $t->minggu_ke;
            if ($m === 0) {
                $annual[$tool] = (int) $t->target_qty;
                $annualBefore[$tool] = $t->before_qty === null ? null : (int) $t->before_qty;
            } elseif ($week === 0) {
                $monthly[$tool][$m] = (int) $t->target_qty;
            } else {
                $weekly[$tool][$m][$week] = (int) $t->target_qty;
                $weeklyBefore[$tool][$m][$week] = $t->before_qty === null ? null : (int) $t->before_qty;
            }
        }

        return [
            'monthly' => $monthly,
            'weekly' => $weekly,
            'annual' => $annual,
            'weekly_before' => $weeklyBefore,
            'annual_before' => $annualBefore,
        ];
    }

    public function weekPeriods(int $year, int $month): array
    {
        $rows = DB::table('achievement_week_periods')
            ->where('tahun', $year)
            ->where('bulan', $month)
            ->where('company', $this->company)
            ->where('jenis', $this->jenis)
            ->orderBy('minggu_ke')
            ->get();

        if ($rows->isNotEmpty()) {
            $periods = [];
            foreach ($rows as $row) {
                $periods[(int) $row->minggu_ke] = [
                    'from_day' => (int) $row->from_day,
                    'to_day' => (int) $row->to_day,
                ];
            }

            return $periods;
        }

        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
        $periods = [];
        $rangesByCompany = config('verification_tools.default_week_ranges_by_company', []);
        $defaultRanges = $rangesByCompany[$this->company] ?? config('verification_tools.default_week_ranges');
        foreach ($defaultRanges as $index => [$fromDay, $toDay]) {
            if ($fromDay > $daysInMonth) {
                break;
            }

            $periods[$index + 1] = [
                'from_day' => $fromDay,
                'to_day' => min($toDay, $daysInMonth),
            ];
        }

        return $periods;
    }

    /** @return array{annual: int, annual_before: int, monthly: int, weeks: array<int, array{from_day: int, to_day: int, target_qty: int, before_qty: int}>} */
    public function targetGrid(int $year, string $toolName, int $month): array
    {
        $targets = $this->targets($year);
        $toolName = VerificationTools::canonical($toolName);
        $periods = $this->weekPeriods($year, $month);
        $actual = $this->actualByToolWeek($year, $month, $periods);
        $weeks = [];

        foreach ($periods as $week => $period) {
            $target = $targets['weekly'][$toolName][$month][$week] ?? 0;
            $weeks[$week] = $period + [
                'target_qty' => $target,
                'before_qty' => $targets['weekly_before'][$toolName][$month][$week]
                    ?? ($target - ($actual[$toolName][$week] ?? 0)),
            ];
        }

        $annual = $this->annualBreakdown($year)[$toolName];

        return [
            'annual' => $annual['plan'],
            'annual_before' => $annual['before'],
            'monthly' => $targets['monthly'][$toolName][$month] ?? 0,
            'weeks' => $weeks,
        ];
    }

    /** PLAN bulanan diatur terpisah; BEFORE = PLAN - ACTUAL. */
    public function monthlyBreakdown(int $year): array
    {
        $monthly = $this->targets($year)['monthly'];
        $actual = $this->actualByToolAndMonth($year);

        $out = [];
        $tools = $this->toolNames($year);
        foreach ($tools as $tool) {
            for ($m = 1; $m <= 12; $m++) {
                $plan = $monthly[$tool][$m] ?? 0;
                $act    = $actual[$tool][$m] ?? 0;

                $out[$tool][$m] = [
                    'plan'   => $plan,
                    'actual' => $act,
                    'before' => $plan - $act,
                ];
            }
        }

        for ($m = 1; $m <= 12; $m++) {
            $act = 0;
            foreach ($tools as $tool) {
                $act += $actual[$tool][$m] ?? 0;
            }
            $plan = $monthly['SEMUA'][$m] ?? 0;
            $out['SEMUA'][$m] = [
                'plan' => $plan,
                'actual' => $act,
                'before' => $plan - $act,
            ];
        }

        return $out;
    }

    /** Target tahunan dapat diatur terpisah dari total target bulanan. */
    public function annualBreakdown(int $year): array
    {
        $targets = $this->targets($year);
        $monthlyActual = $this->actualByToolAndMonth($year);
        $out = [];

        $tools = $this->toolNames($year);
        foreach ($tools as $tool) {
            $monthlyPlan = array_sum($targets['monthly'][$tool] ?? []);
            $plan = $targets['annual'][$tool] ?? $monthlyPlan;
            $actual = array_sum($monthlyActual[$tool] ?? []);
            $out[$tool] = [
                'plan' => $plan,
                'actual' => $actual,
                'before' => $targets['annual_before'][$tool] ?? ($plan - $actual),
            ];
        }

        $monthlyPlan = array_sum($targets['monthly']['SEMUA'] ?? []);
        $plan = $targets['annual']['SEMUA'] ?? $monthlyPlan;
        $actual = 0;
        foreach ($tools as $tool) {
            $actual += $out[$tool]['actual'];
        }
        $out['SEMUA'] = [
            'plan' => $plan,
            'actual' => $actual,
            'before' => $targets['annual_before']['SEMUA'] ?? ($plan - $actual),
        ];

        return $out;
    }

    /** Target dan aktual mingguan dipisahkan per tool, sesuai rentang tanggal bulan yang dipilih. */
    public function weeklyBreakdown(int $year, int $month): array
    {
        $targets = $this->targets($year);
        $periods = $this->weekPeriods($year, $month);
        $actual = $this->actualByToolWeek($year, $month, $periods);

        $out = [];
        $tools = $this->toolNames($year);
        foreach ($tools as $tool) {
            foreach ($periods as $week => $period) {
                $plan = $targets['weekly'][$tool][$month][$week] ?? 0;
                $count = $actual[$tool][$week] ?? 0;
                $out[$tool][$week] = [
                    'from_day' => $period['from_day'],
                    'to_day' => $period['to_day'],
                    'plan' => $plan,
                    'actual' => $count,
                    'before' => $targets['weekly_before'][$tool][$month][$week] ?? ($plan - $count),
                ];
            }
        }

        foreach ($periods as $week => $period) {
            $count = 0;
            foreach ($tools as $tool) {
                $count += $actual[$tool][$week] ?? 0;
            }
            $plan = $targets['weekly']['SEMUA'][$month][$week] ?? 0;
            $out['SEMUA'][$week] = [
                'from_day' => $period['from_day'],
                'to_day' => $period['to_day'],
                'plan' => $plan,
                'actual' => $count,
                'before' => $targets['weekly_before']['SEMUA'][$month][$week] ?? ($plan - $count),
            ];
        }

        return $out;
    }
}