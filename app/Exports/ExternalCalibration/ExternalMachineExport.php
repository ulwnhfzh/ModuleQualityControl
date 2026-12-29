<?php

namespace App\Exports\ExternalCalibration;

use App\Models\ExternalMachineListUp;
use App\Services\AchievementCalculator;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCharts;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExternalMachineExport implements WithMultipleSheets
{
    public function __construct(
        private readonly int $year,
        private readonly ?string $shop = null,
        private readonly ?string $toolName = null,
    ) {
    }

    public function sheets(): array
    {
        $items = ExternalMachineListUp::query()
            ->where('tahun', $this->year)
            ->when($this->shop, fn ($query) => $query->where('shop', $this->shop))
            ->when($this->toolName, fn ($query) => $query->where('tool_name', $this->toolName))
            ->orderBy('id')
            ->get();

        return [
            ExternalListUpSheet::machine($this->year, $items),
            new ExternalMachineAchievementDataSheet($this->year),
            new ExternalMachineAchievementChartSheet($this->year),
        ];
    }
}

/** Data sumber grafik aplikasi, disimpan di tab terpisah agar dapat diperiksa. */
class ExternalMachineAchievementDataSheet implements FromArray, WithTitle, WithEvents
{
    private const MONTHS = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];

    public function __construct(private readonly int $year)
    {
    }

    public function title(): string
    {
        return 'TARGET PENCAPAIAN';
    }

    public function array(): array
    {
        $calculator = new AchievementCalculator('HAMATETSU', 'kalibrasi_eksternal');
        $monthly = $calculator->monthlyBreakdown($this->year);
        $tools = array_values(array_unique(array_merge($calculator->toolNames($this->year), ['SEMUA'])));
        $rows = [
            ['TARGET PENCAPAIAN KALIBRASI EKSTERNAL ' . $this->year],
            ['Data target dan aktual bulanan mengikuti grafik pencapaian aplikasi.'],
            [],
            array_merge(['TOOL NAME', 'SERIES'], self::MONTHS),
        ];

        foreach ($tools as $tool) {
            foreach (['plan' => 'PLAN', 'actual' => 'ACTUAL', 'before' => 'BEFORE', 'percentage' => 'PERCENTAGE'] as $key => $label) {
                $values = [];
                for ($month = 1; $month <= 12; $month++) {
                    $figures = $monthly[$tool][$month] ?? ['plan' => 0, 'actual' => 0, 'before' => 0];
                    $values[] = $key === 'percentage'
                        ? ((int) $figures['plan'] > 0 ? (float) $figures['actual'] / (int) $figures['plan'] : null)
                        : (int) ($figures[$key] ?? 0);
                }
                $rows[] = array_merge([$tool, $label], $values);
            }
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $lastRow = max(4, $sheet->getHighestRow());
            $sheet->mergeCells('A1:N1');
            $sheet->mergeCells('A2:N2');
            $sheet->getColumnDimension('A')->setWidth(32);
            $sheet->getColumnDimension('B')->setWidth(16);
            foreach (range('C', 'N') as $column) {
                $sheet->getColumnDimension($column)->setWidth(13);
            }
            $sheet->getStyle('A1:N1')->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0070C0']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('A2:N2')->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '475569']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('A4:N4')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
            ]);
            if ($lastRow >= 5) {
                $sheet->getStyle("A5:N{$lastRow}")->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['bottom' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => 'CBD5E1']]],
                ]);
                for ($row = 5; $row <= $lastRow; $row += 4) {
                    $sheet->getStyle("A{$row}:N{$row}")->getFont()->setBold(true);
                }
                $sheet->getStyle("C5:N{$lastRow}")->getNumberFormat()->setFormatCode('0.0%');
                for ($row = 5; $row <= $lastRow; $row++) {
                    if ($sheet->getCell("B{$row}")->getValue() !== 'PERCENTAGE') {
                        $sheet->getStyle("C{$row}:N{$row}")->getNumberFormat()->setFormatCode('0');
                    }
                }
            }
            $sheet->freezePane('C5');
            $sheet->setAutoFilter("A4:N{$lastRow}");
            $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
            $sheet->getPageSetup()->setFitToPage(true);
        }];
    }
}

/** Satu grafik per tool pada satu tab seperti tab GRAFIK di workbook acuan. */
class ExternalMachineAchievementChartSheet implements FromArray, WithTitle, WithCharts, WithEvents
{
    private const MONTH_COUNT = 12;
    private const ROWS_PER_TOOL = 4;

    public function __construct(private readonly int $year)
    {
    }

    public function title(): string
    {
        return 'GRAFIK';
    }

    public function array(): array
    {
        return [['GRAFIK TARGET PENCAPAIAN KALIBRASI EKSTERNAL ' . $this->year]];
    }

    public function charts(): array
    {
        $calculator = new AchievementCalculator('HAMATETSU', 'kalibrasi_eksternal');
        $tools = array_values(array_unique(array_merge($calculator->toolNames($this->year), ['SEMUA'])));
        $charts = [];
        $sheetRef = "'TARGET PENCAPAIAN'";
        $seriesColors = ['00B050', '0070C0', 'F4B183'];

        foreach ($tools as $index => $tool) {
            $firstDataRow = 5 + ($index * self::ROWS_PER_TOOL);
            $lastDataRow = $firstDataRow + 2;
            $seriesValues = [];
            $seriesLabels = [];
            $categories = [];
            foreach (range($firstDataRow, $lastDataRow) as $row) {
                $value = new DataSeriesValues('Number', $sheetRef . '!$C$' . $row . ':$N$' . $row, null, self::MONTH_COUNT);
                $value->setFillColor($seriesColors[$row - $firstDataRow]);
                $seriesValues[] = $value;
                $seriesLabels[] = new DataSeriesValues('String', $sheetRef . '!$B$' . $row, null, 1);
                $categories[] = new DataSeriesValues('String', $sheetRef . '!$C$4:$N$4', null, self::MONTH_COUNT);
            }
            $series = new DataSeries(
                DataSeries::TYPE_BARCHART,
                DataSeries::GROUPING_CLUSTERED,
                [0, 1, 2],
                $seriesLabels,
                $categories,
                $seriesValues,
                DataSeries::DIRECTION_COL,
            );
            $chart = new Chart(
                'machine_achievement_' . $index,
                new Title((string) $tool),
                new Legend(Legend::POSITION_BOTTOM),
                new PlotArea(null, [$series]),
                true,
            );
            $chart->setTopLeftPosition(Coordinate::stringFromColumnIndex(1 + (($index % 4) * 6)) . (3 + (intdiv($index, 4) * 34)));
            $chart->setBottomRightPosition(Coordinate::stringFromColumnIndex(6 + (($index % 4) * 6)) . (32 + (intdiv($index, 4) * 34)));
            $charts[] = $chart;
        }

        return $charts;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $sheet->mergeCells('A1:X1');
            $sheet->getStyle('A1:X1')->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0070C0']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension(1)->setRowHeight(28);
            $sheet->setShowGridlines(false);
            $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
            $sheet->getPageSetup()->setFitToPage(true);
        }];
    }
}
