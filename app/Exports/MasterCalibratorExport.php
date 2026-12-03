<?php

namespace App\Exports;

use App\Models\MasterCalibrator;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class MasterCalibratorExport implements FromCollection, WithEvents, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private int $year) {}

    public function title(): string
    {
        return 'Master Kalibrator';
    }

    public function collection()
    {
        return MasterCalibrator::where('tahun', $this->year)->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END')->orderBy('sort_order')->orderBy('id')->get();
    }

    public function headings(): array
    {
        return ['NO', 'TOOL NAME', 'RETENTION CALIBRATION', 'START CALIBRATION', 'NEXT CALIBRATION', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
    }

    public function map($item): array
    {
        static $number = 0;

        return [
            ++$number,
            $item->tool_name,
            $item->retention_calibration,
            $item->start_calibration,
            $item->next_calibration,
            $item->jan, $item->feb, $item->mar, $item->apr, $item->may, $item->jun,
            $item->jul, $item->aug, $item->sep, $item->oct, $item->nov, $item->dec,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $schedules = MasterCalibrator::where('tahun', $this->year)->get();
                $totalRow = $event->sheet->getHighestRow() + 1;
                $event->sheet->setCellValue("A{$totalRow}", 'TOTAL');

                foreach (range('F', 'Q') as $column) {
                    $month = strtolower($event->sheet->getCell("{$column}1")->getValue());
                    $event->sheet->setCellValue("{$column}{$totalRow}", $schedules->sum(fn ($item) => (int) $item->{$month}));
                }

            },
        ];
    }
}
