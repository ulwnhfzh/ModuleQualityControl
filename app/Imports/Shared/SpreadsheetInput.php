<?php

namespace App\Imports\Shared;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use RuntimeException;
use DateTimeImmutable;

class SpreadsheetInput
{
    public const MONTH_FIELDS = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    private const MONTH_NAMES = [
        'januari' => 1, 'jan' => 1, 'februari' => 2, 'feb' => 2, 'maret' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4, 'mei' => 5, 'may' => 5, 'juni' => 6, 'jun' => 6,
        'juli' => 7, 'jul' => 7, 'agustus' => 8, 'agu' => 8, 'ags' => 8, 'aug' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9, 'oktober' => 10, 'okt' => 10, 'oct' => 10,
        'november' => 11, 'nov' => 11, 'desember' => 12, 'des' => 12, 'dec' => 12,
    ];

    public static function integer(mixed $value, string $context): int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return 0;
        }

        if (!is_numeric($value)) {
            throw new RuntimeException("{$context} harus berupa angka bulat nol atau lebih.");
        }

        $number = (float) $value;
        if (!is_finite($number) || $number < 0 || $number > 2147483647 || floor($number) !== $number) {
            throw new RuntimeException("{$context} harus berupa angka bulat nol atau lebih.");
        }

        return (int) $number;
    }

    public static function date(mixed $value, string $context): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        try {
            if (is_numeric($value)) {
                $date = ExcelDate::excelToDateTimeObject((float) $value);
            } else {
                $date = self::parseDateString(trim((string) $value));
            }
        } catch (\Throwable) {
            throw new RuntimeException("{$context} harus berisi tanggal yang valid.");
        }

        return $date->format('Y-m-d');
    }

    private static function parseDateString(string $value): DateTimeImmutable
    {
        // Buang nama hari: "Senin, 12 Oktober 2026" -> "12 Oktober 2026"
        $value = trim(preg_replace('/^[A-Za-z]+,\s*/u', '', $value) ?? $value);

        $formats = [
            '!Y-m-d',
            '!d/m/Y',
            '!d-m-Y',
            '!d.m.Y',
            '!m/d/Y',
            '!Y/m/d',
            '!Y-m-d H:i:s',
            '!d/m/Y H:i:s',
            '!d/m/y',
            '!d-m-y',
        ];

        foreach ($formats as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date;
            }
        }

        // Teks bulan: 12 Okt 2026, 12-Oct-26, 12 Oktober 2026
        if (preg_match('/^(\d{1,2})[\s\-\/\.]+([A-Za-z]+)\.?[\s\-\/\.,]+(\d{2,4})$/u', $value, $m)) {
            $month = self::MONTH_NAMES[strtolower($m[2])] ?? null;
            $day = (int) $m[1];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }
            if ($month !== null && checkdate($month, $day, $year)) {
                return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
            }
        }

        throw new RuntimeException('Invalid date value.');
    }
}