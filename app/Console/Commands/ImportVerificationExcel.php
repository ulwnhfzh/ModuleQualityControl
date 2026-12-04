<?php

namespace App\Console\Commands;

use App\Support\VerificationTools;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ImportVerificationExcel extends Command
{
    protected $signature = 'verifikasi:import-excel {file : Path file .xlsx}
        {--tahun=2026}
        {--company=HAMATETSU}
        {--apply : Tulis ke database (tanpa opsi ini hanya dry-run)}
        {--replace-legacy : Hapus baris lama tanpa import_key untuk tahun & company ini}';

    protected $description = 'Impor item verifikasi dari sheet per tool di Excel (kolom H dan K)';

    private const FIRST_ROW    = 6;
    private const TARGET_SHEET = 'TARGET PENCAPAIAN';
    private const SKIP_LABELS  = ['TTL', 'AWAL', 'AKHIR', 'W1', 'W2', 'W3', 'W4'];

    public function handle(): int
    {
        $file    = (string) $this->argument('file');
        $tahun   = (int) $this->option('tahun');
        $company = (string) $this->option('company');

        $reader = IOFactory::createReaderForFile($file);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($file);

        $items = $this->readItems($spreadsheet, $tahun, $company);
        $ok    = $this->reconcile($spreadsheet, $items);

        $this->info('Total item terbaca: ' . count($items));

        if (! $this->option('apply')) {
            $this->info('Dry-run selesai. Belum ada data yang ditulis.');
            return self::SUCCESS;
        }

        if (! $ok) {
            $this->error('Rekonsiliasi tidak cocok dengan sheet TARGET PENCAPAIAN. Impor dibatalkan.');
            return self::FAILURE;
        }

        $now = now();
        DB::transaction(function () use ($items, $tahun, $company, $now) {
            if ($this->option('replace-legacy')) {
                $deleted = DB::table('verifikasi_internal_schedules')
                    ->where('tahun', $tahun)
                    ->where('company', $company)
                    ->whereNull('import_key')
                    ->delete();
                $this->info("Baris lama dihapus: {$deleted}");
            }

            foreach ($items as $item) {
                $key = $item['import_key'];
                unset($item['import_key']);

                DB::table('verifikasi_internal_schedules')->updateOrInsert(
                    ['import_key' => $key],
                    $item + ['import_key' => $key, 'updated_at' => $now, 'created_at' => $now]
                );
            }
        });

        $this->info('Impor selesai.');
        return self::SUCCESS;
    }

    private function readItems(Spreadsheet $spreadsheet, int $tahun, string $company): array
    {
        $items = [];
        $seen  = [];

        foreach (config('verification_tools.sheets') as $name) {
            $sheet = $this->sheetByName($spreadsheet, $name);
            if ($sheet === null) {
                $this->warn("Sheet tidak ditemukan: {$name}");
                continue;
            }

            $tool = VerificationTools::canonical($name);

            for ($r = self::FIRST_ROW; $r <= $sheet->getHighestRow(); $r++) {
                $label = trim((string) $sheet->getCell("B{$r}")->getValue());
                if ($label === '' || in_array(mb_strtoupper($label), self::SKIP_LABELS, true)) {
                    continue;
                }

                $p1 = $this->date($sheet->getCell("H{$r}")->getValue());
                $p2 = $this->date($sheet->getCell("K{$r}")->getValue());
                if ($p1 === null && $p2 === null) {
                    continue;
                }

                $type   = $this->str($sheet->getCell("C{$r}")->getValue());
                $spec   = $this->str($sheet->getCell("D{$r}")->getValue());
                $serial = $this->str($sheet->getCell("E{$r}")->getValue());
                $reg    = $this->str($sheet->getCell("F{$r}")->getValue());
                $shop   = $this->str($sheet->getCell("G{$r}")->getValue());

                // Kunci unik: item identik di sheet yang sama diberi nomor urut (#1, #2, ...)
                $base = implode('|', [$tahun, $company, $tool, $type, $spec, $serial, $reg, $shop]);
                $seen[$base] = ($seen[$base] ?? 0) + 1;

                $items[] = [
                    'import_key'                     => "{$base}|#{$seen[$base]}",
                    'tahun'                          => $tahun,
                    'company'                        => $company,
                    'tool_name'                      => $tool,
                    'tool_type'                      => $type,
                    'specification'                  => $spec,
                    'serial_number'                  => $serial,
                    'registration_number'            => $reg,
                    'shop'                           => $shop,
                    'period1_verification_date'      => $p1?->toDateString(),
                    'period1_next_verification_date' => $p1?->copy()->addMonths(6)->subDay()->toDateString(),
                    'period1_jgm'                    => $this->str($sheet->getCell("J{$r}")->getValue()),
                    'period2_verification_date'      => $p2?->toDateString(),
                    'period2_next_verification_date' => $p2?->copy()->addMonths(6)->subDay()->toDateString(),
                    'period2_jgm'                    => $this->str($sheet->getCell("M{$r}")->getValue()),
                ];
            }
        }

        return $items;
    }

    private function reconcile(Spreadsheet $spreadsheet, array $items): bool
    {
        $target = $this->sheetByName($spreadsheet, self::TARGET_SHEET);
        if ($target === null) {
            $this->warn('Sheet TARGET PENCAPAIAN tidak ditemukan, rekonsiliasi dilewati.');
            return true;
        }

        $actual = array_fill(1, 12, 0);
        foreach ($items as $it) {
            if ($it['period1_verification_date']) {
                $m = (int) substr($it['period1_verification_date'], 5, 2);
                if ($m <= 6) $actual[$m]++;
            }
            if ($it['period2_verification_date']) {
                $m = (int) substr($it['period2_verification_date'], 5, 2);
                if ($m >= 7) $actual[$m]++;
            }
        }

        $ok = true;
        $rows = [];
        $months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        for ($m = 1; $m <= 12; $m++) {
            // Excel: periode 1 di M4:R4, periode 2 di AH4:AM4
            $col = $m <= 6 ? 12 + $m : 27 + $m;
            $expected = (int) $target->getCell(Coordinate::stringFromColumnIndex($col) . '4')->getValue();
            $match = $expected === $actual[$m];
            $ok = $ok && $match;
            $rows[] = [$months[$m - 1], $expected, $actual[$m], $match ? 'Ya' : 'TIDAK'];
        }

        $this->table(['Bulan', 'Excel', 'Hasil impor', 'Cocok'], $rows);
        return $ok;
    }

    private function sheetByName(Spreadsheet $spreadsheet, string $name): ?Worksheet
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if (trim($sheet->getTitle()) === $name) {
                return $sheet;
            }
        }
        return null;
    }

    private function date(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            $date = Carbon::instance($value);
        } elseif (is_numeric($value)) {
            $date = Carbon::instance(XlsDate::excelToDateTimeObject((float) $value));
        } else {
            try {
                $date = Carbon::parse((string) $value);
            } catch (\Throwable) {
                return null;
            }
        }
        // Tanggal sebelum 2000 dianggap hasil rumus Excel kosong (sama dengan ScheduleExpiryNotifier)
        return $date->year >= 2000 ? $date->startOfDay() : null;
    }

    private function str(mixed $value): ?string
    {
        $s = trim((string) ($value ?? ''));
        return $s === '' ? null : preg_replace('/\s+/', ' ', $s);
    }
}