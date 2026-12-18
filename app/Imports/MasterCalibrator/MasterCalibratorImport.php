<?php

namespace App\Imports\MasterCalibrator;

use App\Models\MasterCalibrator;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use RuntimeException;

class MasterCalibratorImport implements ToModel, WithCalculatedFormulas, WithHeadingRow
{
    private const MONTHS = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    private int $rowOrder = 0;

    public function __construct(private int $year, private int $rowHeader = 1) {}

    public function headingRow(): int
    {
        return $this->rowHeader;
    }

    public function model(array $row)
    {
        $name = trim((string) ($row['tool_name'] ?? ''));
        if ($name === '' || mb_strtoupper($name) === 'TOTAL') {
            return null;
        }

        $data = [
            'tahun' => $this->year,
            'tool_name' => mb_strtoupper($name),
        ];

        $isCalibrationSchedule = $this->hasAny($row, [
            'retention_calibration', 'retention', 'retensi', 'start_calibration',
            'start', 'next_calibration', 'next_date',
        ]);
        $integerFields = [
            'retention_calibration' => ['retention_calibration', 'retention', 'retention_period', 'retensi'],
        ];
        $textFields = [
            'start_calibration' => ['start_calibration', 'calibration_start', 'start'],
            'next_calibration' => ['next_calibration', 'calibration_next', 'next_date', 'next'],
            'type' => ['type', 'tool_type', 'tipe'],
            'size' => ['size', 'specification', 'ukuran'],
            'number_seri' => ['number_seri', 'serial_number', 'nomor_seri'],
            'number_reg' => ['number_reg', 'number_registration', 'registration_number', 'nomor_registrasi'],
            'part_name' => ['part_name', 'part'],
            'part_number' => ['part_number', 'part_no'],
            'note' => ['note', 'remarks', 'keterangan'],
        ];

        foreach ($integerFields as $field => $aliases) {
            if ($this->hasAny($row, $aliases)) {
                $data[$field] = $this->integer($this->firstValue($row, $aliases), 'RETENTION CALIBRATION', $name);
            }
        }

        foreach ($textFields as $field => $aliases) {
            if ($this->hasAny($row, $aliases)) {
                $data[$field] = $this->text($this->firstValue($row, $aliases));
            }
        }

        foreach (self::MONTHS as $month) {
            if (array_key_exists($month, $row)) {
                $data[$month] = $isCalibrationSchedule
                    ? ($this->integer($row[$month], strtoupper($month), $name) ?? 0)
                    : $this->text($row[$month]);
            }
        }

        $data['sort_order'] = $this->integer($row['no'] ?? null, 'NO', $name) ?? ++$this->rowOrder;

        $identity = ['tahun' => $this->year, 'tool_name' => $data['tool_name']];
        if (! $isCalibrationSchedule && $this->hasAny($row, [...$textFields['size'], ...$textFields['number_reg']])) {
            $identity['size'] = $data['size'] ?? null;
            $identity['number_reg'] = $data['number_reg'] ?? null;
        }

        MasterCalibrator::updateOrCreate($identity, $data);

        return null;
    }

    private function hasAny(array $row, array $keys): bool
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                return true;
            }
        }

        return false;
    }

    private function firstValue(array $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;
            if ($value !== null && trim((string) $value) !== '' && trim((string) $value) !== '-') {
                return $value;
            }
        }

        return null;
    }

    private function integer(mixed $value, string $field, string $toolName): ?int
    {
        $value = trim((string) ($value ?? ''));

        if ($value === '' || $value === '-') {
            return null;
        }

        if (! is_numeric($value) || (float) $value !== (float) (int) $value) {
            throw new RuntimeException("Nilai {$field} untuk {$toolName} harus berupa bilangan bulat.");
        }

        return (int) $value;
    }

    private function text(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' || $value === '-' ? null : $value;
    }
}
