<?php

namespace App\Services\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Kedatangan;
use App\Models\DataInventoryAlatUkur\Keluar;
use App\Models\DataInventoryAlatUkur\Masuk;
use App\Models\DataInventoryAlatUkur\RekapAlatUkur;
use App\Models\DataInventoryAlatUkur\ReturnPleaseUpdate;
use App\Models\DataInventoryAlatUkur\Spp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

class InventoryImporter
{
    private array $counts = [];
    private array $warnings = [];

    public function import(string $path, bool $fresh = false): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        $this->counts = [];
        $this->warnings = [];

        DB::transaction(function () use ($book, $fresh) {
            if ($fresh) {
                $this->clearImportedData();
            }
            $this->importRekap($this->sheet($book, 'REKAP ALAT UKUR'));
            $this->importMasuk($this->sheet($book, 'MASUK'));
            $this->importKeluar($this->sheet($book, 'KELUAR'));
            $this->importSpp($this->sheet($book, 'SPP'));
            $this->importKedatangan($this->sheet($book, 'KEDATANGAN'));
            $this->importReturn($this->sheet($book, 'RETURN PLEASE UPDATE !!'));
        });

        return ['counts' => $this->counts, 'warnings' => $this->warnings];
    }

    private function importRekap(Worksheet $s): void
    {
        $g = $this->grid($s, 'M');
        for ($r = 4; $r <= count($g); $r++) {
            $kode = $this->txt($this->col($g, $r, 'B'));
            if ($kode === null) {
                continue;
            }
            RekapAlatUkur::updateOrCreate(['kode_alat_ukur' => $kode], [
                'nama_alat_ukur' => $this->txt($this->col($g, $r, 'C')),
                'kategori' => $this->txt($this->col($g, $r, 'D')),
                'type' => $this->txt($this->col($g, $r, 'E')),
                'size' => $this->txt($this->col($g, $r, 'F')),
                'number_seri' => $this->txt($this->col($g, $r, 'G')),
                'number_reg' => $this->txt($this->col($g, $r, 'H')),
                'number_order' => $this->txt($this->col($g, $r, 'I')),
                'stock_awal' => $this->int($this->col($g, $r, 'J')),
                'source_key' => "REKAP:{$r}",
            ]);
            $this->bump('rekap_alat_ukur');
        }
    }

    private function importMasuk(Worksheet $s): void
    {
        $g = $this->grid($s, 'K');
        for ($r = 4; $r <= count($g); $r++) {
            $kode = $this->txt($this->col($g, $r, 'C'));
            if ($kode === null) {
                continue;
            }
            $tanggal = $this->date($this->col($g, $r, 'B'));
            if ($tanggal === null) {
                $this->warn("MASUK baris {$r}: tanggal kosong atau tidak valid, dilewati.");
                continue;
            }
            if (!RekapAlatUkur::where('kode_alat_ukur', $kode)->exists()) {
                $this->warn("MASUK baris {$r}: kode '{$kode}' tidak ada di REKAP ALAT UKUR, dilewati.");
                continue;
            }
            Masuk::updateOrCreate(['source_key' => "MASUK:{$r}"], [
                'tanggal' => $tanggal,
                'kode_alat_ukur' => $kode,
                'jumlah_masuk' => $this->int($this->col($g, $r, 'K')),
            ]);
            $this->bump('masuk');
        }
    }

    private function importKeluar(Worksheet $s): void
    {
        $g = $this->grid($s, 'M');
        for ($r = 4; $r <= count($g); $r++) {
            $kode = $this->txt($this->col($g, $r, 'C'));
            if ($kode === null) {
                continue;
            }
            $tanggal = $this->date($this->col($g, $r, 'B'));
            if ($tanggal === null) {
                $this->warn("KELUAR baris {$r}: tanggal kosong atau tidak valid, dilewati.");
                continue;
            }
            if (!RekapAlatUkur::where('kode_alat_ukur', $kode)->exists()) {
                $this->warn("KELUAR baris {$r}: kode '{$kode}' tidak ada di REKAP ALAT UKUR, dilewati.");
                continue;
            }
            Keluar::updateOrCreate(['source_key' => "KELUAR:{$r}"], [
                'tanggal' => $tanggal,
                'kode_alat_ukur' => $kode,
                'jumlah_keluar' => $this->int($this->col($g, $r, 'K')),
                'dept' => $this->txt($this->col($g, $r, 'L')),
                'penerima' => $this->txt($this->col($g, $r, 'M')),
            ]);
            $this->bump('keluar');
        }
    }

    private function importSpp(Worksheet $s): void
    {
        $g = $this->grid($s, 'AD');
        for ($r = 3; $r <= count($g); $r++) {
            $sppNumber = $this->txt($this->col($g, $r, 'N'));
            if ($sppNumber === null) {
                continue;
            }
            Spp::updateOrCreate(['spp_number' => $sppNumber], [
                'year' => $this->int($this->col($g, $r, 'A')) ?: (int) date('Y'),
                'status_spp' => $this->txt($this->col($g, $r, 'B')),
                'tool_name' => $this->txt($this->col($g, $r, 'C')),
                'type' => $this->txt($this->col($g, $r, 'D')),
                'size' => $this->txt($this->col($g, $r, 'E')),
                'part_name' => $this->txt($this->col($g, $r, 'F')),
                'part_number' => $this->txt($this->col($g, $r, 'G')),
                'process_name' => $this->txt($this->col($g, $r, 'H')),
                'status_order' => $this->txt($this->col($g, $r, 'I')),
                'shop' => $this->txt($this->col($g, $r, 'J')),
                'qty_pcs' => $this->int($this->col($g, $r, 'K')),
                'order_no' => $this->txt($this->col($g, $r, 'L')),
                'maker' => $this->txt($this->col($g, $r, 'M')),
                'spp_number' => $sppNumber,
                'progress_sign_issued' => $this->date($this->col($g, $r, 'O')),
                'progress_sign_spv' => $this->date($this->col($g, $r, 'P')),
                'progress_sign_asst_man' => $this->date($this->col($g, $r, 'Q')),
                'progress_sign_gm' => $this->date($this->col($g, $r, 'R')),
                'progress_sign_asst_presdir' => $this->date($this->col($g, $r, 'S')),
                'progress_sign_status' => $this->txt($this->col($g, $r, 'T')),
                'progress_po_received_spp' => $this->date($this->col($g, $r, 'U')),
                'progress_po_estimate_make_po' => $this->date($this->col($g, $r, 'V')),
                'progress_po_purch' => $this->date($this->col($g, $r, 'W')),
                'progress_po_presdir' => $this->date($this->col($g, $r, 'X')),
                'po_qty_pcs' => $this->int($this->col($g, $r, 'Y')) ?: null,
                'eta_hamatetsu' => $this->date($this->col($g, $r, 'Z')),
                'date_received' => $this->date($this->col($g, $r, 'AA')),
                'received_qty_pcs' => $this->int($this->col($g, $r, 'AB')) ?: null,
                'note' => $this->txt($this->col($g, $r, 'AC')),
                'status_order_final' => $this->txt($this->col($g, $r, 'AD')),
                'source_key' => "SPP:{$r}",
            ]);
            $this->bump('spp');
        }
    }

    private function importKedatangan(Worksheet $s): void
    {
        $g = $this->grid($s, 'AE');
        for ($r = 3; $r <= count($g); $r++) {
            $tool = $this->txt($this->col($g, $r, 'E'));
            if ($tool === null) {
                continue;
            }
            Kedatangan::updateOrCreate(['source_key' => "KEDATANGAN:{$r}"], [
                'no' => $this->int($this->col($g, $r, 'B')),
                'received_date' => $this->date($this->col($g, $r, 'C')) ?? now()->toDateString(),
                'spp_number' => $this->txt($this->col($g, $r, 'D')),
                'tool_name' => $tool,
                'type' => $this->txt($this->col($g, $r, 'F')),
                'size' => $this->txt($this->col($g, $r, 'G')),
                'number_seri' => $this->txt($this->col($g, $r, 'H')),
                'number_reg' => $this->txt($this->col($g, $r, 'I')),
                'part_name' => $this->txt($this->col($g, $r, 'J')),
                'part_number' => $this->txt($this->col($g, $r, 'K')),
                'process_name' => $this->txt($this->col($g, $r, 'L')),
                'status_order' => $this->txt($this->col($g, $r, 'M')),
                'maker' => $this->txt($this->col($g, $r, 'N')),
                'dept' => $this->txt($this->col($g, $r, 'O')),
                'distribution_date' => $this->date($this->col($g, $r, 'P')),
                'note' => $this->txt($this->col($g, $r, 'Q')),
                'klasifikasi' => $this->txt($this->col($g, $r, 'R')),
                'schedule_type' => $this->txt($this->col($g, $r, 'S')),
                'jan' => $this->monthValue($this->col($g, $r, 'T')),
                'feb' => $this->monthValue($this->col($g, $r, 'U')),
                'mar' => $this->monthValue($this->col($g, $r, 'V')),
                'apr' => $this->monthValue($this->col($g, $r, 'W')),
                'may' => $this->monthValue($this->col($g, $r, 'X')),
                'jun' => $this->monthValue($this->col($g, $r, 'Y')),
                'jul' => $this->monthValue($this->col($g, $r, 'Z')),
                'aug' => $this->monthValue($this->col($g, $r, 'AA')),
                'sep' => $this->monthValue($this->col($g, $r, 'AB')),
                'oct' => $this->monthValue($this->col($g, $r, 'AC')),
                'nov' => $this->monthValue($this->col($g, $r, 'AD')),
                'dec' => $this->monthValue($this->col($g, $r, 'AE')),
            ]);
            $this->bump('kedatangan');
        }
    }

    private function importReturn(Worksheet $s): void
    {
        $g = $this->grid($s, 'X');
        for ($r = 3; $r <= count($g); $r++) {
            $tool = $this->txt($this->col($g, $r, 'B'));
            if ($tool === null) {
                continue;
            }
            ReturnPleaseUpdate::updateOrCreate(['source_key' => "RETURN:{$r}"], [
                'no' => $this->int($this->col($g, $r, 'A')),
                'tool_name' => $tool,
                'type' => $this->txt($this->col($g, $r, 'C')),
                'size' => $this->txt($this->col($g, $r, 'D')),
                'number_seri' => $this->txt($this->col($g, $r, 'E')),
                'number_reg' => $this->txt($this->col($g, $r, 'F')),
                'part_name' => $this->txt($this->col($g, $r, 'G')),
                'part_number' => $this->txt($this->col($g, $r, 'H')),
                'process_name' => $this->txt($this->col($g, $r, 'I')),
                'status_order' => $this->txt($this->col($g, $r, 'J')),
                'maker' => $this->txt($this->col($g, $r, 'K')),
                'received_date_1st' => $this->date($this->col($g, $r, 'L')),
                'date_claim' => $this->date($this->col($g, $r, 'M')),
                'shop' => $this->txt($this->col($g, $r, 'N')),
                'jgm' => $this->txt($this->col($g, $r, 'O')),
                'note_ng' => $this->txt($this->col($g, $r, 'P')),
                'action' => $this->txt($this->col($g, $r, 'Q')),
                'pic' => $this->txt($this->col($g, $r, 'R')),
                'received_date_2nd' => $this->date($this->col($g, $r, 'S')),
                'jgm_2' => $this->txt($this->col($g, $r, 'T')),
                'note_ng_2' => $this->txt($this->col($g, $r, 'U')),
                'received_date_3rd' => $this->date($this->col($g, $r, 'V')),
                'jgm_3' => $this->txt($this->col($g, $r, 'W')),
                'note_ng_3' => $this->txt($this->col($g, $r, 'X')),
            ]);
            $this->bump('return_please_update');
        }
    }

    private function sheet(Spreadsheet $book, string $name): Worksheet
    {
        $sheet = $book->getSheetByName($name);
        if (!$sheet) {
            throw new RuntimeException("Sheet '{$name}' tidak ditemukan di file Excel.");
        }
        return $sheet;
    }

    private function grid(Worksheet $s, ?string $lastColumn = null): array
    {
        $maxRow = max(1, $s->getHighestDataRow());
        $lastColumn ??= $s->getHighestDataColumn();
        $range = 'A1:' . $lastColumn . $maxRow;
        return $s->rangeToArray($range, null, false, false, false);
    }

    private function monthValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value) && (float) $value > 10000) {
            return $this->date($value);
        }
        return $this->txt($value);
    }

    private function cell(array $g, int $row, int $col): mixed
    {
        return $g[$row - 1][$col - 1] ?? null;
    }

    private function col(array $g, int $row, string $letter): mixed
    {
        return $this->cell($g, $row, Coordinate::columnIndexFromString($letter));
    }

    private function clearImportedData(): void
    {
        foreach ([
            'rekap_alat_ukur' => RekapAlatUkur::class,
            'masuk' => Masuk::class,
            'keluar' => Keluar::class,
            'spp' => Spp::class,
            'kedatangan' => Kedatangan::class,
            'return_please_update' => ReturnPleaseUpdate::class,
        ] as $table => $model) {
            $model::whereNotNull('source_key')->delete();
        }
    }

    private function txt(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $value));
        return $text === '' ? null : $text;
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int) round((float) $value) : 0;
    }

    private function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function warn(string $message): void
    {
        $this->warnings[] = $message;
    }

    private function bump(string $key, int $n = 1): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + $n;
    }
}
