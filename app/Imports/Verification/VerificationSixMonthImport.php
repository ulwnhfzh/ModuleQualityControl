<?php

namespace App\Imports\Verification;

use App\Models\Verification;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class VerificationSixMonthImport
{
    // Header di file (huruf besar) -> nama kolom di database
    private const FIELD_MAP = [
        'QA 1' => 'qa_1',
        'QA 1.2' => 'qa_1_2',
        'QA INC' => 'qa_inc',
        'QA INSP' => 'qa_insp',
        'PPIC 1' => 'ppic_1',
        'PPIC 2' => 'ppic_2',
        'LINE SCC' => 'line_scc',
        'P1' => 'p1',
        'P2' => 'p2',
        'P3' => 'p3',
        'P5' => 'p5',
        'P6' => 'p6',
        'P7' => 'p7',
        'P8' => 'p8',
        'ENG' => 'eng',
    ];

    /**
     * @return array<int, int> jumlah alat yang di-import per periode, mis. [1 => 32, 2 => 32]
     */
    public static function run(string $path, int $tahun, int $sheetIndex): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        try {
            $sheet = $spreadsheet->getSheet($sheetIndex);
            $blocks = self::readBlocks($sheet);

            if ($blocks === []) {
                throw new RuntimeException('Tidak ditemukan tabel PERIODE 1 atau PERIODE 2 pada sheet 6 bulan.');
            }

            $periods = array_column($blocks, 'periode');
            sort($periods);
            if ($periods !== [1, 2] || \count($blocks) !== 2) {
                throw new RuntimeException('Sheet 6 bulan harus berisi tepat satu tabel PERIODE 1 dan satu tabel PERIODE 2.');
            }

            foreach ($blocks as $block) {
                if (\count($block['rows']) === 0) {
                    throw new RuntimeException('Tabel PERIODE ' . $block['periode'] . ' tidak berisi data alat.');
                }
            }

            $counts = [];

            DB::transaction(function () use ($blocks, $tahun, &$counts) {
                foreach ($blocks as $block) {
                    $periode = $block['periode'];

                    // Ganti data lama untuk periode yang sama, supaya tidak dobel
                    Verification::where('tahun', $tahun)
                        ->where('company', 'HAMATETSU')
                        ->where('tipe', 'harian')
                        ->where('periode', $periode)
                        ->delete();

                    foreach ($block['rows'] as $item) {
                        $values = array_fill_keys(array_values(self::FIELD_MAP), 0);
                        foreach ($item['values'] as $field => $value) {
                            $values[$field] = $value;
                        }

                        Verification::create(array_merge($values, [
                            'tool_name' => $item['tool'],
                            'tahun' => $tahun,
                            'tipe' => 'harian',
                            'company' => 'HAMATETSU',
                            'periode' => $periode,
                            'tanggal' => null,
                            'total' => array_sum($values),
                        ]));
                    }

                    $counts[$periode] = \count($block['rows']);
                }
            });

            return $counts;
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * Membaca setiap blok "PERIODE n" beserta baris alatnya.
     *
     * @return array<int, array{periode:int, rows:array<int, array{tool:string, values:array<string,int>}>}>
     */
    private static function readBlocks(Worksheet $sheet): array
    {
        $blocks = [];
        $highest = $sheet->getHighestDataRow();

        for ($row = 1; $row <= $highest; $row++) {
            $label = self::text($sheet, 1, $row);
            if (! preg_match('/^PERIODE\s*(\d)\s*:/', $label, $match)) {
                continue;
            }

            // Cari baris header "NO" di bawah judul periode
            $headerRow = null;
            for ($h = $row + 1; $h <= min($row + 6, $highest); $h++) {
                if (preg_match('/^NO\.?$/', self::text($sheet, 1, $h))) {
                    $headerRow = $h;
                    break;
                }
            }
            if ($headerRow === null) {
                continue;
            }

            // Petakan kolom: kolom B = TOOL NAME, sisanya sesuai FIELD_MAP
            $toolCol = null;
            $fieldCols = [];
            for ($col = 2; $col <= 30; $col++) {
                $header = self::text($sheet, $col, $headerRow);
                if ($header === 'TOOL NAME') {
                    $toolCol = $col;
                } elseif (isset(self::FIELD_MAP[$header])) {
                    $fieldCols[self::FIELD_MAP[$header]] = $col;
                }
            }
            if ($toolCol === null || $fieldCols === []) {
                continue;
            }

            // Baca baris alat sampai baris TOTAL
            $rows = [];
            for ($r = $headerRow + 1; $r <= $highest; $r++) {
                if (str_starts_with(self::text($sheet, 1, $r), 'TOTAL')) {
                    break;
                }

                $tool = trim(self::text($sheet, $toolCol, $r));
                if ($tool === '') {
                    continue;
                }

                $values = [];
                foreach ($fieldCols as $field => $col) {
                    $values[$field] = self::int($sheet, $col, $r);
                }

                $rows[] = ['tool' => $tool, 'values' => $values];
            }

            $blocks[] = ['periode' => (int) $match[1], 'rows' => $rows];
        }

        return $blocks;
    }

    private static function text(Worksheet $sheet, int $col, int $row): string
    {
        $value = $sheet->getCell([$col, $row])->getValue();

        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $value) ?? ''));
    }

    private static function int(Worksheet $sheet, int $col, int $row): int
    {
        $value = $sheet->getCell([$col, $row])->getValue();

        return is_numeric($value) ? (int) $value : 0;
    }
}