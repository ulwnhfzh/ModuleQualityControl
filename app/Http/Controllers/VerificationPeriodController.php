<?php

namespace App\Http\Controllers;

use App\Models\InternalVerificationSchedule;
use App\Models\InternalCalibrationListUp;
use App\Models\Qc2Verification;
use App\Models\ProductionData;
use App\Exports\VerificationPeriod\VerificationPeriodExport;
use App\Exports\VerificationPeriod\VerificationPeriodWorkbookExport;
use App\Exports\ExternalCalibration\ExternalListUpSheet;
use App\Imports\VerificationPeriod\VerificationPeriodImport;
use App\Imports\InternalCalibration\InternalCalibrationListUpImport;
use App\Imports\Shared\AnnualStatusWorkbookImport;
use App\Imports\Verification\VerificationWorkbookRouter;
use App\Imports\Qc2\Qc2VerificationImport;
use App\Imports\Qc2\Qc2StockWorkbookImport;
use App\Exports\Qc2\Qc2VerificationWorkbookExport;
use App\Exports\Qc2\Qc2VerificationExport;
use App\Imports\Shared\SpreadsheetImportHeaders;
use App\Imports\Shared\SpreadsheetInput;
use App\Imports\Shared\SpreadsheetSheetSelector;
use App\Services\ListUpNgStatusSynchronizer;
use App\Services\AchievementCalculator;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VerificationPeriodController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100',
            'jenis' => 'nullable|in:kalibrasi,verifikasi,verifikasi_qc2',
            'company' => 'nullable|in:HAMATETSU,NISSO GIKEN',
            'tool_name' => 'nullable|string|max:255',
            'shop' => 'nullable|string|max:100',
        ]);
        $tahun = (int) ($filters['tahun'] ?? date('Y'));
        $jenis = $filters['jenis'] ?? 'verifikasi';
        $company = $filters['company'] ?? 'HAMATETSU';
        if ($company === 'NISSO GIKEN' && $jenis === 'verifikasi_qc2') {
            $jenis = 'verifikasi';
        }
        $toolName = trim($filters['tool_name'] ?? '');
        $showShop = $company !== 'NISSO GIKEN';
        $shop = $showShop ? ($filters['shop'] ?? '') : '';
        if ($jenis === 'verifikasi_qc2') {
            $toolNameList = $this->productionToolNameOptions($tahun, $shop);
            if ($toolName !== '' && !$toolNameList->contains($toolName)) {
                $toolName = '';
            }
        }

        if ($jenis === 'kalibrasi') {
            $query = InternalCalibrationListUp::query()->where('tahun', $tahun)->where('company', $company);
            $shops = (clone $query)->whereNotNull('shop')->where('shop', '<>', '')
                ->distinct()->orderBy('shop')->pluck('shop');
            $shops = $this->mergeProductionShopOptions($tahun, $shops);
            $toolNameList = $this->scheduleToolNameOptions(clone $query, $shop);
            if ($toolName !== '' && !$toolNameList->contains($toolName)) {
                $toolName = '';
            }
            if ($toolName !== '') $query->where('tool_name', $toolName);
            if ($shop !== '') $query->where('shop', $shop);
            $schedules = $query->orderBy('tool_name')->orderBy('id')->simplePaginate(100)->withQueryString();
            return view('verification.period.calibration', compact('schedules', 'tahun', 'jenis', 'company', 'shops', 'toolNameList', 'toolName', 'shop'));
        }

        if ($jenis === 'verifikasi_qc2') {
            $query = Qc2Verification::where('tahun', $tahun)->where('company', $company);
            $shops = (clone $query)->whereNotNull('shop')->where('shop', '<>', '')
                ->distinct()->orderBy('shop')->pluck('shop');
            $shops = $this->mergeProductionShopOptions($tahun, $shops);
            if ($toolName !== '') $query->where('tool_name', $toolName);
            if ($shop !== '') $query->where('shop', $shop);
            $schedules = $query->orderBy('tool_name')->orderBy('id')->simplePaginate(100)->withQueryString();
            return view('verification.period.qc2-verification', compact('schedules', 'tahun', 'jenis', 'company', 'shops', 'toolNameList', 'toolName', 'shop'));
        }

        $query = InternalVerificationSchedule::query()
            ->where('tahun', $tahun)
            ->where('company', $company);
        $shops = $showShop
            ? (clone $query)->whereNotNull('shop')->where('shop', '<>', '')
                ->distinct()->orderBy('shop')->pluck('shop')
            : collect();
        if ($showShop) {
            $shops = $this->mergeProductionShopOptions($tahun, $shops);
        }
        $toolNameList = $this->scheduleToolNameOptions(clone $query, $shop);
        if ($toolName !== '' && !$toolNameList->contains($toolName)) {
            $toolName = '';
        }
        if ($toolName !== '') $query->where('tool_name', $toolName);
        if ($shop !== '') $query->where('shop', $shop);
        $schedules = $query->orderBy('tool_name')->orderBy('id')->simplePaginate(100)->withQueryString();
        $types = InternalVerificationSchedule::whereNotNull('tool_type')
            ->where('tool_type', '<>', '')
            ->distinct()
            ->orderBy('tool_type')
            ->pluck('tool_type');

        return view('verification.period.index', compact('schedules', 'tahun', 'types', 'jenis', 'company', 'shops', 'toolNameList', 'toolName', 'shop', 'showShop'));
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     * @param Builder<TModel> $query
     */
    private function scheduleToolNameOptions(Builder $query, string $shop): Collection
    {
        if ($shop !== '') {
            $query->where('shop', $shop);
        }

        return $query->whereNotNull('tool_name')
            ->where('tool_name', '<>', '')
            ->distinct()
            ->orderBy('tool_name')
            ->pluck('tool_name');
    }

    private function productionToolNameOptions(int $year, string $shop): Collection
    {
        $query = ProductionData::query()
            ->where('year', $year)
            ->where('is_year_template', false)
            ->whereNotNull('tool_name')
            ->where('tool_name', '<>', '');

        if ($shop !== '') {
            $divisions = in_array(mb_strtoupper(trim($shop)), ['LSCC', 'L.SCC', 'LINE SCC'], true)
                ? ['LSCC', 'L.SCC', 'LINE SCC']
                : [$shop];
            $query->whereIn('division', $divisions);
        }

        return $query->distinct()->orderBy('tool_name')->pluck('tool_name');
    }

    // ==========================================
    // METHOD KALIBRASI INTERNAL
    // ==========================================

    public function internalCalibrationCreate(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = $this->validatedCompany($request);
        $tools = $this->productionToolsForYear($tahun);
        $types = InternalCalibrationListUp::whereNotNull('tool_type')->where('tool_type', '<>', '')
            ->distinct()->orderBy('tool_type')->pluck('tool_type');
        $shops = InternalCalibrationListUp::whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $shops = $this->mergeProductionShopOptions($tahun, $shops);

        $toolsWithTypes = $this->getToolsWithTypes('kalibrasi_internal_list_ups', $tahun);

        return view('verification.period.calibration-form', compact('tahun', 'company', 'tools', 'types', 'shops', 'toolsWithTypes'));
    }

    public function internalCalibrationStore(Request $request)
    {
        $data = $this->validatedCalibrationData($request);
        $schedule = InternalCalibrationListUp::create($data);
        app(ListUpNgStatusSynchronizer::class)->syncTarget('internal_calibration', $schedule->id);
        if ($request->input('save_mode') === 'another') {
            return redirect()->route('verifikasi.periode.kalibrasi.create', ['tahun' => $data['tahun'], 'company' => $data['company']])
                ->with('success', 'Jadwal berhasil disimpan. Lanjutkan input berikutnya.');
        }
        return redirect()->route('verifikasi.periode.index', ['tahun' => $data['tahun'], 'jenis' => 'kalibrasi', 'company' => $data['company']])
            ->with('success', 'Jadwal kalibrasi internal berhasil ditambahkan.');
    }

    public function internalCalibrationEdit(InternalCalibrationListUp $schedule)
    {
        $tahun = $schedule->tahun; $company = $schedule->company;
        $tools = $this->productionToolsForYear($tahun, $schedule->tool_name);
        $types = InternalCalibrationListUp::whereNotNull('tool_type')->where('tool_type', '<>', '')
            ->distinct()->orderBy('tool_type')->pluck('tool_type');
        $shops = InternalCalibrationListUp::whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $shops = $this->mergeProductionShopOptions($tahun, $shops);
        $toolsWithTypes = $this->getToolsWithTypes('kalibrasi_internal_list_ups', $tahun);

        return view('verification.period.calibration-form', compact('schedule', 'tahun', 'company', 'tools', 'types', 'shops', 'toolsWithTypes'));
    }

    public function internalCalibrationUpdate(Request $request, InternalCalibrationListUp $schedule)
    {
        $data = $this->validatedCalibrationData($request);
        $schedule->update($data);
        app(ListUpNgStatusSynchronizer::class)->syncTarget('internal_calibration', $schedule->id);
        return redirect()->route('verifikasi.periode.index', ['tahun' => $schedule->tahun, 'jenis' => 'kalibrasi', 'company' => $schedule->company])
            ->with('success', 'Jadwal kalibrasi internal berhasil diperbarui.');
    }

    public function internalCalibrationDestroy(InternalCalibrationListUp $schedule)
    {
        $tahun = $schedule->tahun;
        $schedule->delete();
        app(ListUpNgStatusSynchronizer::class)->syncTarget('internal_calibration', $schedule->id);
        return redirect()->route('verifikasi.periode.index', ['tahun' => $tahun, 'jenis' => 'kalibrasi', 'company' => $schedule->company])
            ->with('success', 'Jadwal kalibrasi internal berhasil dihapus.');
    }

    public function internalCalibrationImportForm(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = $this->validatedCompany($request);
        return view('verification.period.calibration-import', compact('tahun', 'company'));
    }

    public function internalCalibrationImport(Request $request)
    {
        $data = $request->validate([
            'tahun' => 'required|integer|between:2000,2100',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);
        $annualImport = null;
        try {
            $path = $request->file('file')->getRealPath();
            if (AnnualStatusWorkbookImport::supports($path, 'internal_calibration', (int) $data['tahun'])) {
                $annualImport = new AnnualStatusWorkbookImport($path, 'internal_calibration', (int) $data['tahun'], $data['company']);
                $annualImport->import($path);
            } else {
                $import = SpreadsheetSheetSelector::forHeaders(
                    $request->file('file'),
                    [
                        SpreadsheetImportHeaders::TOOL_NAME,
                        SpreadsheetImportHeaders::TYPE,
                        ['calibration_date', 'tanggal_kalibrasi'],
                        ['next_calibration_date', 'next_calibration', 'tanggal_kalibrasi_berikutnya'],
                    ],
                    fn (int $rowHeader) => new InternalCalibrationListUpImport((int) $data['tahun'], $data['company'], $rowHeader),
                );
                Excel::import($import, $request->file('file'));
            }
        } catch (\Throwable $exception) {
            return back()->withInput()->withErrors(['file' => 'Import dibatalkan: ' . $exception->getMessage()]);
        }
        app(ListUpNgStatusSynchronizer::class)->syncYear((int) $data['tahun']);
        $message = 'List Up Kalibrasi Internal berhasil diimpor.';
        if ($annualImport !== null) {
            $message .= ' Baris diproses: ' . $annualImport->getImportedCount()
                . '; konflik status dilewati: ' . $annualImport->getSkippedConflictCount()
                . '; status OK dipertahankan: ' . $annualImport->getProtectedOkCount()
                . '; tanggal tidak valid dilewati: ' . count($annualImport->getSkippedInvalidRows()) . '.';
        }
        return redirect()->route('verifikasi.periode.index', ['tahun' => $data['tahun'], 'jenis' => 'kalibrasi', 'company' => $data['company']])
            ->with('success', $message);
    }

    public function internalCalibrationExport(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = $this->validatedCompany($request);
        $label = $company === 'NISSO GIKEN' ? 'NISSHO GIKEN' : 'HAMATETSU';

        return Excel::download(
            $this->internalListUpWorkbook($tahun, $company),
            "LIST UP KALIBRASI INTERNAL {$label} {$tahun}.xlsx"
        );
    }

    /**
     * HAMATETSU: satu sheet per nama alat.
     * NISSHO GIKEN: satu sheet "ITEM AFTER UPDATE" berisi semua item, mengikuti Excel acuan.
     */
    private function internalListUpWorkbook(int $tahun, string $company): WithMultipleSheets
    {
        $items = InternalCalibrationListUp::where('tahun', $tahun)
            ->where('company', $company)
            ->orderBy('tool_name')
            ->orderBy('id')
            ->get();

        $sheets = [];

        if ($company === 'NISSO GIKEN') {
            $sheets[] = ExternalListUpSheet::internal(
                'ITEM AFTER UPDATE',
                $tahun,
                $this->internalListRows($items),
                heading: 'LIST UP INTERNAL CALIBRATION',
                subtitle: 'PT. NISSHO GIKEN INDONESIA',
                tabColor: null,
            );
        } else {
            $usedTitles = [];

            foreach ($items->groupBy(fn ($item) => trim((string) $item->tool_name) ?: '-') as $toolName => $group) {
                $sheets[] = ExternalListUpSheet::internal(
                    $this->uniqueSheetTitle((string) $toolName, $usedTitles),
                    $tahun,
                    $this->internalListRows($group),
                );
            }
        }

        // Workbook tanpa data tetap menghasilkan satu sheet kosong dengan header.
        if ($sheets === []) {
            $sheets[] = ExternalListUpSheet::internal(
                'LIST UP',
                $tahun,
                collect(),
                heading: $company === 'NISSO GIKEN' ? 'LIST UP INTERNAL CALIBRATION' : 'LIST UP KALIBRASI INTERNAL',
                subtitle: $company === 'NISSO GIKEN' ? 'PT. NISSHO GIKEN INDONESIA' : 'PT HAMATETSU INDONESIA',
                tabColor: $company === 'NISSO GIKEN' ? null : '7030A0',
            );
        }

        return new class($sheets) implements WithMultipleSheets {
            public function __construct(private array $sheets) {}

            public function sheets(): array
            {
                return $this->sheets;
            }
        };
    }

    /** Mengubah item kalibrasi internal menjadi baris untuk ExternalListUpSheet. 
    * @param Collection<int, InternalCalibrationListUp> $items
    * @return Collection<int, object>
    */
    private function internalListRows(Collection $items): Collection
    {
        return $items->map(fn ($item) => (object) [
            'tool_name' => $item->tool_name,
            'tool_type' => $item->tool_type,
            'specification' => $item->specification,
            'serial_number' => $item->serial_number,
            'registration_number' => $item->registration_number,
            'shop' => $item->shop,
            'calibration_date' => $item->calibration_date,
            // sama dengan rumus Excel: EDATE(tanggal, 12) - 1
            'next_calibration_date' => $item->next_calibration_date
                ?? $item->calibration_date?->copy()->addMonthsNoOverflow(12)->subDay(),
            'jgm' => $item->jgm,
            'note' => null,
        ])->values();
    }

    /** Nama sheet Excel: maksimal 31 karakter, tanpa \ / ? * [ ] :, dan tidak boleh sama. */
    private function uniqueSheetTitle(string $name, array &$used): string
    {
        $base = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], '-', $name)) ?: 'Sheet';
        $title = mb_substr($base, 0, 31);
        $n = 2;

        while (in_array(mb_strtolower($title), $used, true)) {
            $suffix = ' ' . $n++;
            $title = mb_substr($base, 0, 31 - mb_strlen($suffix)) . $suffix;
        }

        $used[] = mb_strtolower($title);

        return $title;
    }

    public function internalCalibrationExportPdf(Request $request)
    {
        return $this->downloadPeriodPdf($request, InternalCalibrationListUp::class, 'Jadwal Kalibrasi Internal', [
            ['label' => 'Tool Name', 'key' => 'tool_name'],
            ['label' => 'Type', 'key' => 'tool_type'],
            ['label' => 'Specification', 'key' => 'specification'],
            ['label' => 'Serial No.', 'key' => 'serial_number'],
            ['label' => 'Registration No.', 'key' => 'registration_number'],
            ['label' => 'Shop', 'key' => 'shop'],
            ['label' => 'Calibration Date', 'key' => 'calibration_date'],
            ['label' => 'Next Calibration Date', 'key' => 'next_calibration_date'],
            ['label' => 'JGM', 'key' => 'jgm'],
            ['label' => 'Period 2 Calibration Date', 'key' => 'period2_calibration_date'],
            ['label' => 'Period 2 Next Calibration Date', 'key' => 'period2_next_calibration_date'],
            ['label' => 'Period 2 JGM', 'key' => 'period2_jgm'],
        ], 'list-up-kalibrasi-internal');
    }

    // ==========================================
    // METHOD VERIFIKASI INTERNAL
    // ==========================================

    public function achievement(Request $request)
    {
        $filters = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100',
            'bulan' => 'nullable|integer|between:1,12',
            'company' => 'nullable|in:HAMATETSU,NISSO GIKEN',
            'jenis' => 'nullable|in:verifikasi,verifikasi_qc2,kalibrasi,kalibrasi_eksternal',
        ]);
        $tahun = (int) ($filters['tahun'] ?? date('Y'));
        $selectedMonth = (int) ($filters['bulan'] ?? date('n'));
        $company = $filters['company'] ?? 'HAMATETSU';
        $jenis = $filters['jenis'] ?? 'verifikasi';
        if ($company === 'NISSO GIKEN' && in_array($jenis, ['verifikasi_qc2', 'kalibrasi_eksternal'], true)) {
            $jenis = 'verifikasi';
        }
        $calculator = new AchievementCalculator($company, $jenis);
        $tools = $calculator->toolNames($tahun);
        $toolFilter = $request->validate([
            'tool' => ['nullable', 'string', Rule::in(array_merge(['SEMUA'], $tools))],
        ]);
        $selected = (string) ($toolFilter['tool'] ?? 'SEMUA');
        $list = [$selected];

        $monthly = $calculator->monthlyBreakdown($tahun);
        $weekly = $calculator->weeklyBreakdown($tahun, $selectedMonth);
        $weeks = $calculator->weekPeriods($tahun, $selectedMonth);

        $month = [];
        for ($m = 1; $m <= 12; $m++) {
            $plan = $actual = 0;
            foreach ($list as $t) {
                $plan += $monthly[$t][$m]['plan'];
                $actual += $monthly[$t][$m]['actual'];
            }
            $month[$m] = $this->figures($plan, $actual);
        }

        $annual = $calculator->annualBreakdown($tahun)[$selected];
        $week = [];
        foreach ($weeks as $weekNumber => $period) {
            $plan = $actual = $before = 0;
            foreach ($list as $t) {
                $plan += $weekly[$t][$weekNumber]['plan'];
                $actual += $weekly[$t][$weekNumber]['actual'];
                $before += $weekly[$t][$weekNumber]['before'];
            }
            $week[$weekNumber] = $this->figures($plan, $actual, $before) + $period;
        }

        return view('verification.achievement', [
            'tahun' => $tahun,
            'company' => $company,
            'jenis' => $jenis,
            'jenisLabel' => match ($jenis) {
                'verifikasi_qc2' => 'Verifikasi Stock QA',
                'kalibrasi' => 'Kalibrasi Internal',
                'kalibrasi_eksternal' => 'External Calibration',
                default => 'Verifikasi Reguler',
            },
            'selectedMonth' => $selectedMonth,
            'daysInMonth' => cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $tahun),
            'tools' => $tools,
            'selected' => $selected,
            'weeks' => $weeks,
            'targetGrid' => $calculator->targetGrid($tahun, $selected, $selectedMonth),
            'month' => $month,
            'week' => $week,
            'total1' => $this->rangeTotal($month, 1, 6),
            'total2' => $this->rangeTotal($month, 7, 12),
            'totalYear' => $this->figures($annual['plan'], $annual['actual'], $annual['before']),
            'labels' => ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'],
        ]);
    }

    public function updateAchievementTargets(Request $request)
    {
        $rules = [
            'tahun' => 'required|integer|between:2000,2100',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
            'jenis' => 'nullable|in:verifikasi,verifikasi_qc2,kalibrasi,kalibrasi_eksternal',
            'bulan' => 'required|integer|between:1,12',
            'annual_target' => 'required|integer|min:0|max:1000000',
            'annual_before' => 'required|integer|min:-1000000|max:1000000',
            'monthly_target' => 'required|integer|min:0|max:1000000',
            'weeks' => 'required|array|min:1|max:6',
            'weeks.*.from_day' => 'required|integer|min:1|max:31',
            'weeks.*.to_day' => 'required|integer|min:1|max:31',
            'weeks.*.target_qty' => 'required|integer|min:0|max:1000000',
            'weeks.*.before_qty' => 'required|integer|min:-1000000|max:1000000',
        ];

        $data = $request->validate($rules);
        $data['jenis'] = $data['jenis'] ?? 'verifikasi';
        if ($data['company'] === 'NISSO GIKEN'
            && in_array($data['jenis'], ['verifikasi_qc2', 'kalibrasi_eksternal'], true)) {
                $data['jenis'] = 'verifikasi';
            }
        $availableTools = (new AchievementCalculator($data['company'], $data['jenis']))->toolNames((int) $data['tahun']);
        $data['tool'] = $request->validate([
            'tool' => ['required', 'string', Rule::in(array_merge(['SEMUA'], $availableTools))],
        ])['tool'];
        $weeks = array_values($data['weeks']);
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $data['bulan'], (int) $data['tahun']);
        $nextDay = 1;
        foreach ($weeks as $index => $week) {
            $fromDay = (int) $week['from_day'];
            $toDay = (int) $week['to_day'];
            if ($fromDay !== $nextDay || $toDay < $fromDay || $toDay > $daysInMonth) {
                throw ValidationException::withMessages([
                    "weeks.{$index}.from_day" => 'Rentang minggu harus berurutan, tidak tumpang tindih, dan sesuai jumlah hari bulan.',
                ]);
            }
            $nextDay = $toDay + 1;
        }
        if ($nextDay !== $daysInMonth + 1) {
            throw ValidationException::withMessages([
                'weeks' => "Rentang minggu harus mencakup seluruh tanggal 1 sampai {$daysInMonth}.",
            ]);
        }

        $now = now();
        $userId = (int) $request->user()->getAuthIdentifier();
        $annualTarget = (int) $data['annual_target'];
        $annualBefore = (int) $data['annual_before'];
        $monthlyTarget = (int) $data['monthly_target'];

        DB::transaction(function () use ($data, $weeks, $now, $userId, $annualTarget, $annualBefore, $monthlyTarget): void {
            $periodRows = [];
            $targetRows = [[
                'company' => $data['company'],
                'jenis' => $data['jenis'],
                'tool_name' => $data['tool'],
                'tahun' => (int) $data['tahun'],
                'bulan' => 0,
                'minggu_ke' => 0,
                'target_qty' => $annualTarget,
                'before_qty' => $annualBefore,
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ], [
                'company' => $data['company'],
                'jenis' => $data['jenis'],
                'tool_name' => $data['tool'],
                'tahun' => (int) $data['tahun'],
                'bulan' => (int) $data['bulan'],
                'minggu_ke' => 0,
                'target_qty' => $monthlyTarget,
                'before_qty' => null,
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]];
            foreach ($weeks as $index => $week) {
                $weekNumber = $index + 1;
                $periodRows[] = [
                    'company' => $data['company'],
                    'jenis' => $data['jenis'],
                    'tahun' => (int) $data['tahun'],
                    'bulan' => (int) $data['bulan'],
                    'minggu_ke' => $weekNumber,
                    'from_day' => (int) $week['from_day'],
                    'to_day' => (int) $week['to_day'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $targetRows[] = [
                    'company' => $data['company'],
                    'jenis' => $data['jenis'],
                    'tool_name' => $data['tool'],
                    'tahun' => (int) $data['tahun'],
                    'bulan' => (int) $data['bulan'],
                    'minggu_ke' => $weekNumber,
                    'target_qty' => (int) $week['target_qty'],
                    'before_qty' => (int) $week['before_qty'],
                    'created_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('achievement_week_periods')
                ->where('company', $data['company'])
                ->where('jenis', $data['jenis'])
                ->where('tahun', $data['tahun'])
                ->where('bulan', $data['bulan'])
                ->delete();
            DB::table('achievement_week_periods')->insert($periodRows);

            DB::table('tool_targets')
                ->where('company', $data['company'])
                ->where('jenis', $data['jenis'])
                ->where('tool_name', $data['tool'])
                ->where('tahun', $data['tahun'])
                ->where('bulan', $data['bulan'])
                ->where('minggu_ke', '>', 0)
                ->delete();
            DB::table('tool_targets')->upsert(
                $targetRows,
                ['company', 'jenis', 'tool_name', 'tahun', 'bulan', 'minggu_ke'],
                ['target_qty', 'before_qty', 'created_by', 'updated_at']
            );
        });

        $redirectFilters = [
            'tahun' => $data['tahun'],
            'company' => $data['company'],
        ];
        if ($data['jenis'] !== 'verifikasi') {
            $redirectFilters['jenis'] = $data['jenis'];
        }
        $redirectFilters['tool'] = $data['tool'];
        $redirectFilters['bulan'] = $data['bulan'];

        return redirect()->route('verifikasi.achievement', $redirectFilters)
            ->with('success', 'Target pencapaian berhasil disimpan.');
    }

    private function figures(int $plan, int $actual, ?int $before = null): array
    {
        return [
            'plan' => $plan,
            'actual' => $actual,
            'before' => $before ?? ($plan - $actual),
            'pct' => $plan > 0 ? round($actual / $plan * 100, 1) : null,
        ];
    }

    private function rangeTotal(array $month, int $from, int $to): array
    {
        $plan = $actual = 0;
        for ($m = $from; $m <= $to; $m++) {
            $plan += $month[$m]['plan'];
            $actual += $month[$m]['actual'];
        }

        return $this->figures($plan, $actual);
    }

    public function create(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = $this->validatedCompany($request);
        $types = InternalVerificationSchedule::whereNotNull('tool_type')->where('tool_type', '<>', '')
            ->distinct()->orderBy('tool_type')->pluck('tool_type');
        $shops = InternalVerificationSchedule::whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $shops = $this->mergeProductionShopOptions($tahun, $shops);
        $tools = $this->productionToolsForYear($tahun);
        $toolsWithTypes = $this->getToolsWithTypes('verifikasi_internal_schedules', $tahun);

        return view('verification.period.form', compact('tahun', 'company', 'types', 'shops', 'tools', 'toolsWithTypes'));
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $schedule = InternalVerificationSchedule::create($data);
        app(ListUpNgStatusSynchronizer::class)->syncTarget('internal_verification', $schedule->id);

        if ($request->input('save_mode') === 'another') {
            return redirect()->route('verifikasi.periode.create', ['tahun' => $data['tahun'], 'company' => $data['company']])
                ->with('success', 'Jadwal berhasil disimpan. Lanjutkan input berikutnya.');
        }

        return redirect()->route('verifikasi.periode.index', ['tahun' => $data['tahun'], 'company' => $data['company']])
            ->with('success', 'Jadwal periode berhasil ditambahkan.');
    }

    public function edit(InternalVerificationSchedule $schedule)
    {
        $tahun = $schedule->tahun; $company = $schedule->company;
        $types = InternalVerificationSchedule::whereNotNull('tool_type')->where('tool_type', '<>', '')
            ->distinct()->orderBy('tool_type')->pluck('tool_type');
        $shops = InternalVerificationSchedule::whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $shops = $this->mergeProductionShopOptions($tahun, $shops);
        $tools = $this->productionToolsForYear($tahun, $schedule->tool_name);
        $toolsWithTypes = $this->getToolsWithTypes('verifikasi_internal_schedules', $tahun);

        return view('verification.period.form', compact('schedule', 'tahun', 'company', 'types', 'shops', 'tools', 'toolsWithTypes'));
    }

    public function update(Request $request, InternalVerificationSchedule $schedule)
    {
        $schedule->update($this->validatedData($request, $schedule));
        app(ListUpNgStatusSynchronizer::class)->syncTarget('internal_verification', $schedule->id);

        return redirect()->route('verifikasi.periode.index', ['tahun' => $schedule->tahun, 'company' => $schedule->company])
            ->with('success', 'Jadwal periode berhasil diperbarui.');
    }

    public function destroy(InternalVerificationSchedule $schedule)
    {
        $tahun = $schedule->tahun;
        $schedule->delete();
        app(ListUpNgStatusSynchronizer::class)->syncTarget('internal_verification', $schedule->id);

        return redirect()->route('verifikasi.periode.index', ['tahun' => $tahun, 'company' => $schedule->company])
            ->with('success', 'Jadwal periode berhasil dihapus.');
    }

    public function importForm(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = $this->validatedCompany($request);
        return view('verification.period.import', compact('tahun', 'company'));
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'tahun' => 'required|integer|between:2000,2100',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);
        $annualImport = null;
        $stackedCount = null;
        try {
            $path = $request->file('file')->getRealPath();

            // === BLOK BARU: deteksi sheet 6 bulan & 1 tahun ===
            $route = VerificationWorkbookRouter::route($path);
            if ($route['six_month'] !== null || $route['one_year'] !== null) {
                $found = collect([
                    $route['six_month'] ? "6 bulan: {$route['six_month']['title']}" : null,
                    $route['one_year'] ? "1 tahun: {$route['one_year']['title']}" : null,
                ])->filter()->implode('; ');

                return redirect()->route('verifikasi.periode.import.form', ['tahun' => $data['tahun'], 'company' => $data['company']])
                    ->with('success', "Sheet terdeteksi - {$found}. Parser untuk format matriks belum diaktifkan.");
            }
            // === AKHIR BLOK BARU ===

            // Format dua periode bertingkat (TOOL NAME/TYPE, lalu PERIODE 1/PERIODE 2).
            $stackedCount = $this->importStackedListUp($path, (int) $data['tahun'], $data['company']);

            if ($stackedCount === null) {
                if (AnnualStatusWorkbookImport::supports($path, 'verification', (int) $data['tahun'])) {
                    $annualImport = new AnnualStatusWorkbookImport($path, 'verification', (int) $data['tahun'], $data['company']);
                    $annualImport->import($path);
                } else {
                    $import = SpreadsheetSheetSelector::forHeaders(
                        $request->file('file'),
                        [
                            SpreadsheetImportHeaders::TOOL_NAME,
                            SpreadsheetImportHeaders::TYPE,
                            ['period1_verification_date', 'period_1_verification_date', 'verification_date', 'tanggal_verifikasi'],
                        ],
                        fn (int $rowHeader) => new VerificationPeriodImport((int) $data['tahun'], $data['company'], $rowHeader),
                    );
                    Excel::import($import, $request->file('file'));
                }
            }
        } catch (\Throwable $exception) {
            return redirect()->route('verifikasi.periode.import.form', ['tahun' => $data['tahun'], 'company' => $data['company']])
                ->withErrors(['file' => 'Import dibatalkan: ' . $exception->getMessage()]);
        }

        app(ListUpNgStatusSynchronizer::class)->syncYear((int) $data['tahun']);
        $message = 'Data List Up berhasil diimpor.';
        if ($stackedCount !== null) {
            $message .= " Baris alat diproses: {$stackedCount}.";
        }
        if ($annualImport !== null) {
            $message .= ' Baris diproses: ' . $annualImport->getImportedCount()
                . '; konflik status dilewati: ' . $annualImport->getSkippedConflictCount()
                . '; status OK dipertahankan: ' . $annualImport->getProtectedOkCount()
                . '; tanggal tidak valid dilewati: ' . count($annualImport->getSkippedInvalidRows()) . '.';
        }
        return redirect()->route('verifikasi.periode.index', ['tahun' => $data['tahun'], 'company' => $data['company']])
            ->with('success', $message);
    }

    public function export(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = $this->validatedCompany($request);
        $jenis = $request->validate(['jenis' => 'nullable|in:verifikasi,verifikasi_qc2'])['jenis'] ?? 'verifikasi';

        if ($company === 'HAMATETSU' && $jenis === 'verifikasi_qc2') {
            return Excel::download(
                new Qc2VerificationWorkbookExport($tahun, $company),
                "LIST UP VERIFIKASI STOCK QA {$company} {$tahun}.xlsx"
            );
        }

        $companyName = $company === 'NISSO GIKEN' ? 'NISSHO GIKEN' : $company;
        return Excel::download(
            new VerificationPeriodWorkbookExport($tahun, $company),
            "LIST UP VERIFIKASI {$companyName} {$tahun}.xlsx"
        );
    }

    public function exportPdf(Request $request)
    {
        $company = $this->validatedCompany($request);
        $jenis = $request->validate(['jenis' => 'nullable|in:verifikasi,verifikasi_qc2'])['jenis'] ?? 'verifikasi';

        if ($company === 'HAMATETSU' && $jenis === 'verifikasi_qc2') {
            return $this->downloadPeriodPdf($request, Qc2Verification::class, 'Jadwal Verifikasi Stock QA', [
                ['label' => 'Tool Name', 'key' => 'tool_name'],
                ['label' => 'Type', 'key' => 'tool_type'],
                ['label' => 'Specification', 'key' => 'specification'],
                ['label' => 'Serial No.', 'key' => 'serial_number'],
                ['label' => 'Registration No.', 'key' => 'registration_number'],
                ['label' => 'Shop', 'key' => 'shop'],
                ['label' => 'Verification Date', 'key' => 'verification_date'],
                ['label' => 'Next Verification Date', 'key' => 'next_verification_date'],
                ['label' => 'JGM', 'key' => 'jgm'],
            ], 'list-up-qc2');
        }

        return $this->downloadPeriodPdf($request, InternalVerificationSchedule::class, 'Jadwal Verifikasi Reguler', [
            ['label' => 'Tool Name', 'key' => 'tool_name'],
            ['label' => 'Type', 'key' => 'tool_type'],
            ['label' => 'Specification', 'key' => 'specification'],
            ['label' => 'Serial No.', 'key' => 'serial_number'],
            ['label' => 'Registration No.', 'key' => 'registration_number'],
            ['label' => 'Shop', 'key' => 'shop'],
            ['label' => 'Period 1 Verification Date', 'key' => 'period1_verification_date'],
            ['label' => 'Period 1 Next Verification Date', 'key' => 'period1_next_verification_date'],
            ['label' => 'Period 1 JGM', 'key' => 'period1_jgm'],
            ['label' => 'Period 2 Verification Date', 'key' => 'period2_verification_date'],
            ['label' => 'Period 2 Next Verification Date', 'key' => 'period2_next_verification_date'],
            ['label' => 'Period 2 JGM', 'key' => 'period2_jgm'],
        ], 'list-up-verifikasi');
    }

    // ==========================================
    // METHOD VERIFIKASI QC2
    // ==========================================

    public function qc2Create(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = 'HAMATETSU';
        $tools = $this->productionToolsForYear($tahun);
        $types = Qc2Verification::whereNotNull('tool_type')->where('tool_type', '<>', '')
            ->distinct()->orderBy('tool_type')->pluck('tool_type');
        $shops = Qc2Verification::whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $shops = $this->mergeProductionShopOptions($tahun, $shops);
        $toolsWithTypes = $this->getToolsWithTypes('verifikasi_qc2', $tahun);

        return view('verification.period.qc2-form', compact('tahun', 'company', 'tools', 'types', 'shops', 'toolsWithTypes'));
    }

    public function qc2Store(Request $request)
    {
        $data = $this->validatedQc2Data($request);
        Qc2Verification::create($data);

        if ($request->input('save_mode') === 'another') {
            return redirect()->route('verifikasi.qc2.create', ['tahun' => $data['tahun'], 'company' => $data['company']])
                ->with('success', 'Jadwal Verifikasi Stock QA berhasil disimpan. Lanjutkan input berikutnya.');
        }

        return redirect()->route('verifikasi.periode.index', ['tahun' => $data['tahun'], 'jenis' => 'verifikasi_qc2', 'company' => $data['company']])
            ->with('success', 'Jadwal Verifikasi Stock QA berhasil ditambahkan.');
    }

    public function qc2Edit(Qc2Verification $schedule)
    {
        abort_unless($schedule->company === 'HAMATETSU', 404);
        $tahun = $schedule->tahun; $company = 'HAMATETSU';
        $tools = $this->productionToolsForYear($tahun, $schedule->tool_name);
        $types = Qc2Verification::whereNotNull('tool_type')->where('tool_type', '<>', '')
            ->distinct()->orderBy('tool_type')->pluck('tool_type');
        $shops = Qc2Verification::whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $shops = $this->mergeProductionShopOptions($tahun, $shops);
        $toolsWithTypes = $this->getToolsWithTypes('verifikasi_qc2', $tahun);

        return view('verification.period.qc2-form', compact('schedule', 'tahun', 'company', 'tools', 'types', 'shops', 'toolsWithTypes'));
    }

    public function qc2Update(Request $request, Qc2Verification $schedule)
    {
        abort_unless($schedule->company === 'HAMATETSU', 404);
        $schedule->update($this->validatedQc2Data($request));

        return redirect()->route('verifikasi.periode.index', ['tahun' => $schedule->tahun, 'jenis' => 'verifikasi_qc2', 'company' => $schedule->company])
            ->with('success', 'Jadwal Verifikasi Stock QA berhasil diperbarui.');
    }

    public function qc2Destroy(Qc2Verification $schedule)
    {
        abort_unless($schedule->company === 'HAMATETSU', 404);
        $tahun = $schedule->tahun;
        $schedule->delete();

        return redirect()->route('verifikasi.periode.index', ['tahun' => $tahun, 'jenis' => 'verifikasi_qc2', 'company' => $schedule->company])
            ->with('success', 'Jadwal Verifikasi Stock QA berhasil dihapus.');
    }

    public function qc2ImportForm(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = 'HAMATETSU';
        return view('verification.period.qc2-import', compact('tahun', 'company'));
    }

    public function qc2Import(Request $request)
    {
        $data = $request->validate([
            'tahun' => 'required|integer|between:2000,2100',
            'company' => 'required|in:HAMATETSU',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);
        try {
            $path = $request->file('file')->getRealPath();
            if (Qc2StockWorkbookImport::supports($path, (int) $data['tahun'])) {
                $count = (new Qc2StockWorkbookImport((int) $data['tahun'], $data['company']))->import($path);

                return redirect()->route('verifikasi.periode.index', ['tahun' => $data['tahun'], 'jenis' => 'verifikasi_qc2', 'company' => $data['company']])
                    ->with('success', "{$count} data Verifikasi Stock QA dari seluruh sheet Stock QA 2 berhasil diimpor.");
            }

            $import = SpreadsheetSheetSelector::forHeaders(
                $request->file('file'),
                [
                    SpreadsheetImportHeaders::TOOL_NAME,
                    SpreadsheetImportHeaders::TYPE,
                    ['verification_date', 'tanggal_verifikasi'],
                    ['next_verification_date', 'tanggal_verifikasi_berikutnya'],
                ],
                fn (int $rowHeader) => new Qc2VerificationImport((int) $data['tahun'], $data['company'], $rowHeader),
            );
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $exception) {
            return back()->withInput()->withErrors(['file' => 'Import dibatalkan: ' . $exception->getMessage()]);
        }
        return redirect()->route('verifikasi.periode.index', ['tahun' => $data['tahun'], 'jenis' => 'verifikasi_qc2', 'company' => $data['company']])
            ->with('success', 'Data List Up Verifikasi Stock QA berhasil diimpor.');
    }

    public function qc2ExportExcel(Request $request)
    {
        $tahun = $this->validatedYear($request);
        $company = 'HAMATETSU';
        return Excel::download(
            new Qc2VerificationWorkbookExport($tahun, $company),
            "LIST UP VERIFIKASI STOCK QA {$company} {$tahun}.xlsx"
        );
    }

    public function qc2ExportPdf(Request $request)
    {
        $request->merge(['company' => 'HAMATETSU']);
        return $this->downloadPeriodPdf($request, Qc2Verification::class, 'Jadwal Verifikasi Stock QA', [
            ['label' => 'Tool Name', 'key' => 'tool_name'],
            ['label' => 'Type', 'key' => 'tool_type'],
            ['label' => 'Specification', 'key' => 'specification'],
            ['label' => 'Serial No.', 'key' => 'serial_number'],
            ['label' => 'Registration No.', 'key' => 'registration_number'],
            ['label' => 'Shop', 'key' => 'shop'],
            ['label' => 'Verification Date', 'key' => 'verification_date'],
            ['label' => 'Next Verification Date', 'key' => 'next_verification_date'],
            ['label' => 'JGM', 'key' => 'jgm'],
        ], 'list-up-qc2');
    }

    private function downloadPeriodPdf(Request $request, string $model, string $title, array $columns, string $filename)
    {
        $tahun = $this->validatedYear($request);
        $isCalibration = $model === InternalCalibrationListUp::class;
        $company = $isCalibration ? '' : $this->validatedCompany($request);
        $query = $model::query()->where('tahun', $tahun);
        if (!$isCalibration) {
            $query->where('company', $company);
        }
        $schedules = $query->orderBy('tool_name')->get();

        return Pdf::loadView('verification.period.pdf', compact('schedules', 'tahun', 'title', 'columns', 'company'))
            ->setPaper('a4', 'landscape')
            ->download("{$filename}-{$tahun}.pdf");
    }

    // ==========================================
    // IMPORT FORMAT DUA PERIODE (LIST UP VERIFIKASI)
    // ==========================================

    /** Import format dua periode bertingkat. Mengembalikan jumlah alat, atau null jika bukan format ini. */
    private function importStackedListUp(string $path, int $tahun, string $company): ?int
    {
        if (! is_file($path)) {
            throw new \RuntimeException('File Excel tidak dapat dibaca.');
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $rows = null;
        try {
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $layout = $this->stackedLayout($sheet);
                if ($layout !== null) {
                    $rows = $this->stackedRows($sheet, $layout);
                    break;
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        if ($rows === null) {
            return null;
        }
        if ($rows === []) {
            throw new \RuntimeException('Sheet List Up ditemukan, tetapi tidak ada baris alat.');
        }

        DB::transaction(function () use ($rows, $tahun, $company): void {
            foreach ($rows as $row) {
                $identity = ['tahun' => $tahun, 'company' => $company, 'tool_name' => $row['tool_name']];
                // Registration number distinguishes repeated tool names in the NISSHO workbook.
                // Serial cells containing '-' are placeholders and must not merge separate rows.
                if ($row['registration_number'] !== null) {
                    $identity['registration_number'] = $row['registration_number'];
                } elseif ($row['serial_number'] !== null) {
                    $identity['serial_number'] = $row['serial_number'];
                } else {
                    $identity['tool_type'] = $row['tool_type'];
                    $identity['specification'] = $row['specification'];
                    $identity['period1_verification_date'] = $row['period1_verification_date'];
                    $identity['period2_verification_date'] = $row['period2_verification_date'];
                }

                InternalVerificationSchedule::updateOrCreate($identity, array_merge($row, ['tool_id' => null]));
            }
        });

        return count($rows);
    }

    /** Mencari baris header TOOL NAME + TYPE, lalu grup PERIODE 1 dan PERIODE 2 di baris bawahnya. */
    private function stackedLayout(Worksheet $sheet): ?array
    {
        $highestRow = min($sheet->getHighestDataRow(), 20);
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        for ($r = 1; $r <= $highestRow - 2; $r++) {
            $headers = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $key = $this->normKey($sheet->getCell([$c, $r])->getValue());
                if ($key !== '' && ! isset($headers[$key])) {
                    $headers[$key] = $c;
                }
            }
            if (! isset($headers['TOOLNAME'], $headers['TYPE'])) {
                continue;
            }

            $groups = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $key = $this->normKey($sheet->getCell([$c, $r + 1])->getValue());
                if (in_array($key, ['PERIODE1', 'PERIODE2'], true) && ! isset($groups[$key])) {
                    $groups[$key] = $c;
                }
            }
            if (! isset($groups['PERIODE1'], $groups['PERIODE2'])) {
                continue;
            }

            return [
                'header_row' => $r,
                'tool' => $headers['TOOLNAME'],
                'type' => $headers['TYPE'],
                'specification' => $headers['SPECIFICATION'] ?? null,
                'serial' => $headers['NUMBERSERI'] ?? null,
                'registration' => $headers['NUMBERREGISTRATION'] ?? null,
                'shop' => $headers['SHOP'] ?? null,
                'period1' => $this->stackedPeriodColumns($sheet, $r + 2, $groups['PERIODE1']),
                'period2' => $this->stackedPeriodColumns($sheet, $r + 2, $groups['PERIODE2']),
            ];
        }

        return null;
    }

    /** Kolom VERIFICATION DATE, NEXT VERIFICATION DATE, dan JGM di dalam satu grup periode. */
    private function stackedPeriodColumns(Worksheet $sheet, int $row, int $start): array
    {
        $cols = [];
        for ($c = $start; $c < $start + 3; $c++) {
            $key = $this->normKey($sheet->getCell([$c, $row])->getValue());
            if ($key === 'VERIFICATIONDATE') {
                $cols['date'] = $c;
            } elseif ($key === 'NEXTVERIFICATIONDATE') {
                $cols['next'] = $c;
            } elseif ($key === 'JGM') {
                $cols['jgm'] = $c;
            }
        }

        if (! isset($cols['date'], $cols['next'], $cols['jgm'])) {
            throw new \RuntimeException('Sub-header PERIODE tidak lengkap: VERIFICATION DATE, NEXT VERIFICATION DATE, dan JGM harus ada di bawah PERIODE.');
        }

        return $cols;
    }

    private function stackedRows(Worksheet $sheet, array $layout): array
    {
        $rows = [];
        $highestRow = $sheet->getHighestDataRow();

        for ($r = $layout['header_row'] + 3; $r <= $highestRow; $r++) {
            $first = $this->stackedText($sheet->getCell([1, $r])->getValue());
            if ($first !== null && str_starts_with(mb_strtoupper($first), 'TOTAL')) {
                break;
            }

            $tool = $this->stackedText($sheet->getCell([$layout['tool'], $r])->getValue());
            if ($tool === null || in_array(mb_strtoupper($tool), ['APPROVED', 'CHECKED', 'ISSUED', 'TOTAL'], true)) {
                continue;
            }

            $type = $this->stackedText($sheet->getCell([$layout['type'], $r])->getValue());
            if ($type === null) {
                throw new \RuntimeException("Setiap baris List Up harus memiliki Type. Cek alat {$tool} (baris {$r}).");
            }

            $p1 = $this->stackedPeriod($sheet, $layout['period1'], $r, $tool, 'period1');
            $p2 = $this->stackedPeriod($sheet, $layout['period2'], $r, $tool, 'period2');

            $rows[] = [
                'tool_name' => mb_strtoupper($tool),
                'tool_type' => mb_strtoupper($type),
                'specification' => $this->stackedOptionalText($sheet, $layout['specification'], $r),
                'serial_number' => $this->stackedOptionalText($sheet, $layout['serial'], $r),
                'registration_number' => $this->stackedOptionalText($sheet, $layout['registration'], $r),
                'shop' => $this->stackedOptionalText($sheet, $layout['shop'], $r),
                'period1_verification_date' => $p1['date'],
                'period1_next_verification_date' => $p1['next'],
                'period1_jgm' => $p1['jgm'],
                'period2_verification_date' => $p2['date'],
                'period2_next_verification_date' => $p2['next'],
                'period2_jgm' => $p2['jgm'],
            ];
        }

        return $rows;
    }

    private function stackedPeriod(Worksheet $sheet, array $cols, int $row, string $tool, string $label): array
    {
        $date = $this->stackedDate($sheet, $cols['date'], $row, "{$tool} / {$label}_verification_date");

        // Tanggal berikutnya hanya dihitung jika tanggal verifikasi periode itu ada.
        $next = $date === null
            ? null
            : $this->stackedDate($sheet, $cols['next'], $row, "{$tool} / {$label}_next_verification_date");

        return [
            'date' => $date,
            'next' => $next,
            'jgm' => $this->stackedOptionalText($sheet, $cols['jgm'], $row),
        ];
    }

    private function stackedDate(Worksheet $sheet, int $col, int $row, string $context): ?string
    {
        $cell = $sheet->getCell([$col, $row]);
        $value = $cell->getValue();

        // Parse hasil rumus tanggal (contoh =EDATE(H6,6)-1), bukan teks rumusnya.
        if ($cell->getDataType() === 'f') {
            $value = $cell->getOldCalculatedValue();
        }

        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            $date = DateTimeImmutable::createFromInterface($value);
        } elseif (is_numeric($value)) {
            $date = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value);
        } else {
            $iso = SpreadsheetInput::date($value, $context);
            if ($iso === null) {
                return null;
            }
            $date = new DateTimeImmutable($iso);
        }

        // Beberapa rumus kosong pada workbook ini meninggalkan serial lama (contoh 181).
        return (int) $date->format('Y') < 2000 ? null : $date->format('Y-m-d');
    }

    private function stackedOptionalText(Worksheet $sheet, ?int $col, int $row): ?string
    {
        if ($col === null) {
            return null;
        }

        return $this->stackedText($sheet->getCell([$col, $row])->getValue());
    }

    private function stackedText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' || in_array(mb_strtoupper($text), ['-', 'N/A', 'NA'], true) ? null : $text;
    }

    private function normKey(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return preg_replace('/[^[:alnum:]]/u', '', mb_strtoupper(trim((string) $value))) ?? '';
    }

    // ==========================================
    // METHOD PRIVATE UNTUK VALIDASI & HELPER
    // ==========================================

    private function productionToolsForYear(int $year, ?string $currentToolName = null)
    {
        $tools = ProductionData::query()
            ->where('year', $year)
            ->where('is_year_template', false)
            ->whereNotNull('tool_name')
            ->where('tool_name', '<>', '')
            ->select('tool_name')
            ->distinct()
            ->orderBy('tool_name')
            ->get();

        if ($currentToolName !== null && $currentToolName !== '' && !$tools->contains('tool_name', $currentToolName)) {
            $tools->push((object) ['tool_name' => $currentToolName]);
        }

        return $tools;
    }

    private function mergeProductionShopOptions(int $year, Collection $scheduleShops): Collection
    {
        return $scheduleShops
            ->merge(ProductionData::query()
                ->where('year', $year)
                ->where('is_year_template', false)
                ->whereNotNull('division')
                ->where('division', '<>', '')
                ->distinct()
                ->orderBy('division')
                ->pluck('division'))
            ->filter(fn ($shop) => trim((string) $shop) !== '')
            ->reject(fn ($shop) => mb_strtoupper(trim((string) $shop)) === 'LINE SCC')
            ->unique()
            ->sort()
            ->values();
    }

    private function getToolsWithTypes(string $tableName, int $year): array
    {
        $productionTools = ProductionData::query()
            ->where('year', $year)
            ->where('is_year_template', false)
            ->whereNotNull('tool_name')
            ->where('tool_name', '<>', '')
            ->whereNotNull('type')
            ->where('type', '<>', '')
            ->toBase()
            ->get(['tool_name', 'type'])
            ->map(fn (\stdClass $row) => (object) [
                'tool_name' => $row->tool_name,
                'tool_type' => $row->type,
            ]);

        return DB::table($tableName)
            ->select('tool_name', 'tool_type')
            ->whereNotNull('tool_type')
            ->where('tool_type', '<>', '')
            ->get()
            ->concat($productionTools)
            ->unique(fn ($row) => mb_strtoupper(trim((string) $row->tool_name) . '|' . trim((string) $row->tool_type)))
            ->groupBy('tool_name')
            ->map(function ($items) {
                return $items->pluck('tool_type')->unique()->values()->toArray();
            })
            ->toArray();
    }

    private function validatedData(Request $request, ?InternalVerificationSchedule $schedule = null): array
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|between:2000,2100',
            'company' => 'required|in:HAMATETSU',
            'tool_name' => 'required|string|max:255',
            'tool_type' => 'required|string|max:100',
            'tool_type_new' => 'required_if:tool_type,__new|nullable|string|max:100',
            'shop' => 'nullable|string|max:100',
            'shop_new' => 'required_if:shop,__new|nullable|string|max:100',
            'specification' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:100',
            'registration_number' => 'nullable|string|max:100',
            'period1_verification_date' => 'nullable|date',
            'period1_next_verification_date' => 'nullable|date|after_or_equal:period1_verification_date',
            'period1_jgm' => 'nullable|string|max:30',
            'period2_verification_date' => 'nullable|date',
            'period2_next_verification_date' => 'nullable|date|after_or_equal:period2_verification_date',
            'period2_jgm' => 'nullable|string|max:30',
        ]);

        if ($validated['tool_type'] === '__new') {
            $validated['tool_type'] = trim($validated['tool_type_new']);
        }
        unset($validated['tool_type_new']);

        if (isset($validated['shop']) && $validated['shop'] === '__new') {
            $validated['shop'] = trim($validated['shop_new'] ?? '');
        }
        unset($validated['shop_new']);

        $validated['tool_type'] = mb_strtoupper(trim($validated['tool_type']), 'UTF-8');
        if (!empty($validated['shop'])) $validated['shop'] = mb_strtoupper(trim($validated['shop']), 'UTF-8');

        return $validated;
    }

    private function validatedQc2Data(Request $request): array
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|between:2000,2100',
            'company' => 'required|in:HAMATETSU',
            'tool_name' => 'required|string|max:255',
            'tool_type' => 'required|string|max:100',
            'tool_type_new' => 'required_if:tool_type,__new|nullable|string|max:100',
            'shop' => 'nullable|string|max:100',
            'shop_new' => 'required_if:shop,__new|nullable|string|max:100',
            'specification' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:100',
            'registration_number' => 'nullable|string|max:100',
            'period1_verification_date' => 'nullable|date',
            'period1_next_verification_date' => 'nullable|date|after_or_equal:period1_verification_date',
            'period1_jgm' => 'nullable|string|max:30',
        ]);

        if ($validated['tool_type'] === '__new') {
            $validated['tool_type'] = trim($validated['tool_type_new']);
        }
        unset($validated['tool_type_new']);

        if (isset($validated['shop']) && $validated['shop'] === '__new') {
            $validated['shop'] = trim($validated['shop_new'] ?? '');
        }
        unset($validated['shop_new']);

        $validated['tool_type'] = mb_strtoupper(trim($validated['tool_type']), 'UTF-8');
        $validated['company'] = 'HAMATETSU';
        if (!empty($validated['shop'])) $validated['shop'] = mb_strtoupper(trim($validated['shop']), 'UTF-8');

        return $validated;
    }

    private function validatedYear(Request $request): int
    {
        $data = $request->validate(['tahun' => 'nullable|integer|between:2000,2100']);
        return (int) ($data['tahun'] ?? date('Y'));
    }

    private function validatedCompany(Request $request): string
    {
        return $request->validate(['company' => 'nullable|in:HAMATETSU,NISSO GIKEN'])['company'] ?? 'HAMATETSU';
    }

    private function validatedCalibrationData(Request $request): array
    {
        $data = $request->validate([
            'tahun' => 'required|digits:4',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
            'tool_name' => 'required|string|max:255',
            'tool_type' => 'required|string|max:100',
            'tool_type_new' => 'required_if:tool_type,__new|nullable|string|max:100',
            'shop' => 'nullable|string|max:100',
            'shop_new' => 'required_if:shop,__new|nullable|string|max:100',
            'specification' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:100',
            'registration_number' => 'nullable|string|max:100',
            'calibration_date' => 'nullable|date',
            'next_calibration_date' => 'nullable|date|after_or_equal:calibration_date',
            'jgm' => 'nullable|string|max:30',
            'period2_calibration_date' => 'nullable|date',
            'period2_next_calibration_date' => 'nullable|date|after_or_equal:period2_calibration_date',
            'period2_jgm' => 'nullable|string|max:30',
        ]);

        if ($data['tool_type'] === '__new') {
            $data['tool_type'] = trim($data['tool_type_new']);
        }
        unset($data['tool_type_new']);

        if (isset($data['shop']) && $data['shop'] === '__new') {
            $data['shop'] = trim($data['shop_new'] ?? '');
        }
        unset($data['shop_new']);

        $data['tool_name'] = mb_strtoupper(trim($data['tool_name']), 'UTF-8');
        $data['tool_type'] = mb_strtoupper(trim($data['tool_type']), 'UTF-8');
        if (!empty($data['shop'])) $data['shop'] = mb_strtoupper(trim($data['shop']), 'UTF-8');

        return $data;
    }
}