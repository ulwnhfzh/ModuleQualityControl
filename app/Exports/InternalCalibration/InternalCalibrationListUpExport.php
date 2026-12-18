<?php

namespace App\Exports\InternalCalibration;

use App\Models\InternalCalibrationListUp;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InternalCalibrationListUpExport implements
    FromCollection,
    WithHeadings,
    WithCustomStartCell,
    WithColumnWidths,
    WithEvents,
    WithTitle
{
    private const HEADER_ROW = 7;
    private const FIRST_DATA_ROW = 8;
    private const MONTHS = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];

    private int $toolCount = 0;

    public function __construct(private readonly int $tahun, private readonly string $company = 'HAMATETSU') {}

    public function title(): string
    {
        return (string) $this->tahun;
    }

    // Header tabel mulai di A7; baris 1-6 adalah blok judul (diisi di AfterSheet)
    public function startCell(): string
    {
        return 'A' . self::HEADER_ROW;
    }

    public function columnWidths(): array
    {
        $widths = ['A' => 4.1, 'B' => 26.7, 'C' => 7.6, 'P' => 9.0];
        foreach (range('D', 'O') as $col) {
            $widths[$col] = 7.4;
        }

        return $widths;
    }

    public function headings(): array
    {
        return array_merge(['NO', 'TOOL NAME', 'QTY'], self::MONTHS, ['TOTAL']);
    }

    public function collection(): Collection
    {
        $items = InternalCalibrationListUp::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->orderBy('tool_name')
            ->orderBy('id')
            ->get();

        $groups = $items->groupBy(fn ($item) => trim((string) $item->tool_name) ?: '-')->values();
        $this->toolCount = $groups->count();

        $rows = collect();
        foreach ($groups as $index => $group) {
            $row = self::FIRST_DATA_ROW + $index;
            $months = array_fill(1, 12, 0);

            foreach ($group as $item) {
                foreach (['calibration_date', 'period2_calibration_date'] as $field) {
                    $date = $this->toCarbon($item->{$field});
                    if ($date && (int) $date->format('Y') === $this->tahun) {
                        $months[(int) $date->format('n')]++;
                    }
                }
            }

            $line = [$index + 1, $group->first()->tool_name, $group->count()];
            foreach (range(1, 12) as $m) {
                $line[] = $months[$m];
            }
            $line[] = "=SUM(D{$row}:O{$row})";
            $rows->push($line);
        }

        // Baris TOTAL dengan rumus SUM dari baris data pertama sampai terakhir
        $lastData = self::FIRST_DATA_ROW + $this->toolCount - 1;
        $total = ['', 'TOTAL'];
        foreach (range('C', 'P') as $col) {
            $total[] = "=SUM({$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData})";
        }
        $rows->push($total);

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $totalRow = self::FIRST_DATA_ROW + $this->toolCount;
                $sigRow = $totalRow + 2;
                $sigEnd = $sigRow + 4;

                $this->applyBase($sheet, $sigEnd);
                $this->applyHeaderBlock($sheet);
                $this->applyTable($sheet, $totalRow);
                $this->applySignature($sheet, $totalRow, $sigRow);
                $this->applyPageSetup($sheet, $sigEnd);
            },
        ];
    }

    private function applyBase(Worksheet $sheet, int $lastRow): void
    {
        $sheet->getStyle("A1:O{$lastRow}")->getFont()->setName('Calibri')->setSize(11);
        $sheet->getStyle("A1:O{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        // Tampilan Page Break Preview: area di luar cetak tampil abu-abu, tanpa garis kisi
        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $sheet->setShowGridlines(false);
        $sheet->getSheetView()->setZoomScale(85);
        $sheet->getSheetView()->setZoomScaleNormal(85);
    }

    private function applyHeaderBlock(Worksheet $sheet): void
    {
        for ($r = 1; $r <= 4; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(20.1);
        }
        $sheet->getRowDimension(5)->setRowHeight(24.9);
        $sheet->getRowDimension(6)->setRowHeight(3.9);

        // Kotak logo A1:B4
        $sheet->mergeCells('A1:B4');
        $sheet->getStyle('A1:B4')->applyFromArray([
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);
        $this->addLogo($sheet);

        // Judul C1:K4
        $sheet->mergeCells('C1:K4');
        $sheet->setCellValue('C1', 'JADWAL KALIBRASI INTERNAL');
        $sheet->getStyle('C1:K4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // Blok meta L1:O4 (label L:M, nilai N:O)
        $meta = [
            ['Halaman', 'Otomatis saat dicetak'],
            ['Nomor Dokumen', 'F-QC-04'],
            ['Tanggal Terbit', '05/07/2023'],
            ['Revisi', '01'],
        ];
        foreach ($meta as $offset => [$label, $value]) {
            $row = $offset + 1;
            $sheet->mergeCells("L{$row}:M{$row}");
            $sheet->mergeCells("N{$row}:O{$row}");
            $sheet->setCellValue("L{$row}", $label);
            $sheet->setCellValue("N{$row}", $value);
            $sheet->getStyle("L{$row}:O{$row}")->applyFromArray([
                'font' => ['size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);
            $sheet->getStyle("L{$row}")->getFont()->setBold(true);
        }

        // Periode dan tujuan di baris 5
        $sheet->mergeCells('A5:B5');
        $sheet->setCellValue('A5', 'PERIODE : YEAR ' . $this->tahun);
        $sheet->getStyle('A5:B5')->getFont()->setBold(true);

        $rightLabel = $this->company === 'NISSO GIKEN'
            ? 'TO: PT NISSHO GIKEN'
            : 'TO: PT HAMATETSU INDONESIA';

        $sheet->mergeCells('L5:O5');
        $sheet->setCellValue('L5', 'TO: PT NISSHO GIKEN');
        $sheet->getStyle('L5:O5')->getFont()->setBold(true);
    }

    private function applyTable(Worksheet $sheet, int $totalRow): void
    {
        $header = self::HEADER_ROW;

        // Semua kotak tabel A7:O(total): border tipis hitam
        $sheet->getStyle("A{$header}:O{$totalRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('000000');

        // Header biru
        $sheet->getRowDimension($header)->setRowHeight(30);
        $sheet->getStyle("A{$header}:O{$header}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '00B0F0']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
        ]);
        $sheet->getStyle("A{$header}")->getalignment()->setWrapText(false)->setShrinkToFit(true);

        $lastData = $totalRow - 1;
        if ($lastData >= self::FIRST_DATA_ROW) {
            $first = self::FIRST_DATA_ROW;
            $sheet->getStyle("A{$first}:O{$lastData}")->getFont()->setSize(12);
            $sheet->getStyle("A{$first}:A{$lastData}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$first}:B{$lastData}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("B{$first}:B{$lastData}")->getFont()->setBold(true);
            $sheet->getStyle("C{$first}:O{$lastData}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        // Baris TOTAL
        $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
        $sheet->getStyle("A{$totalRow}:O{$totalRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getStyle("B{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension($totalRow)->setRowHeight(19.5);
    }

    private function applySignature(Worksheet $sheet, int $totalRow, int $sigRow): void
    {
        $issuedRow = $totalRow + 1;
        $sheet->mergeCells("M{$issuedRow}:O{$issuedRow}");
        $sheet->setCellValue("M{$issuedRow}", 'Issued date : ' . now()->format('d.m.Y'));
        $sheet->getStyle("M{$issuedRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $sheet->getRowDimension($sigRow)->setRowHeight(20.1);
        for ($r = $sigRow + 1; $r <= $sigRow + 4; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(16);
        }

        $blocks = [
            ['G', 'I', 'APPROVED'],
            ['J', 'L', 'CHECKED'],
            ['M', 'O', 'ISSUED'],
        ];
        foreach ($blocks as [$start, $end, $label]) {
            $sheet->mergeCells("{$start}{$sigRow}:{$end}{$sigRow}");
            $sheet->mergeCells("{$start}" . ($sigRow + 1) . ":{$end}" . ($sigRow + 4));
            $sheet->setCellValue("{$start}{$sigRow}", $label);
            $sheet->getStyle("{$start}{$sigRow}:{$end}" . ($sigRow + 4))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ]);
            $sheet->getStyle("{$start}{$sigRow}")->getFont()->setBold(true);
        }
    }

    private function applyPageSetup(Worksheet $sheet, int $sigEnd): void
    {
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setFitToPage(true);
        $pageSetup->setRowsToRepeatAtTop([1, self::HEADER_ROW]);
        $pageSetup->setPrintArea("A1:O{$sigEnd}");

        $sheet->getHeaderFooter()->setOddFooter('&RHalaman &P dari &N');
    }

    private function addLogo(Worksheet $sheet): void
    {
        $logoPath = public_path('images/hamatetsu_indonesia_logo.jpg');
        if (! is_file($logoPath)) {
            return;
        }

        $boxWidthPx = 0;
        foreach (['A', 'B'] as $col) {
            $boxWidthPx += (int) floor((float) $sheet->getColumnDimension($col)->getWidth() * 7 + 5);
        }
        $boxHeightPx = (int) round(4 * 20.1 * 96 / 72);
        $padding = 2;

        $logo = new Drawing();
        $logo->setName('Logo PT Hamatetsu Indonesia');
        $logo->setPath($logoPath);
        $logo->setCoordinates('A1');
        $logo->setOffsetX($padding);
        $logo->setOffsetY($padding);
        $logo->setResizeProportional(false);
        $logo->setWidth($boxWidthPx - $padding * 2);
        $logo->setHeight($boxHeightPx - $padding * 2);
        $logo->setWorksheet($sheet);
    }

    private function toCarbon($value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        return $value instanceof DateTimeInterface
            ? Carbon::instance($value)
            : Carbon::parse($value);
    }
}