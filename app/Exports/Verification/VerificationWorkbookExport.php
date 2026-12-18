<?php

namespace App\Exports\Verification;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Satu file Excel berisi sheet Bulanan (6 bulan) dan Tahunan (1 tahun). */
class VerificationWorkbookExport implements WithMultipleSheets
{
    public function __construct(
        private readonly string $tahun,
        private readonly string $company = 'HAMATETSU',
    ) {}

    public function sheets(): array
    {
        return [
            new VerificationBulananExport($this->tahun, $this->company),
            new VerificationTahunanExport($this->tahun, $this->company),
        ];
    }
}