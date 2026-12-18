<?php

namespace App\Exports\Verification;

use App\Models\Verification;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class NissoVerificationAnnualExport implements FromArray, WithEvents, WithTitle, ShouldAutoSize
{
    private Collection $data;

    public function __construct(
        private readonly string $year,
        private readonly string $company = 'NISSO GIKEN',
    ) {
        $this->data = collect();
    }

    public function title(): string
    {
        return $this->year;
    }

    public function array(): array
    {
        $this->data = Verification::query()
            ->where('tahun', $this->year)
            ->where('company', $this->company)
            ->where('tipe', 'bulanan')
            ->orderBy('tool_name')
            ->get();

        $rows = array_fill(0, 8, array_fill(0, 16, null));
        $rows[0][12] = 'Halaman';
        $rows[0][14] = '1 dari 1';
        $rows[1][12] = 'Nomor Dokumen';
        $rows[1][14] = 'F-QC-05';
        $rows[2][12] = 'Tanggal Terbit';
        $rows[2][14] = '10 Juli 2023';
        $rows[3][12] = 'Revisi';
        $rows[3][14] = '05';
        $rows[4][0] = 'PERIODE : YEAR ' . $this->year;
        $rows[4][9] = 'TO : PT NISSHO GIKEN';
        $rows[6][0] = 'NO';
        $rows[6][1] = 'TOOL NAME';
        $rows[6][2] = 'PERIODE 1';
        $rows[6][9] = 'PERIODE 2';
        $rows[7] = [
            null, null, 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'QTY',
            'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC', 'QTY',
        ];

        $period1Fields = ['jan', 'feb', 'mar', 'apr', 'may', 'jun'];
        $period2Fields = ['jul', 'aug', 'sep', 'oct', 'nov', 'dec'];
        $period1Totals = array_fill_keys($period1Fields, 0);
        $period2Totals = array_fill_keys($period2Fields, 0);
        $rowNumber = 0;

        foreach ($this->data as $item) {
            $row = [++$rowNumber, strtoupper((string) $item->tool_name)];
            foreach ($period1Fields as $field) {
                $value = (int) ($item->{$field} ?? 0);
                $row[] = $value;
                $period1Totals[$field] += $value;
            }
            $row[] = array_sum(array_slice($row, 2, 6));
            foreach ($period2Fields as $field) {
                $value = (int) ($item->{$field} ?? 0);
                $row[] = $value;
                $period2Totals[$field] += $value;
            }
            $row[] = array_sum(array_slice($row, 9, 6));
            $rows[] = $row;
        }

        $rows[] = [
            'TOTAL', null,
            $period1Totals['jan'], $period1Totals['feb'], $period1Totals['mar'],
            $period1Totals['apr'], $period1Totals['may'], $period1Totals['jun'],
            array_sum($period1Totals),
            $period2Totals['jul'], $period2Totals['aug'], $period2Totals['sep'],
            $period2Totals['oct'], $period2Totals['nov'], $period2Totals['dec'],
            array_sum($period2Totals),
        ];

        return $rows;
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $lastRow = $sheet->getHighestRow();

            $sheet->mergeCells('A1:B4');
            $sheet->mergeCells('C1:L4');
            foreach (range(1, 4) as $row) {
                $sheet->mergeCells("M{$row}:N{$row}");
                $sheet->mergeCells("O{$row}:P{$row}");
            }
            $sheet->mergeCells('A5:I5');
            $sheet->mergeCells('J5:P5');
            $sheet->mergeCells('A7:A8');
            $sheet->mergeCells('B7:B8');
            $sheet->mergeCells('C7:I7');
            $sheet->mergeCells('J7:P7');

            $sheet->getStyle('A1:B4')->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);
            $sheet->getStyle('C1:L4')->applyFromArray([
                'font' => ['bold' => true, 'size' => 16],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);
            $sheet->setCellValue('C1', 'JADWAL VERIFIKASI INTERNAL');
            $sheet->getStyle('M1:P4')->applyFromArray([
                'font' => ['size' => 9],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '777777']]],
            ]);
            foreach (['M1' => 'Halaman', 'M2' => 'Nomor Dokumen', 'M3' => 'Tanggal Terbit', 'M4' => 'Revisi'] as $cell => $label) {
                $sheet->setCellValue($cell, $label);
                $sheet->getStyle($cell)->getFont()->setBold(true);
            }

            $logoPath = public_path('images/hamatetsu_indonesia_logo.jpg');
            if (is_file($logoPath)) {
                $logo = new Drawing();
                $logo->setName('Hamatetsu Indonesia');
                $logo->setDescription('Logo PT. Hamatetsu Indonesia');
                $logo->setPath($logoPath);
                $logo->setCoordinates('A1');
                $logo->setOffsetX(12);
                $logo->setOffsetY(8);
                $logo->setWidth(130);
                $logo->setHeight(55);
                $logo->setWorksheet($sheet);
            }

            $sheet->getStyle('A5:P5')->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle('J5:P5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('A7:P8')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '00A6D6']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);
            if ($lastRow >= 9) {
                $sheet->mergeCells("A{$lastRow}:B{$lastRow}");
                $sheet->getStyle("A9:P{$lastRow}")->applyFromArray([
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
                ]);
                $sheet->getStyle("A9:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("C9:P{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$lastRow}:P{$lastRow}")->getFont()->setBold(true);
                $sheet->getStyle("A{$lastRow}:P{$lastRow}")->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN);
            }

            $issuedRow = $lastRow + 2;
            $signatureRow = $lastRow + 3;
            $signatureEndRow = $signatureRow + 4;
            $sheet->mergeCells("M{$issuedRow}:P{$issuedRow}");
            $sheet->setCellValue("M{$issuedRow}", 'Issued date: ' . now()->format('d.m.Y'));
            $sheet->getStyle("M{$issuedRow}:P{$issuedRow}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);

            foreach ([['H', 'J', 'APPROVED'], ['K', 'M', 'CHECKED'], ['N', 'P', 'ISSUED']] as [$start, $end, $label]) {
                $sheet->mergeCells("{$start}{$signatureRow}:{$end}{$signatureRow}");
                $sheet->mergeCells("{$start}" . ($signatureRow + 1) . ":{$end}{$signatureEndRow}");
                $sheet->setCellValue("{$start}{$signatureRow}", $label);
                $sheet->getStyle("{$start}{$signatureRow}:{$end}{$signatureEndRow}")->applyFromArray([
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
                ]);
                $sheet->getStyle("{$start}{$signatureRow}")->getFont()->setBold(true);
            }
            $sheet->getRowDimension($signatureRow)->setRowHeight(20);
            for ($row = $signatureRow + 1; $row <= $signatureEndRow; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(18);
            }

            $sheet->getColumnDimension('A')->setWidth(5);
            $sheet->getColumnDimension('B')->setWidth(27);
            foreach (range('C', 'P') as $column) {
                $sheet->getColumnDimension($column)->setWidth(7.5);
            }
            for ($row = 1; $row <= 4; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(20);
            }
            $sheet->getRowDimension(5)->setRowHeight(22);
            $sheet->getRowDimension(6)->setRowHeight(8);
            $sheet->getRowDimension(7)->setRowHeight(21);
            $sheet->getRowDimension(8)->setRowHeight(21);
            for ($row = 9; $row <= $lastRow; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(20);
            }

            $sheet->getStyle("A1:P{$lastRow}")->getFont()->setName('Arial');
            $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)
                ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                ->setFitToWidth(1)->setFitToHeight(1)->setFitToPage(true)
                ->setPrintArea("A1:P{$signatureEndRow}");
            $sheet->getPageMargins()->setTop(0.25)->setBottom(0.25)->setLeft(0.25)->setRight(0.25);
            $sheet->getSheetView()
                ->setView(\PhpOffice\PhpSpreadsheet\Worksheet\SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW)
                ->setZoomScale(85);
        }];
    }
}
