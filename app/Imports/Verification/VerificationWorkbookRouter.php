<?php

namespace App\Imports\Verification;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class VerificationWorkbookRouter
{
    public const SIX_MONTH = 'six_month';
    public const ONE_YEAR = 'one_year';

    /**
     * @return array{six_month: ?array{index:int,title:string}, one_year: ?array{index:int,title:string}, skipped: array<int, array{sheet:string,reason:string}>}
     */
    public static function route(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('File workbook tidak dapat dibaca.');
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $routes = [self::SIX_MONTH => null, self::ONE_YEAR => null];
        $skipped = [];

        try {
            foreach ($spreadsheet->getAllSheets() as $index => $sheet) {
                $title = $sheet->getTitle();
                $type = self::classify($sheet);

                if ($type === null) {
                    $skipped[] = ['sheet' => $title, 'reason' => 'Bukan sheet verifikasi periodik'];
                    continue;
                }

                if ($routes[$type] !== null) {
                    $skipped[] = ['sheet' => $title, 'reason' => 'Duplikat, sudah dipakai sheet ' . $routes[$type]['title']];
                    continue;
                }

                $routes[$type] = ['index' => $index, 'title' => $title];
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return [
            'six_month' => $routes[self::SIX_MONTH],
            'one_year' => $routes[self::ONE_YEAR],
            'skipped' => $skipped,
        ];
    }

    private static function classify(Worksheet $sheet): ?string
    {
        // Sheet pewarnaan (WARNA ...) tidak dipakai sebagai sumber data.
        $title = mb_strtoupper($sheet->getTitle());
        if (str_contains($title, 'WARNA')) {
            return null;
        }

        if (preg_match('/\b6\s*MON(?:T|TH)?\b/u', $title)) {
            return self::SIX_MONTH;
        }
        if (preg_match('/\b1\s*YEAR\b/u', $title)) {
            return self::ONE_YEAR;
        }

        $cells = self::topCells($sheet, 12);

        // Penanda utama: teks "PERIODE : 6 BULAN" atau "PERIODE : 1 TAHUN".
        foreach ($cells as $cell) {
            if (preg_match('/PERIODE\s*:?\s*6\s*BU/u', $cell)) {
                return self::SIX_MONTH;
            }
            if (preg_match('/PERIODE\s*:?\s*1\s*TAH/u', $cell)) {
                return self::ONE_YEAR;
            }
        }

        // Cadangan: pola header kolom.
        $set = array_flip($cells);
        if (isset($set['JAN'], $set['DEC'])) {
            return self::ONE_YEAR;
        }
        if (isset($set['QA 1'], $set['TOTAL'])) {
            return self::SIX_MONTH;
        }

        return null;
    }

    /** @return array<int, string> Nilai huruf besar, sudah dirapikan spasinya, dari N baris pertama. */
    private static function topCells(Worksheet $sheet, int $rows): array
    {
        $lastColumn = $sheet->getHighestDataColumn();
        $grid = $sheet->rangeToArray("A1:{$lastColumn}{$rows}", null, true, false);

        $cells = [];
        foreach ($grid as $row) {
            foreach ($row as $value) {
                $text = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $value) ?? ''));
                if ($text !== '') {
                    $cells[] = $text;
                }
            }
        }

        return $cells;
    }
}