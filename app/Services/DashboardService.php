<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ExternalMachine;
use App\Models\ExternalCalibrationListUp;
use App\Models\ExternalMachineListUp;
use App\Models\ExternalMasterCalibratorListUp;
use App\Models\Internal;
use App\Models\InternalCalibrationListUp;
use App\Models\InternalVerificationSchedule;
use App\Models\ListUpNg;
use App\Models\MasterCalibrator;
use App\Models\Qc2Verification;
use App\Models\Setting;
use App\Models\Tool;
use App\Models\Verification;
use App\Models\ToolDefect;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    private const LATE_LIMIT_DAYS = 90;
    private const BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /** Data utama dashboard. Jadwal dan mesin memakai logika yang sama dengan email dan halaman Notification. */
    public function build(int $tahun, ?int $bulan = null): array
    {
        $today = Carbon::today()->startOfDay();
        $jadwal = $this->jadwal($today);
        $doneMachineIds = app(ReminderService::class)->doneMachineIds($today);
        $mesin = $this->mesin($today, $doneMachineIds);
        if ($bulan !== null) {
            $jadwal = $jadwal->filter(fn (array $row) => $this->matchesDateFilter($row['tanggal_iso'], $tahun, $bulan))->values();
            $mesin = $mesin->filter(fn (array $row) => $this->matchesDateFilter($row['tanggal_iso'], $tahun, $bulan))->values();
        }
        $expiredDaftar = $this->expiredItems($tahun, $today);
        if ($bulan !== null) {
            foreach ($expiredDaftar as $key => $items) {
                $expiredDaftar[$key] = array_values(array_filter($items, fn (array $row) => $this->matchesDateFilter($row['tanggal_iso'], $tahun, $bulan)));
            }
        }

        $tindakan = $jadwal->concat($mesin)
            ->filter(fn (array $r) => $r['sisa'] >= -self::LATE_LIMIT_DAYS && $r['sisa'] <= $r['batas'])
            ->sortBy('sisa')
            ->take(5)
            ->values()
            ->all();

        $hasil = $this->hasilCapaian($tahun, $bulan);
        $ringkasan = $this->kartuUtama($tahun, $hasil, $bulan);
        $pareto = $this->pareto($tahun, $jadwal, $mesin, $bulan);
        $jadwalAktif = $jadwal->concat($mesin);
        $jumlahAlat = $ringkasan['master']['small_tool']
            + $ringkasan['master']['master_calibrator']
            + $ringkasan['master']['mesin'];
        $jumlahJatuhTempo = $jadwalAktif->filter(fn (array $r) => $r['sisa'] >= 0)->count();
        $jumlahTerlambat = array_sum(array_map('count', $expiredDaftar));
        $jumlahNgQuery = ListUpNg::where('tahun', $tahun);
        if ($bulan !== null) {
            $jumlahNgQuery->whereMonth('ng_date', $bulan);
        }
        $jumlahNg = $jumlahNgQuery->count();

        $jadwalVerifikasi = InternalVerificationSchedule::where('tahun', $tahun)->get([
            'period1_next_verification_date', 'period2_next_verification_date',
        ]);
        $jadwalQc2 = Qc2Verification::where('tahun', $tahun)->get([
            'period1_next_verification_date',
        ]);
        $jadwalKalibrasiDaftar = $this->jadwalKalibrasi($tahun, $bulan);
        $jumlahJadwalVerifikasi = $this->countScheduleDates($jadwalVerifikasi, [
            'period1_next_verification_date', 'period2_next_verification_date',
        ], $tahun, $bulan) + $this->countScheduleDates($jadwalQc2, ['period1_next_verification_date'], $tahun, $bulan);
        $jumlahJadwalKalibrasi = count($jadwalKalibrasiDaftar);

        $monthlyNg = array_combine(array_slice(self::BULAN, 1), array_fill(0, 12, 0));
        foreach ($pareto['bulan']['labels'] as $index => $label) {
            $monthlyNg[$label] = (int) $pareto['bulan']['values'][$index];
        }
        if ($bulan !== null) {
            $namaBulan = self::BULAN[$bulan];
            $monthlyNg = [$namaBulan => $monthlyNg[$namaBulan] ?? 0];
        }

        $statusChart = $this->statusChart($tahun, $bulan);

        return [
            'tindakan' => $tindakan,
            'hasil' => $hasil,
            'ringkasan' => $ringkasan,
            'dashboard_kpi' => [
                'jadwal_verifikasi' => $jumlahJadwalVerifikasi,
                'jadwal_kalibrasi' => $jumlahJadwalKalibrasi,
                'jatuh_tempo' => $jumlahJatuhTempo,
                'terlambat' => $jumlahTerlambat,
                'ng' => $jumlahNg,
            ],
            'jadwal_kalibrasi_daftar' => $jadwalKalibrasiDaftar,
            'jadwal_kalibrasi_perusahaan' => collect($jadwalKalibrasiDaftar)->pluck('perusahaan')->filter()->unique()->sort()->values()->all(),
            'jadwal_kalibrasi_jenis' => collect($jadwalKalibrasiDaftar)->pluck('jenis')->filter()->unique()->sort()->values()->all(),
            'dashboard_charts' => [
                'ng_bulanan' => ['labels' => array_keys($monthlyNg), 'values' => array_values($monthlyNg)],
                'status_pemeriksaan' => $statusChart,
                'ng_divisi' => ['labels' => $pareto['divisi']['labels'], 'values' => $pareto['divisi']['values']],
            ],
            'expired' => array_map(fn (array $l) => count($l), $expiredDaftar),
            'expired_daftar' => $expiredDaftar,
            'kelompok_pemeriksaan' => $this->kelompokPemeriksaan($tahun, $bulan),
            'pareto' => $pareto,
            'warna_periode' => $this->warnaPeriode($tahun, $today),
        ];
    }

    /** Ringkasan empat kelompok pemeriksaan untuk kartu dashboard. */
    private function kelompokPemeriksaan(int $tahun, ?int $bulan): array
    {
        $internalRows = InternalCalibrationListUp::where('tahun', $tahun)->get(['company', 'calibration_date', 'jgm'])
            ->filter(fn ($r) => $bulan === null || $this->matchesDateFilter($r->calibration_date, $tahun, $bulan));
        $verRows = InternalVerificationSchedule::where('tahun', $tahun)->get(['company', 'period1_verification_date', 'period1_jgm', 'period2_verification_date', 'period2_jgm']);
        $verByCompany = [];
        foreach ($verRows as $row) {
            foreach ([['period1_verification_date', 'period1_jgm'], ['period2_verification_date', 'period2_jgm']] as [$dateField, $statusField]) {
                if ($bulan !== null && ! $this->matchesDateFilter($row->{$dateField}, $tahun, $bulan)) continue;
                if (! $row->{$dateField}) continue;
                $company = trim((string) ($row->company ?: 'Lainnya'));
                $verByCompany[$company][] = $row->{$statusField};
            }
        }
        $kolomBulan = [1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr', 5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'aug', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec'];
        $externalQuery = ExternalCalibrationListUp::where('tahun', $tahun);
        $machineListQuery = ExternalMachineListUp::where('tahun', $tahun);
        $masterListQuery = ExternalMasterCalibratorListUp::where('tahun', $tahun);
        if ($bulan !== null) {
            foreach ([[$externalQuery, 'calibration_date'], [$machineListQuery, 'calibration_date'], [$masterListQuery, 'calibration_date']] as [$query, $field]) {
                $query->whereMonth($field, $bulan);
            }
        }

        $external = $externalQuery->get(['jgm']);
        $machines = $machineListQuery->get(['jgm']);
        $masters = $masterListQuery->get(['jgm']);
        $externalStatus = $this->rekapStatus($external->pluck('jgm')->concat($machines->pluck('jgm'))->concat($masters->pluck('jgm')));

        $qc2Query = Qc2Verification::where('tahun', $tahun);
        if ($bulan !== null) $qc2Query->whereMonth('period1_verification_date', $bulan);
        $qc2 = $qc2Query->get(['period1_jgm']);

        $verStatus = $this->rekapStatus(collect($verByCompany)->flatten());
        $qc2Status = $this->rekapStatus($qc2->pluck('period1_jgm'));

        $externalCounts = ['Small Tool' => $external->count(), 'Mesin alat ukur' => $machines->count(), 'Master Calibrator' => $masters->count()];
        $externalFilters = [
            'Small Tool' => $this->rekapStatus($external->pluck('jgm')),
            'Mesin alat ukur' => $this->rekapStatus($machines->pluck('jgm')),
            'Master Calibrator' => $this->rekapStatus($masters->pluck('jgm')),
        ];
        $internalFilters = $internalRows->groupBy(fn ($r) => trim((string) ($r->company ?: 'Lainnya')))
            ->map(fn ($rows) => $this->rekapStatus($rows->pluck('jgm')))->all();
        $verFilters = collect($verByCompany)->map(fn ($statuses) => $this->rekapStatus(collect($statuses)))->all();
        return [
            'kalibrasi_internal_filters' => $internalFilters,
            'eksternal' => ['total' => array_sum($externalCounts), 'rincian' => $externalCounts, 'status' => $externalStatus, 'filters' => $externalFilters],
            'verifikasi_reguler' => ['total' => $verStatus['total'], 'status' => $verStatus, 'filters' => $verFilters],
            'stock_qa' => ['total' => $qc2Status['total'], 'status' => $qc2Status, 'filters' => ['Semua stock QA' => $qc2Status]],
        ];
    }

    /** Hitung jumlah tanggal jatuh tempo pada tahun dan bulan yang dipilih. */
    private function countScheduleDates(Collection $rows, array $fields, int $tahun, ?int $bulan): int
    {
        $count = 0;
        foreach ($rows as $row) {
            foreach ($fields as $field) {
                $value = $row->getAttribute($field);
                if (! $value) {
                    continue;
                }
                try {
                    $date = Carbon::parse($value);
                } catch (\Throwable) {
                    continue;
                }
                if ((int) $date->year === $tahun && ($bulan === null || (int) $date->month === $bulan)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    /** Daftar tanggal kalibrasi berikutnya untuk rincian kartu Dashboard. */
    private function jadwalKalibrasi(int $tahun, ?int $bulan): array
    {
        $items = collect();
        $tambahkan = function ($rows, string $jenis, ?string $perusahaan, array $tanggalFields) use ($items, $tahun, $bulan): void {
            foreach ($rows as $row) {
                foreach ($tanggalFields as [$field, $periode]) {
                    $tanggal = $row->getAttribute($field);
                    if (! $this->matchesDateFilter($tanggal, $tahun, $bulan)) continue;
                    $date = Carbon::parse($tanggal);
                    $items->push([
                        'jenis' => $jenis,
                        'perusahaan' => $perusahaan ?? ($row->company ?: 'Eksternal'),
                        'alat' => $row->tool_name ?: '-',
                        'shop' => $row->shop ?: '-',
                        'periode' => $periode,
                        'tanggal' => $this->tanggal($date->toDateString()),
                        'tanggal_sort' => $date->toDateString(),
                    ]);
                }
            }
        };

        $internal = InternalCalibrationListUp::where('tahun', $tahun)
            ->get(['company', 'tool_name', 'shop', 'next_calibration_date', 'period2_next_calibration_date']);
        $tambahkan($internal, 'Kalibrasi internal', null, [
            ['next_calibration_date', 'Periode 1'],
            ['period2_next_calibration_date', 'Periode 2'],
        ]);
        $tambahkan(
            ExternalCalibrationListUp::where('tahun', $tahun)->get(['tool_name', 'shop', 'next_calibration_date']),
            'Small Tool eksternal', 'Eksternal', [['next_calibration_date', '']]
        );
        $tambahkan(
            ExternalMachineListUp::where('tahun', $tahun)->get(['tool_name', 'shop', 'next_calibration_date']),
            'Mesin eksternal', 'Eksternal', [['next_calibration_date', '']]
        );
        $tambahkan(
            ExternalMasterCalibratorListUp::where('tahun', $tahun)->get(['tool_name', 'shop', 'next_calibration_date']),
            'Master kalibrator eksternal', 'Eksternal', [['next_calibration_date', '']]
        );

        return $items->sortBy('tanggal_sort')->values()->map(fn (array $item) => collect($item)->except('tanggal_sort')->all())->all();
    }

    private function matchesDateFilter(mixed $value, int $tahun, ?int $bulan): bool
    {
        if (! $value) return false;
        try { $date = Carbon::parse($value); } catch (\Throwable) { return false; }
        return (int) $date->year === $tahun && ($bulan === null || (int) $date->month === $bulan);
    }

    /** Data status yang tanggal pemeriksaannya jatuh pada bulan terpilih. */
    private function statusChart(int $tahun, ?int $bulan): array
    {
        $definitions = [
            'Kalibrasi internal' => [
                InternalCalibrationListUp::where('tahun', $tahun)->get(['jgm', 'calibration_date', 'period2_jgm', 'period2_calibration_date']),
                [['jgm', 'calibration_date'], ['period2_jgm', 'period2_calibration_date']],
            ],
            'Verifikasi internal' => [
                InternalVerificationSchedule::where('tahun', $tahun)->get(['period1_jgm', 'period1_verification_date', 'period2_jgm', 'period2_verification_date']),
                [['period1_jgm', 'period1_verification_date'], ['period2_jgm', 'period2_verification_date']],
            ],
            'Verifikasi QC2' => [
                Qc2Verification::where('tahun', $tahun)->get(['period1_jgm', 'period1_verification_date']),
                [['period1_jgm', 'period1_verification_date']],
            ],
        ];

        $result = ['labels' => [], 'ok' => [], 'ng' => [], 'belum' => []];
        foreach ($definitions as $label => [$rows, $pairs]) {
            $statuses = collect();
            foreach ($rows as $row) {
                foreach ($pairs as [$statusField, $dateField]) {
                    $dateValue = $row->getAttribute($dateField);
                    if ($bulan !== null) {
                        if (! $dateValue) continue;
                        try { $date = Carbon::parse($dateValue); } catch (\Throwable) { continue; }
                        if ((int) $date->year !== $tahun || (int) $date->month !== $bulan) continue;
                    }
                    $statuses->push($row->getAttribute($statusField));
                }
            }
            $counts = $this->rekapStatus($statuses);
            $result['labels'][] = $label;
            $result['ok'][] = $counts['ok'];
            $result['ng'][] = $counts['ng'];
            $result['belum'][] = $counts['belum'];
        }
        return $result;
    }

    /**
     * Daftar item expired mengikuti aturan halaman List Up: jatuh tempo sudah lewat dan belum diisi.
     * Kalibrasi eksternal dibagi tiga seperti menu List Up: Small Tool, Machine Alat Ukur, Master Kalibrator.
     * Kalibrasi internal dibagi per perusahaan. Dipakai untuk angka kartu dan daftar yang tampil saat kartu diklik.
     */
    private function expiredItems(int $tahun, Carbon $today): array
    {
        $smallTool = ExternalCalibrationListUp::where('tahun', $tahun)
            ->get(['tool_name', 'shop', 'calibration_date', 'next_calibration_date']);

        $mesin = ExternalMachineListUp::where('tahun', $tahun)
            ->get(['tool_name', 'shop', 'calibration_date', 'next_calibration_date']);

        $masterKalibrator = ExternalMasterCalibratorListUp::where('tahun', $tahun)
            ->get(['tool_name', 'shop', 'calibration_date', 'next_calibration_date']);

        $kalibrasiInternal = InternalCalibrationListUp::where('tahun', $tahun)
            ->get(['tool_name', 'shop', 'company', 'calibration_date', 'next_calibration_date', 'period2_calibration_date', 'period2_next_calibration_date']);

        $listHamatetsu = collect();
        $listNissho = collect();

        // Kalibrasi internal: periode 1 hanya dihitung jika periode 2 belum ada (sama dengan ScheduleExpiryNotifier)
        foreach ($kalibrasiInternal as $r) {
            $kelompok = $this->kelompokPerusahaan($r->company);
            if ($kelompok === null) {
                continue;
            }

            $tujuan = $kelompok === 'hamatetsu' ? $listHamatetsu : $listNissho;

            if (! $r->period2_calibration_date && $this->expired($r->next_calibration_date, $r->calibration_date, $today)) {
                $tujuan->push($this->barisExpired('Periode 1', $r->tool_name, $r->shop, $r->company, $r->next_calibration_date, $r->calibration_date, $today));
            }
            if ($this->expired($r->period2_next_calibration_date, $r->period2_calibration_date, $today)) {
                $tujuan->push($this->barisExpired('Periode 2', $r->tool_name, $r->shop, $r->company, $r->period2_next_calibration_date, $r->period2_calibration_date, $today));
            }
        }

        return [
            'eksternal_small_tool' => $this->urutkanExpired($this->daftarEksternal($smallTool, 'Small tool', $today)),
            'eksternal_mesin' => $this->urutkanExpired($this->daftarEksternal($mesin, 'Machine alat ukur', $today)),
            'eksternal_master' => $this->urutkanExpired($this->daftarEksternal($masterKalibrator, 'Master kalibrator', $today)),
            'kalibrasi_internal_hamatetsu' => $this->urutkanExpired($listHamatetsu),
            'kalibrasi_internal_nissho' => $this->urutkanExpired($listNissho),
        ];
    }

    /** Ambil item eksternal yang expired dan ubah ke format baris tabel. */
    private function daftarEksternal(Collection $rows, string $jenis, Carbon $today): Collection
    {
        return $rows
            ->filter(fn ($r) => $this->expired($r->next_calibration_date, $r->calibration_date, $today))
            ->map(fn ($r) => $this->barisExpired($jenis, $r->tool_name, $r->shop, null, $r->next_calibration_date, $r->calibration_date, $today));
    }

    /** Ubah nama perusahaan di database menjadi kelompok kartu. Data NISSO GIKEN dan NISSHO GIKEN dianggap sama. */
    private function kelompokPerusahaan(?string $company): ?string
    {
        $nama = strtoupper(trim((string) $company));

        if ($nama === 'HAMATETSU') {
            return 'hamatetsu';
        }

        if (str_contains($nama, 'NISSO')) {
            return 'nissho';
        }

        return null;
    }

    /** Urutkan dari jatuh tempo yang paling lama, lalu buang kunci pengurutan dari hasil. */
    private function urutkanExpired(Collection $items): array
    {
        return $items
            ->sortBy('sort')
            ->values()
            ->map(fn (array $baris) => collect($baris)->except('sort')->all())
            ->all();
    }

    private function barisExpired(string $jenis, ?string $nama, ?string $shop, ?string $company, mixed $jatuhTempo, mixed $terakhir, Carbon $today): array
    {
        $due = Carbon::parse($jatuhTempo)->startOfDay();
        $hari = abs((int) $today->diffInDays($due, false));

        return [
            'jenis' => $jenis,
            'nama' => $nama ?: '-',
            'detail' => collect([$shop ? 'Shop: ' . $shop : null, $company])->filter()->implode(' · ') ?: null,
            'jatuh_tempo' => $this->tanggal($due->toDateString()),
            'tanggal_iso' => $due->toDateString(),
            'terakhir' => $terakhir ? $this->tanggal(Carbon::parse($terakhir)->toDateString()) : 'Belum ada',
            'keterangan' => 'Terlambat ' . $hari . ' hari',
            'sort' => $due->timestamp,
        ];
    }

    /**
     * Jatuh tempo sudah lewat (sebelum hari ini), tanggal valid (tahun 2000 ke atas),
     * dan belum diisi. Belum diisi = tidak ada tanggal kalibrasi, atau tanggalnya lebih dari 30 hari sebelum jatuh tempo.
     */
    private function expired(mixed $next, mixed $actual, Carbon $today): bool
    {
        if (! $next) {
            return false;
        }

        $due = Carbon::parse($next)->startOfDay();

        if ($due->year < ScheduleExpiryNotifier::MIN_VALID_YEAR || $due->gte($today)) {
            return false;
        }

        if ($actual) {
            $tanggal = Carbon::parse($actual)->startOfDay();

            if ($tanggal->gte($due->copy()->subDays(ReminderService::DONE_WINDOW_DAYS))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Hasil OK, NG, dan belum ada hasil untuk kalibrasi dan verifikasi.
     * Item NG berarti perlu direvisi, jadi daftarnya ditampilkan di dashboard.
     */
    public function hasilCapaian(int $tahun, ?int $bulan = null): array
    {
        $kalibrasi = InternalCalibrationListUp::where('tahun', $tahun)
            ->get(['tool_name', 'shop', 'company', 'calibration_date', 'jgm']);

        $verifikasiInternal = InternalVerificationSchedule::where('tahun', $tahun)
            ->get(['tool_name', 'shop', 'company', 'period1_verification_date', 'period1_jgm', 'period2_verification_date', 'period2_jgm']);

        $qc2 = Qc2Verification::where('tahun', $tahun)
            ->get(['tool_name', 'shop', 'company', 'period1_verification_date', 'period1_jgm']);

        $verifikasiP1 = $verifikasiInternal;
        $verifikasiP2 = $verifikasiInternal;
        if ($bulan !== null) {
            $kalibrasi = $kalibrasi->filter(fn ($row) => $this->matchesDateFilter($row->calibration_date, $tahun, $bulan))->values();
            $verifikasiP1 = $verifikasiInternal->filter(fn ($row) => $this->matchesDateFilter($row->period1_verification_date, $tahun, $bulan))->values();
            $verifikasiP2 = $verifikasiInternal->filter(fn ($row) => $this->matchesDateFilter($row->period2_verification_date, $tahun, $bulan))->values();
            $qc2 = $qc2->filter(fn ($row) => $this->matchesDateFilter($row->period1_verification_date, $tahun, $bulan))->values();
        }

        $kartu = [
            'kalibrasi' => ['judul' => 'Kalibrasi internal', 'rekap' => $this->rekapStatus($kalibrasi->pluck('jgm'))],
            'verifikasi_internal' => [
                'judul' => 'Verifikasi internal',
                'rekap' => $this->rekapStatus(
                    $verifikasiP1->pluck('period1_jgm')->concat($verifikasiP2->pluck('period2_jgm'))
                ),
            ],
            'verifikasi_p1' => ['judul' => 'Verifikasi internal periode 1', 'rekap' => $this->rekapStatus($verifikasiP1->pluck('period1_jgm'))],
            'verifikasi_p2' => ['judul' => 'Verifikasi internal periode 2', 'rekap' => $this->rekapStatus($verifikasiP2->pluck('period2_jgm'))],
            'qc2' => ['judul' => 'Verifikasi QC2', 'rekap' => $this->rekapStatus($qc2->pluck('period1_jgm'))],
        ];

        $ng = collect();

        foreach ($kalibrasi as $r) {
            if ($this->statusOf($r->jgm) === 'NG') {
                $ng->push($this->barisNg('Kalibrasi internal', $r->tool_name, $r->shop, $r->company, $r->calibration_date));
            }
        }

        foreach ($verifikasiInternal as $r) {
            if (($bulan === null || $this->matchesDateFilter($r->period1_verification_date, $tahun, $bulan)) && $this->statusOf($r->period1_jgm) === 'NG') {
                $ng->push($this->barisNg('Verifikasi internal P1', $r->tool_name, $r->shop, $r->company, $r->period1_verification_date));
            }
            if (($bulan === null || $this->matchesDateFilter($r->period2_verification_date, $tahun, $bulan)) && $this->statusOf($r->period2_jgm) === 'NG') {
                $ng->push($this->barisNg('Verifikasi internal P2', $r->tool_name, $r->shop, $r->company, $r->period2_verification_date));
            }
        }

        foreach ($qc2 as $r) {
            if ($this->statusOf($r->period1_jgm) === 'NG') {
                $ng->push($this->barisNg('Verifikasi QC2', $r->tool_name, $r->shop, $r->company, $r->period1_verification_date));
            }
        }

        return [
            'kartu' => $kartu,
            'perlu_revisi' => $ng->count(),
            'ng_daftar' => $ng->take(20)->values()->all(),
        ];
    }

    /** Status OK atau NG. Nilai lain (kosong, dll.) dianggap belum ada hasil. */
    private function statusOf(mixed $nilai): string
    {
        $status = strtoupper(trim((string) $nilai));

        return in_array($status, ['OK', 'NG'], true) ? $status : 'BELUM';
    }

    /** Hitung jumlah OK, NG, dan belum ada hasil beserta persentasenya untuk bilah kartu. */
    private function rekapStatus(Collection $nilai): array
    {
        $status = $nilai->map(fn ($v) => $this->statusOf($v));
        $ok = $status->filter(fn (string $s) => $s === 'OK')->count();
        $ng = $status->filter(fn (string $s) => $s === 'NG')->count();
        $belum = $status->filter(fn (string $s) => $s === 'BELUM')->count();
        $total = $ok + $ng + $belum;
        $persen = fn (int $n): float => $total ? round($n / $total * 100, 1) : 0.0;

        return [
            'ok' => $ok,
            'ng' => $ng,
            'belum' => $belum,
            'total' => $total,
            'persen_ok' => $persen($ok),
            'persen_ng' => $persen($ng),
            'persen_belum' => $persen($belum),
        ];
    }

    private function barisNg(string $jenis, ?string $nama, ?string $shop, ?string $company, mixed $tanggal): array
    {
        return [
            'jenis' => $jenis,
            'nama' => $nama ?: '-',
            'shop' => $shop ?: '-',
            'company' => $company ?: '-',
            'tanggal' => $tanggal ? $this->tanggal(Carbon::parse($tanggal)->toDateString()) : '-',
        ];
    }

    /** Data empat kartu utama: master calibrator, kalibrasi internal, verifikasi, dan pencapaian. */
    public function kartuUtama(int $tahun, array $hasil, ?int $bulan = null): array
    {
        $kolomBulan = [1 => 'jan', 2 => 'feb', 3 => 'mar', 4 => 'apr', 5 => 'may', 6 => 'jun', 7 => 'jul', 8 => 'aug', 9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec'];
        $kolomJumlah = $bulan === null ? 'qty' : $kolomBulan[$bulan];
        $kalibrasi = Internal::where('tahun', $tahun)
            ->selectRaw('company, SUM(`' . $kolomJumlah . '`) as nilai')
            ->groupBy('company')
            ->orderByDesc('nilai')
            ->get()
            ->map(fn ($r) => ['nama' => $r->company ?: '-', 'nilai' => (int) $r->nilai])
            ->values();

        $kolomRealisasi = $bulan === null ? 'total' : $kolomBulan[$bulan];
        $realisasi = Verification::where('tahun', $tahun)
            ->selectRaw('company, tipe, COUNT(*) as jumlah, SUM(`' . $kolomRealisasi . '`) as pcs')
            ->groupBy('company', 'tipe')
            ->get()
            ->groupBy(fn ($r) => $r->company ?: '-')
            ->map(fn (Collection $items, string $nama) => [
                'nama' => $nama,
                'data' => (int) $items->sum('jumlah'),
                'pcs' => (int) $items->sum('pcs'),
                'rincian' => $items
                    ->map(fn ($r) => ucfirst(strtolower((string) $r->tipe)) . ' ' . (int) $r->jumlah)
                    ->implode(' · '),
            ])
            ->values();

        $jadwal = InternalVerificationSchedule::where('tahun', $tahun)
            ->selectRaw('company, COUNT(*) as nilai')
            ->groupBy('company')
            ->orderByDesc('nilai')
            ->get()
            ->map(fn ($r) => ['nama' => $r->company ?: '-', 'nilai' => (int) $r->nilai])
            ->values();

        return [
            'master' => [
                'small_tool' => Tool::where('category', 'Small Tool')->count(),
                'master_calibrator' => MasterCalibrator::where('tahun', $tahun)->count(),
                'mesin' => ExternalMachine::where('tahun', $tahun)->count(),
            ],
            'kalibrasi' => [
                'total' => (int) $kalibrasi->sum('nilai'),
                'perusahaan' => $kalibrasi->all(),
            ],
            'verifikasi' => [
                'total' => (int) $realisasi->sum('pcs'),
                'realisasi' => $realisasi->all(),
                'jadwal' => $jadwal->all(),
            ],
            'pencapaian' => $hasil['kartu'],
            'perlu_revisi' => $hasil['perlu_revisi'],
        ];
    }

    /** Log aktivitas terbaru (hanya untuk admin). */
    public function aktivitas(int $limit = 5): array
    {
        return ActivityLog::latest('id')
            ->whereNotIn('aksi', ['LOGIN', 'LOGOUT'])
            ->limit($limit)
            ->get(['user_name', 'aksi', 'jenis_data', 'keterangan', 'created_at'])
            ->map(fn (ActivityLog $a) => [
                'user' => $a->user_name ?? '-',
                'aksi' => $a->aksi,
                'jenis' => $a->jenis_data ?? '-',
                'keterangan' => $a->keterangan ?? '-',
                'waktu' => $a->created_at?->format('d M Y H:i') ?? '-',
            ])
            ->all();
    }

    /**
     * Enam sumber data untuk grafik Pareto. Setiap sumber dikirim sekaligus ke browser,
     * sehingga dropdown bisa berganti grafik tanpa memuat ulang halaman.
     */
    public function pareto(int $tahun, Collection $jadwal, Collection $mesin, ?int $bulanDipilih = null): array
    {
        // Jenis kerusakan dari Rekap Data NG
        $defect = [];
        foreach (ToolDefect::where('tahun', $tahun)->get() as $row) {
            foreach (ToolDefect::COUNT_FIELDS as $field) {
                $value = $field === 'erorr'
                    ? (int) ($row->getAttribute('error') ?? $row->getAttribute('erorr') ?? 0)
                    : (int) ($row->getAttribute($field) ?? 0);
                $label = strtoupper(str_replace('_', ' ', $field));
                $defect[$label] = ($defect[$label] ?? 0) + $value;
            }
        }

        // Bulan dari order NG (List Up NG). Dihitung di PHP agar tidak bergantung pada fungsi SQL tertentu.
        $bulan = [];
        $ngDated = ListUpNg::where('tahun', $tahun)->whereNotNull('ng_date');
        if ($bulanDipilih !== null) $ngDated->whereMonth('ng_date', $bulanDipilih);
        foreach ($ngDated->pluck('ng_date') as $tanggal) {
            $label = self::BULAN[(int) Carbon::parse($tanggal)->format('n')];
            $bulan[$label] = ($bulan[$label] ?? 0) + 1;
        }

        // Jadwal dan mesin yang belum selesai, dikelompokkan per jenis
        $belumSelesai = $jadwal->concat($mesin)
            ->filter(fn (array $r) => $r['sisa'] >= -self::LATE_LIMIT_DAYS && $r['sisa'] <= $r['batas'])
            ->groupBy('jenis')
            ->map(fn (Collection $items) => $items->count())
            ->all();

        return [
            'defect' => $this->paretoBlock('Jenis kerusakan NG', 'Frekuensi tiap jenis kerusakan dari Rekap Data NG.', $defect, 12),
            'divisi' => $this->paretoBlock('Kontribusi NG per divisi', 'Jumlah order NG (List Up NG) per divisi.', $this->countBy($tahun, 'division', $bulanDipilih), 12),
            'alat' => $this->paretoBlock('Alat penyumbang NG', 'Jumlah order NG per nama alat, 15 teratas.', $this->countBy($tahun, 'tool_name', $bulanDipilih), 15),
            'kategori' => $this->paretoBlock('Kategori NG', 'Jumlah order NG per kategori.', $this->countBy($tahun, 'category_ng', $bulanDipilih), 12),
            'bulan' => $this->paretoBlock('Order NG per bulan', 'Jumlah order NG setiap bulan.', $bulan, 12),
            'belum_selesai' => $this->paretoBlock('Jadwal belum selesai per jenis', 'Verifikasi, kalibrasi, dan mesin yang terlambat atau jatuh tempo dalam jendela pengingat.', $belumSelesai, 12),
        ];
    }

    private function countBy(int $tahun, string $column, ?int $bulan = null): array
    {
        $query = ListUpNg::where('tahun', $tahun);
        if ($bulan !== null) $query->whereMonth('ng_date', $bulan);

        return $query
            ->selectRaw("{$column} as label, COUNT(*) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn ($r) => [(string) $r->label => (int) $r->total])
            ->all();
    }

    /** Hitung data Pareto: diurutkan menurun, lalu persentase kumulatif terhadap total semua data. */
    private function paretoBlock(string $judul, string $deskripsi, array $data, int $limit): array
    {
        $semua = collect($data)
            ->filter(fn ($value, $label) => trim((string) $label) !== '' && (int) $value > 0)
            ->sortDesc();

        $total = (int) $semua->sum();
        $teratas = $semua->take($limit);

        $labels = [];
        $values = [];
        $kumulatif = [];
        $jalan = 0;

        foreach ($teratas as $label => $value) {
            $jalan += (int) $value;
            $labels[] = (string) $label;
            $values[] = (int) $value;
            $kumulatif[] = $total ? round($jalan / $total * 100, 1) : 0;
        }

        return [
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'labels' => $labels,
            'values' => $values,
            'kumulatif' => $kumulatif,
            'total' => $total,
        ];
    }

    /** Empat periode 6 bulan: dua semester tahun laporan + dua semester tahun berikutnya. */
    private function warnaPeriode(int $tahun, Carbon $today): array
    {
        $kini = $today->year . '_' . ($today->month <= 6 ? 1 : 2);
        $hasil = [];

        foreach ([$tahun, $tahun + 1] as $th) {
            foreach ([1, 2] as $sem) {
                $warna = Setting::warnaPeriode($th, $sem);
                $hex = ltrim($warna, '#');
                $terang = (hexdec(substr($hex, 0, 2)) * 299
                        + hexdec(substr($hex, 2, 2)) * 587
                        + hexdec(substr($hex, 4, 2)) * 114) / 1000;

                $hasil[] = [
                    'label' => ($sem === 1 ? 'Jan - Jun ' : 'Jul - Des ') . $th,
                    'warna' => $warna,
                    'teks' => $terang > 150 ? '#0f172a' : '#ffffff',
                    'aktif' => "{$th}_{$sem}" === $kini,
                ];
            }
        }

        return $hasil;
    }

    private function jadwal(Carbon $today): Collection
    {
        return app(ReminderService::class)->activeScheduleItems($today)
            ->map(fn ($i) => $this->row(
                $i->category,
                $i->tool_name,
                $i->shop ? 'Shop: ' . $i->shop : null,
                $i->next_date,
                (int) $i->sisa_hari,
                5
            ))
            ->values();
    }

    private function mesin(Carbon $today, Collection $doneMachineIds): Collection
    {
        $selesai = $doneMachineIds->flip();
        $batas = Setting::warningStandar();

        return ExternalMachine::whereNotNull('next_date')
            ->whereDate('next_date', '<=', $today->copy()->addDays($batas)->toDateString())
            ->orderBy('next_date')
            ->get()
            ->reject(fn (ExternalMachine $m) => $selesai->has($m->id))
            ->map(function (ExternalMachine $m) use ($today) {
                $due = Carbon::parse($m->next_date)->startOfDay();

                return $this->row(
                    'Mesin eksternal',
                    $m->tool_name,
                    null,
                    $due->toDateString(),
                    (int) $today->diffInDays($due, false),
                    Setting::warningCepat()
                );
            })
            ->values();
    }

    private function row(string $jenis, string $nama, ?string $detail, string $due, int $sisa, int $batas): array
    {
        return [
            'jenis' => $jenis,
            'nama' => $nama,
            'detail' => $detail,
            'jatuh_tempo' => $this->tanggal($due),
            'tanggal_iso' => $due,
            'sisa' => $sisa,
            'batas' => $batas,
            'keterangan' => $sisa < 0
                ? 'Terlambat ' . abs($sisa) . ' hari'
                : ($sisa === 0 ? 'Hari ini' : $sisa . ' hari lagi'),
        ];
    }

    private function tanggal(string $ymd): string
    {
        $d = Carbon::parse($ymd);

        return $d->day . ' ' . self::BULAN[$d->month] . ' ' . $d->year;
    }
}
