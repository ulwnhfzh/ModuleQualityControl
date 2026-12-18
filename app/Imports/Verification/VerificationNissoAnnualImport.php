<?php

namespace App\Imports\Verification;

use App\Imports\Shared\SpreadsheetInput;
use App\Models\Verification;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class VerificationNissoAnnualImport
{
    /**
     * Import one NISSHO GIKEN annual schedule containing two six-month month groups.
     */
    public static function run(string $path, int $year): int
    {
        if (! is_file($path)) {
            throw new RuntimeException('File workbook tidak dapat dibaca.');
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $candidates = [];

        try {
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                $schedule = self::readSchedule($sheet, $year);
                if ($schedule !== null) {
                    $candidates[] = $schedule;
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        if (count($candidates) !== 1) {
            throw new RuntimeException($candidates === []
                ? 'Tidak ditemukan sheet jadwal tahunan NISSHO GIKEN dengan Periode 1 (JAN-JUN) dan Periode 2 (JUL-DEC). Tidak ada data yang diimpor.'
                : 'Workbook berisi lebih dari satu sheet jadwal tahunan NISSHO GIKEN. Tidak ada data yang diimpor.');
        }

        $rows = $candidates[0];
        if ($rows === []) {
            throw new RuntimeException('Sheet jadwal tahunan NISSHO GIKEN tidak berisi data alat.');
        }

        DB::transaction(function () use ($rows, $year): void {
            Verification::query()
                ->where('company', 'NISSO GIKEN')
                ->where('tahun', $year)
                ->where('tipe', 'bulanan')
                ->delete();

            foreach ($rows as $row) {
                $values = $row['values'];
                Verification::create(array_merge($values, [
                    'tool_name' => $row['tool'],
                    'tahun' => $year,
                    'tipe' => 'bulanan',
                    'company' => 'NISSO GIKEN',
                    'periode' => null,
                    'tanggal' => null,
                    'total' => array_sum($values),
                ]));
            }
        });

        return count($rows);
    }

    /**
     * @return array<int, array{tool:string, values:array<string,int>}>|null
     */
    private static function readSchedule(Worksheet $sheet, int $year): ?array
    {
        $topText = self::topText($sheet, 10);
        $companyText = self::normalize($topText);
        if (! str_contains($companyText, 'NISSHOGIKEN') && ! str_contains($companyText, 'NISSOGIKEN')) {
            return null;
        }

        if (! preg_match('/PERIODE\s*:?\s*YEAR\s*(\d{4})/iu', $topText, $yearMatch)) {
            throw new RuntimeException('Sheet NISSHO GIKEN tidak memiliki penanda tahun yang valid.');
        }
        if ((int) $yearMatch[1] !== $year) {
            throw new RuntimeException('Tahun pada workbook NISSHO GIKEN (' . $yearMatch[1] . ') tidak sama dengan tahun yang dipilih (' . $year . ').');
        }

        $header = self::findHeader($sheet);
        if ($header === null) {
            throw new RuntimeException('Sheet NISSHO GIKEN harus memiliki header TOOL NAME, PERIODE 1, PERIODE 2, dan bulan JAN-DEC.');
        }

        $rows = [];
        $highestRow = $sheet->getHighestDataRow();
        for ($row = $header['month_row'] + 1; $row <= $highestRow; $row++) {
            $tool = trim((string) $sheet->getCell([$header['tool_column'], $row])->getValue());
            $firstColumn = self::normalize((string) $sheet->getCell([1, $row])->getValue());

            if (str_starts_with($firstColumn, 'TOTAL')) {
                break;
            }
            if ($tool === '' || in_array(self::normalize($tool), ['TOTAL', 'GRANDTOTAL'], true)) {
                continue;
            }

            $values = [];
            foreach (SpreadsheetInput::MONTH_FIELDS as $month) {
                $column = $header['month_columns'][$month];
                $values[$month] = SpreadsheetInput::integer(
                    $sheet->getCell([$column, $row])->getValue(),
                    "{$tool} / {$month}",
                );
            }

            $rows[] = ['tool' => strtoupper($tool), 'values' => $values];
        }

        return $rows;
    }

    /**
     * @return array{month_row:int, tool_column:int, month_columns:array<string,int>}|null
     */
    private static function findHeader(Worksheet $sheet): ?array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = $sheet->getHighestDataColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        for ($row = 1; $row < $highestRow; $row++) {
            $toolColumn = null;
            $groupLabels = [];
            for ($column = 1; $column <= $highestColumnIndex; $column++) {
                $value = self::normalize((string) $sheet->getCell([$column, $row])->getValue());
                if ($value === 'TOOLNAME') {
                    $toolColumn = $column;
                }
                if ($value === 'PERIODE1' || $value === 'PERIODE2') {
                    $groupLabels[$value] = true;
                }
            }

            if ($toolColumn === null || ! isset($groupLabels['PERIODE1'], $groupLabels['PERIODE2'])) {
                continue;
            }

            $monthColumns = [];
            for ($column = 1; $column <= $highestColumnIndex; $column++) {
                $month = self::monthField((string) $sheet->getCell([$column, $row + 1])->getValue());
                if ($month !== null) {
                    if (isset($monthColumns[$month])) {
                        $monthColumns = [];
                        break;
                    }
                    $monthColumns[$month] = $column;
                }
            }

            if (count($monthColumns) !== count(SpreadsheetInput::MONTH_FIELDS)) {
                continue;
            }

            $expectedMonths = SpreadsheetInput::MONTH_FIELDS;
            $columns = array_values($monthColumns);
            sort($columns);
            $orderedFields = array_map(
                static fn (int $column): ?string => array_search($column, $monthColumns, true) ?: null,
                $columns,
            );
            if ($orderedFields !== $expectedMonths) {
                continue;
            }

            return [
                'month_row' => $row + 1,
                'tool_column' => $toolColumn,
                'month_columns' => $monthColumns,
            ];
        }

        return null;
    }

    private static function monthField(string $value): ?string
    {
        $normalized = self::normalize($value);
        $fields = array_combine(
            ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'],
            SpreadsheetInput::MONTH_FIELDS,
        );

        return $fields[$normalized] ?? null;
    }

    private static function topText(Worksheet $sheet, int $rows): string
    {
        $lastRow = min($sheet->getHighestDataRow(), $rows);
        $lastColumn = $sheet->getHighestDataColumn();
        $grid = $sheet->rangeToArray("A1:{$lastColumn}{$lastRow}", null, true, false);
        $values = [];

        foreach ($grid as $row) {
            foreach ($row as $value) {
                if ($value !== null && trim((string) $value) !== '') {
                    $values[] = (string) $value;
                }
            }
        }

        return implode(' ', $values);
    }

    private static function normalize(string $value): string
    {
        return mb_strtoupper(preg_replace('/[^[:alnum:]]/u', '', trim($value)) ?? '');
    }
}
