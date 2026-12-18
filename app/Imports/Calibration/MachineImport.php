<?php

namespace App\Imports\Calibration;

use App\Imports\Shared\SpreadsheetInput;
use App\Models\ExternalMachine;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MachineImport implements ToModel, WithHeadingRow
{
    protected string $tahun;
    protected string $company;
    protected int $rowHeader;

    public function __construct(string $tahun, string $company = 'HAMATETSU', int $rowHeader = 1)
    {
        $this->tahun = $tahun;
        $this->company = $company;
        $this->rowHeader = $rowHeader;
    }

    public function headingRow(): int { return $this->rowHeader; }

    public function model(array $row)
    {
        if (empty($row['tool_name'])) {
            return null;
        }

        $data = [
            'tool_name'      => strtoupper($row['tool_name']),
            'machine_model'  => $row['machine_model'] ?? null,
            'code_number'    => $row['code_number'] ?? null,
            'serial_number'  => $row['serial_number'] ?? $row['number_seri'] ?? null,
            'maker'          => $row['maker'] ?? null,
            'no_machine'     => $row['no_machine'] ?? null,
            'retension'      => $row['retention'] ?? $row['retension'] ?? null,
            'start_date'     => SpreadsheetInput::date($row['start_date'] ?? $row['start_calibration'] ?? null, "{$row['tool_name']} / start_date"),
            'next_date'      => SpreadsheetInput::date($row['next_date'] ?? $row['next_calibration'] ?? null, "{$row['tool_name']} / next_date"),
            'tahun'          => $this->tahun,
            'company'        => $this->company,
        ];
        foreach (SpreadsheetInput::MONTH_FIELDS as $month) {
            $value = $row[$month] ?? ($month=== 'dec' ? ($row['des'] ?? null) : null);
            $data[$month] = SpreadsheetInput::integer($value, "{$row['tool_name']} / {$month}");
        }

        $data['total'] = array_sum([
            $data['jan'], $data['feb'], $data['mar'], $data['apr'],
            $data['may'], $data['jun'], $data['jul'], $data['aug'],
            $data['sep'], $data['oct'], $data['nov'], $data['dec']
        ]);

        return new ExternalMachine($data);
    }
}
