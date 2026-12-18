<?php

namespace App\Exports;

use App\Exports\Calibration\ExternalExport;
use App\Exports\Calibration\InternalExport;
use App\Exports\Calibration\MachineExport;
use App\Exports\DataNg\ToolDefectsExport;
use App\Exports\InternalCalibration\InternalCalibrationListUpExport;
use App\Exports\Production\ProductionDataExport;
use App\Exports\Qc2\Qc2VerificationExport;
use App\Exports\Tools\ToolsExport;
use App\Exports\Verification\VerificationExport;
use App\Exports\VerificationPeriod\VerificationPeriodExport;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class QualityControlWorkbookExport implements WithMultipleSheets
{
    public function __construct(private readonly int $tahun)
    {
    }

    public function sheets(): array
    {
        $year = (string) $this->tahun;

        return [
            new ToolsExport($year, 'Small Tool'),
            new ToolsExport($year, 'Machine'),
            new ToolsExport($year, 'Jig'),
            new VerificationExport($year, 'bulanan'),
            new VerificationExport($year, 'harian'),
            new InternalExport($year),
            new ExternalExport($year),
            new MachineExport($year),
            new ToolDefectsExport($this->tahun),
            new VerificationPeriodExport($this->tahun),
            new InternalCalibrationListUpExport($this->tahun),
            new Qc2VerificationExport($this->tahun),
            new ProductionDataExport('ALL', null, $this->tahun),
        ];
    }
}
