<?php

namespace App\Imports\Qc2;

use App\Imports\Shared\SpreadsheetInput;
use App\Models\Qc2Verification;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class Qc2StockWorkbookImport
{
    public function __construct(
        private readonly int $year,
        private readonly string $company = 'HAMATETSU',
    ) {}

    public static function supports(string $path, int $year): bool
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        try {
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                if (self::isStockSheet($sheet, $year)) {
                    return true;
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return false;
    }

    public function import(string $path): int
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $rows = [];

        try {
            foreach ($spreadsheet->getAllSheets() as $sheet) {
                if (! self::isStockSheet($sheet, $this->year)) {
                    continue;
                }

                for ($rowNumber = 6; $rowNumber <= $sheet->getHighestDataRow(); $rowNumber++) {
                    $number = $this->cellValue($sheet, "A{$rowNumber}");
                    $toolName = $this->text($this->cellValue($sheet, "B{$rowNumber}"));

                    if (! is_numeric($number) || $toolName === null) {
                        continue;
                    }

                    $shop = $this->text($this->cellValue($sheet, "G{$rowNumber}"));
                    if (mb_strtoupper($shop ?? '') !== 'QA 2') {
                        continue;
                    }

                    $rows[] = [
                        'tahun' => $this->year,
                        'company' => $this->company,
                        'tool_id' => null,
                        'tool_name' => mb_strtoupper($toolName),
                        'tool_type' => mb_strtoupper($this->text($this->cellValue($sheet, "C{$rowNumber}")) ?? ''),
                        'specification' => $this->text($this->cellValue($sheet, "D{$rowNumber}")),
                        'serial_number' => $this->text($this->cellValue($sheet, "E{$rowNumber}")),
                        'registration_number' => $this->text($this->cellValue($sheet, "F{$rowNumber}")),
                        'shop' => $shop,
                        'period1_verification_date' => $this->date($this->cellValue($sheet, "H{$rowNumber}")),
                        'period1_next_verification_date' => $this->date($this->cellValue($sheet, "I{$rowNumber}")),
                        'period1_jgm' => $this->status($this->cellValue($sheet, "J{$rowNumber}")),
                        'period2_verification_date' => null,
                        'period2_next_verification_date' => null,
                        'period2_jgm' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        if ($rows === []) {
            throw new \RuntimeException('Sheet tahunan QA 2 terdeteksi, tetapi tidak ada baris alat yang bisa diimpor.');
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 300) as $chunk) {
                Qc2Verification::query()->insert($chunk);
            }
        });

        return count($rows);
    }

    private static function isStockSheet(Worksheet $sheet, int $year): bool
    {
        $read = static fn (string $coordinate): string => self::normalize($sheet->getCell($coordinate)->getValue());

        return $read('B3') === 'toolname'
            && $read('C3') === 'type'
            && $read('D3') === 'specification'
            && $read('E3') === 'numberseri'
            && $read('F3') === 'numberregistration'
            && $read('G3') === 'shop'
            && $read('H3') === self::normalize("YEAR {$year}")
            && $read('H5') === 'verificationdate'
            && $read('I5') === 'nextverificationdate'
            // PIN GAUGE's JGM header is blank, but column J contains its OK/NG values.
            && in_array($read('J5'), ['', 'jgm'], true);
    }

    private static function normalize(mixed $value): string
    {
        return preg_replace('/[^[:alnum:]]/u', '', mb_strtolower(trim((string) ($value ?? '')))) ?? '';
    }

    private function cellValue(Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);
        return $cell->getDataType() === 'f' ? $cell->getOldCalculatedValue() : $cell->getValue();
    }

    private function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);
        return $text === '' || in_array(mb_strtoupper($text), ['-', 'N/A', 'NA'], true) ? null : $text;
    }

    private function status(mixed $value): ?string
    {
        $status = mb_strtoupper(trim((string) ($value ?? '')));
        return in_array($status, ['OK', 'NG'], true) ? $status : null;
    }

    private function date(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        try {
            if ($value instanceof DateTimeInterface) {
                $date = \DateTimeImmutable::createFromInterface($value);
            } elseif (is_numeric($value)) {
                $date = ExcelDate::excelToDateTimeObject((float) $value);
            } else {
                $iso = SpreadsheetInput::date($value, 'Tanggal QC2');
                return $iso !== null && (int) substr($iso, 0, 4) >= 2000 ? $iso : null;
            }

            return (int) $date->format('Y') >= 2000 ? $date->format('Y-m-d') : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
