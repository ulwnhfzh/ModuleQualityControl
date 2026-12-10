<?php

namespace App\Exports;

use App\Models\Qc2Verification;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Carbon;

class Qc2VerificationExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    protected $tahun;
    protected $company;

    public function __construct($tahun, $company = 'HAMATETSU')
    {
        $this->tahun = $tahun;
        $this->company = $company;
    }

    public function title(): string { return 'Verification QC2'; }

    public function collection()
    {
        $data = Qc2Verification::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->orderBy('tool_name')
            ->orderBy('id')
            ->get();
        
        return $data->map(function($item, $key) {
            return [
                'NO' => $key + 1,
                'TOOL NAME' => $item->tool_name,
                'TYPE' => $item->tool_type,
                'SPECIFICATION' => $item->specification,
                'NUMBER SERI' => $item->serial_number,
                'NUMBER REGISTRATION' => $item->registration_number,
                'SHOP' => $item->shop,
                'VERIFICATION DATE' => $this->formatDate(
                    $item->period1_verification_date ?: $item->verification_date
                ),
                'NEXT VERIFICATION DATE' => $this->formatDate(
                    $item->period1_next_verification_date ?: $item->next_verification_date
                ),
                'JGM' => $item->period1_jgm ?: $item->jgm,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'NO', 'TOOL NAME', 'TYPE', 'SPECIFICATION', 'NUMBER SERI', 
            'NUMBER REGISTRATION', 'SHOP', 'VERIFICATION DATE', 'NEXT VERIFICATION DATE', 'JGM'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastColumn = 'J';
        $lastRow = max(1, $sheet->getHighestRow());

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");
        $sheet->getRowDimension(1)->setRowHeight(22);
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getAlignment()->setVertical('center');
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
            ->getColor()->setRGB('D1D5DB');

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E40AF']],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            ],
        ];
    }

    private function formatDate($date): ?string
    {
        if (!$date) {
            return null;
        }

        return $date instanceof \DateTimeInterface
            ? $date->format('d/m/Y')
            : Carbon::parse($date)->format('d/m/Y');
    }
}
