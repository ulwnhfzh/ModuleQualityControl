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
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class InventorySheetImporter
{
    private const MODELS = [
        'spp' => Spp::class,
        'kedatangan' => Kedatangan::class,
        'return_please_update' => ReturnPleaseUpdate::class,
        'rekap_alat_ukur' => RekapAlatUkur::class,
        'masuk' => Masuk::class,
        'keluar' => Keluar::class,
    ];

    public function import(string $path, string $sheetKey): array
    {
        $settings = config("DataInventoryAlatUkur.sheets.{$sheetKey}");
        if (!$settings || !isset(self::MODELS[$sheetKey])) {
            abort(404);
        }

        $book = IOFactory::createReaderForFile($path);
        $book->setReadDataOnly(true);
        $spreadsheet = $book->load($path);
        $worksheet = $this->findWorksheet($spreadsheet, $settings['excel_sheet']);
        [$headerRow, $headerMap] = $this->findHeaderRow($worksheet, $settings['columns']);

        $counts = 0;
        $warnings = [];
        $yearCounts = [];
        $modelClass = self::MODELS[$sheetKey];
        $highestRow = $worksheet->getHighestDataRow();
        DB::transaction(function () use ($worksheet, $settings, $sheetKey, $headerMap, $headerRow, $highestRow, $modelClass, &$counts, &$warnings, &$yearCounts): void {
            for ($rowNumber = $headerRow + 1; $rowNumber <= $highestRow; $rowNumber++) {
                $data = [];
                $rules = [];

                foreach ($settings['columns'] as $label => [$key, $type, $required]) {
                    if (in_array($type, ['auto', 'computed', 'from_rekap'], true)) {
                        continue;
                    }

                    $columnIndex = $headerMap[$this->normalizeHeader($label)] ?? null;
                    if ($columnIndex === null) {
                        continue;
                    }

                    $cell = $worksheet->getCell(Coordinate::stringFromColumnIndex($columnIndex) . $rowNumber);
                    $data[$key] = $this->parseCell($cell, $type);
                    $rules[$key] = $this->rulesFor($type, (bool) $required, $sheetKey, $key);
                }

                if (!collect($data)->contains(fn ($value) => $value !== null && $value !== '')) {
                    continue;
                }

                $validator = Validator::make($data, $rules);
                if ($validator->fails()) {
                    $warnings[] = "Baris {$rowNumber}: " . implode(' ', $validator->errors()->all());
                    continue;
                }

                if (in_array($sheetKey, ['masuk', 'keluar'], true)
                    && !RekapAlatUkur::where('kode_alat_ukur', $data['kode_alat_ukur'] ?? null)->exists()) {
                    $warnings[] = "Baris {$rowNumber}: kode alat ukur tidak ditemukan di Rekap Alat Ukur, baris dilewati.";
                    continue;
                }

                $identity = $this->identityFor($sheetKey, $data, $settings['route'], $rowNumber);
                if (!in_array($sheetKey, ['spp', 'rekap_alat_ukur'], true)) {
                    $data['source_key'] = "INVENTORY_IMPORT:{$settings['route']}:{$rowNumber}";
                }
                $modelClass::updateOrCreate($identity, $data);
                $counts++;

                $filterColumn = $settings['filter_column'] ?? null;
                if ($filterColumn === 'year' && !empty($data['year'])) {
                    $year = (int) $data['year'];
                    $yearCounts[$year] = ($yearCounts[$year] ?? 0) + 1;
                } elseif ($filterColumn && !empty($data[$filterColumn])) {
                    try {
                        $year = Carbon::parse($data[$filterColumn])->year;
                        $yearCounts[$year] = ($yearCounts[$year] ?? 0) + 1;
                    } catch (Throwable) {
                        // Ignore rows without a usable year for the post-import filter.
                    }
                }
            }
        });

        arsort($yearCounts);

        return [
            'count' => $counts,
            'warnings' => $warnings,
            'default_year' => array_key_first($yearCounts),
            'sheet_name' => $worksheet->getTitle(),
        ];
    }

    private function findWorksheet($spreadsheet, string $expectedName): Worksheet
    {
        $expected = $this->normalizeHeader($expectedName);

        foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
            if ($this->normalizeHeader($worksheet->getTitle()) === $expected) {
                return $worksheet;
            }
        }

        throw ValidationException::withMessages([
            'file' => "Sheet '{$expectedName}' untuk fitur ini tidak ditemukan. Sheet fitur lain dan sheet grafik akan dilewati.",
        ]);
    }

    /** @return array{int, array<string, int>} */
    private function findHeaderRow(Worksheet $worksheet, array $columns): array
    {
        $requiredHeaders = [];
        foreach ($columns as $label => [$key, $type, $required]) {
            if ($required && !in_array($type, ['auto', 'computed', 'from_rekap'], true)) {
                $requiredHeaders[] = $this->normalizeHeader($label);
            }
        }

        $lastCandidateRow = min(30, max(1, $worksheet->getHighestDataRow()));
        for ($row = 1; $row <= $lastCandidateRow; $row++) {
            $headerMap = $this->headerMap($worksheet, $row);
            if ($requiredHeaders !== [] && count(array_intersect($requiredHeaders, array_keys($headerMap))) === count($requiredHeaders)) {
                return [$row, $headerMap];
            }
        }

        throw ValidationException::withMessages([
            'file' => "Header wajib untuk sheet '{$worksheet->getTitle()}' tidak ditemukan pada 30 baris pertama. Periksa nama kolom pada sheet fitur tersebut.",
        ]);
    }

    private function headerMap(Worksheet $worksheet, int $rowNumber): array
    {
        $map = [];
        $lastColumn = Coordinate::columnIndexFromString($worksheet->getHighestDataColumn());

        for ($column = 1; $column <= $lastColumn; $column++) {
            $value = $worksheet->getCell(Coordinate::stringFromColumnIndex($column) . $rowNumber)->getFormattedValue();
            $header = $this->normalizeHeader((string) $value);
            if ($header !== '') {
                $map[$header] = $column;
            }
        }

        return $map;
    }

    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper(trim($header))) ?? '';
    }

    private function parseCell($cell, string $type): mixed
    {
        $value = $cell->getValue();
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if ($type === 'date') {
            // ReadDataOnly omits Excel cell styles, so isDateTime() can be false
            // even when the cell stores a valid Excel date serial (for example 44930).
            if (is_numeric($value) && (float) $value >= 1 && (float) $value <= 100000) {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }

            $dateText = trim((string) $value);
            foreach (['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y'] as $format) {
                try {
                    $date = Carbon::createFromFormat('!' . $format, $dateText);
                    if ($date && $date->format($format) === $dateText) {
                        return $date->format('Y-m-d');
                    }
                } catch (Throwable) {
                    // Continue with the remaining supported date formats.
                }
            }

            try {
                return Carbon::parse($dateText)->format('Y-m-d');
            } catch (Throwable) {
                return $dateText;
            }
        }

        if ($type === 'number') {
            return is_numeric($value) ? (int) round((float) $value) : $value;
        }

        return trim((string) $value);
    }

    private function rulesFor(string $type, bool $required, string $sheetKey, string $key): array
    {
        $rules = [$required ? 'required' : 'nullable'];
        if ($type === 'number') {
            array_push($rules, 'integer', in_array($sheetKey, ['masuk', 'keluar'], true)
                && in_array($key, ['jumlah_masuk', 'jumlah_keluar'], true) ? 'min:1' : 'min:0');
        } elseif ($type === 'date') {
            $rules[] = 'date';
        } elseif (str_starts_with($type, 'select:')) {
            $rules[] = 'in:' . substr($type, 7);
        } elseif ($type === 'text') {
            array_push($rules, 'string', 'max:65535');
        } else {
            array_push($rules, 'string', 'max:255');
        }

        return $rules;
    }

    private function identityFor(string $sheetKey, array $data, string $route, int $rowNumber): array
    {
        return match ($sheetKey) {
            'spp' => ['spp_number' => $data['spp_number']],
            'rekap_alat_ukur' => ['kode_alat_ukur' => $data['kode_alat_ukur']],
            default => ['source_key' => "INVENTORY_IMPORT:{$route}:{$rowNumber}"],
        };
    }
}
