<?php

namespace App\Exports\Verification;

use App\Models\Verification;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Sheet "Verification Tahunan" Hamatetsu, mengikuti template F-QC-05 rev.04
 * (sheet "VERIF. 1 YEAR"): satu blok, kolom JAN sampai DEC dan TOTAL.
 */
class VerificationTahunanExport implements FromArray, WithTitle, WithEvents
{
    private const HEADINGS = [
        'NO', 'TOOL NAME', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN',
        'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC', 'TOTAL',
    ];

    private const MONTH_FIELDS = [
        'jan', 'feb', 'mar', 'apr', 'may', 'jun',
        'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
    ];

    private const LAST_COL = 'O';

    private string $tahun;
    private string $company;
    private string $issuedDate;

    public function __construct(string $tahun, string $company = 'HAMATETSU', ?string $issuedDate = null)
    {
        $this->tahun = $tahun;
        $this->company = $company;
        $this->issuedDate = $issuedDate ?? now()->format('d.m.Y');
    }

    public function title(): string
    {
        return 'Verification Tahunan';
    }

    public function array(): array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->build($event->sheet->getDelegate());
            },
        ];
    }

    private function build(Worksheet $sheet): void
    {
        $sheet->getColumnDimension('A')->setWidth(10.6);
        $sheet->getColumnDimension('B')->setWidth(50.6);
        foreach (range('C', self::LAST_COL) as $col) {
            $sheet->getColumnDimension($col)->setWidth(18.6);
        }

        $this->kop($sheet);
        $lastRow = $this->blok($sheet, 6);

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setPrintArea('A1:' . self::LAST_COL . $lastRow)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(1);
        $sheet->getPageMargins()->setTop(0)->setBottom(0)->setLeft(0)->setRight(0);
    }

    /** Kop dokumen: logo, judul, dan informasi dokumen. */
    private function kop(Worksheet $sheet): void
    {
        for ($r = 1; $r <= 4; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(40.35);
        }
        $sheet->getRowDimension(5)->setRowHeight(8.1);

        // Kotak logo A1:B4
        $sheet->mergeCells('A1:B4');
        $this->style($sheet, 'A1:B4', ['border' => 'thin']);
        $this->logo($sheet);

        // Judul
        $sheet->mergeCells('C1:K4');
        $sheet->setCellValue('C1', 'JADWAL VERIFIKASI INTERNAL');
        $this->style($sheet, 'C1:K4', ['size' => 48, 'bold' => true, 'border' => 'thin']);

        // Informasi dokumen
        $meta = [
            ['Halaman', '1 dari 1'],
            ['Nomor Dokumen', 'F-QC-05'],
            ['Tanggal Terbit', '10 Juli 2023'],
            ['Revisi', '04'],
        ];
        foreach ($meta as $i => [$label, $value]) {
            $row = 1 + $i;
            $sheet->mergeCells("L{$row}:M{$row}");
            $sheet->mergeCells("N{$row}:O{$row}");
            $sheet->setCellValue("L{$row}", $label);
            $sheet->setCellValue("N{$row}", $value);
            $this->style($sheet, "L{$row}:O{$row}", ['h' => 'left', 'border' => 'thin']);
        }
    }

    /** Logo memenuhi kotak A1:B4, dari sudut ke sudut. */
    private function logo(Worksheet $sheet): void
    {
        $path = public_path('images/hamatetsu_indonesia_logo.jpg');
        if (! is_file($path)) {
            return;
        }

        $logo = new Drawing();
        $logo->setName('Hamatetsu Indonesia');
        $logo->setDescription('Logo PT. Hamatetsu Indonesia');
        $logo->setPath($path);
        $logo->setCoordinates('A1');
        $logo->setCoordinates2('C5');
        $logo->setOffsetX(0);
        $logo->setOffsetY(0);
        $logo->setWorksheet($sheet);
    }

    /** Blok tabel tahunan. Mengembalikan nomor baris tanda tangan (baris terakhir). */
    private function blok(Worksheet $sheet, int $labelRow): int
    {
        $items = Verification::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->where('tipe', 'bulanan')
            ->orderBy('tool_name')
            ->get();

        // Label periode
        $sheet->getRowDimension($labelRow)->setRowHeight(40.35);
        $sheet->mergeCells("A{$labelRow}:B{$labelRow}");
        $sheet->setCellValue("A{$labelRow}", "PERIODE : YEAR {$this->tahun}");
        $sheet->mergeCells("L{$labelRow}:O{$labelRow}");
        $sheet->setCellValue("L{$labelRow}", 'PERIODE : 1 TAHUN SEKALI');
        $this->style($sheet, "A{$labelRow}:B{$labelRow}", ['bold' => true, 'h' => 'left']);
        $this->style($sheet, "L{$labelRow}:O{$labelRow}", ['bold' => true, 'h' => 'right']);
        $sheet->getRowDimension($labelRow + 1)->setRowHeight(8.1);

        // Header: dua baris, digabung vertikal per kolom
        $headerRow = $labelRow + 2;
        $sheet->getRowDimension($headerRow)->setRowHeight(25.5);
        $sheet->getRowDimension($headerRow + 1)->setRowHeight(26.1);
        foreach (self::HEADINGS as $i => $heading) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->mergeCells("{$col}{$headerRow}:{$col}" . ($headerRow + 1));
            $sheet->setCellValue("{$col}{$headerRow}", $heading);
        }
        $this->style($sheet, "A{$headerRow}:O" . ($headerRow + 1), [
            'bold' => true, 'color' => 'FFFFFF', 'fill' => '00CCFF', 'border' => 'medium',
        ]);

        // Baris tool
        $first = $headerRow + 2;
        $row = $first;
        $no = 0;
        foreach ($items as $item) {
            $no++;
            $sheet->getRowDimension($row)->setRowHeight(35.1);
            $sheet->setCellValue("A{$row}", $no);
            $sheet->setCellValue("B{$row}", strtoupper((string) $item->tool_name));
            foreach (self::MONTH_FIELDS as $i => $field) {
                $col = Coordinate::stringFromColumnIndex(3 + $i);
                $sheet->setCellValue("{$col}{$row}", (int) ($item->{$field} ?? 0));
            }
            $sheet->setCellValue("O{$row}", "=SUM(C{$row}:N{$row})");
            $row++;
        }
        $last = max($first, $row - 1);

        $this->style($sheet, "A{$first}:O{$last}", ['border' => 'medium']);
        $this->style($sheet, "B{$first}:B{$last}", ['h' => 'left']);
        $this->style($sheet, "O{$first}:O{$last}", ['bold' => true]);

        // TOTAL
        $totalRow = $last + 1;
        $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL');
        for ($c = 3; $c <= 15; $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->setCellValue("{$col}{$totalRow}", "=SUM({$col}{$first}:{$col}{$last})");
        }
        $sheet->getRowDimension($totalRow)->setRowHeight(40.35);
        $this->style($sheet, "A{$totalRow}:O{$totalRow}", ['bold' => true, 'border' => 'medium']);

        // Spacer
        $sheet->getRowDimension($totalRow + 1)->setRowHeight(8.1);

        // Issued date
        $issuedRow = $totalRow + 2;
        $sheet->mergeCells("M{$issuedRow}:O{$issuedRow}");
        $sheet->setCellValue("M{$issuedRow}", 'Issued date: ' . $this->issuedDate);
        $this->style($sheet, "M{$issuedRow}:O{$issuedRow}", ['h' => 'right']);
        $sheet->getRowDimension($issuedRow)->setRowHeight(22.5);

        // Kotak tanda tangan: label di baris approval, ruang tanda tangan di baris bawahnya
        $approvalRow = $issuedRow + 1;
        $sigRow = $approvalRow + 1;

        $boxes = [['G', 'I', 'APPROVED'], ['J', 'L', 'CHECKED'], ['M', 'O', 'ISSUED']];
        foreach ($boxes as [$from, $to, $label]) {
            $sheet->mergeCells("{$from}{$approvalRow}:{$to}{$approvalRow}");
            $sheet->setCellValue("{$from}{$approvalRow}", $label);
            $this->style($sheet, "{$from}{$approvalRow}:{$to}{$approvalRow}", [
                'size' => 26, 'bold' => true, 'border' => 'thin',
            ]);

            $sheet->mergeCells("{$from}{$sigRow}:{$to}{$sigRow}");
            $this->style($sheet, "{$from}{$sigRow}:{$to}{$sigRow}", ['border' => 'thin']);
        }
        $sheet->getRowDimension($approvalRow)->setRowHeight(40.35);
        $sheet->getRowDimension($sigRow)->setRowHeight(100);

        return $sigRow;
    }

    private function style(Worksheet $sheet, string $range, array $o = []): void
    {
        $style = [
            'font' => [
                'name' => 'Calibri',
                'size' => $o['size'] ?? 20,
                'bold' => $o['bold'] ?? false,
                'color' => ['rgb' => $o['color'] ?? '000000'],
            ],
            'alignment' => [
                'horizontal' => $o['h'] ?? 'center',
                'vertical' => 'center',
                'wrapText' => true,
            ],
        ];

        if (isset($o['fill'])) {
            $style['fill'] = ['fillType' => 'solid', 'startColor' => ['rgb' => $o['fill']]];
        }
        if (isset($o['border'])) {
            $style['borders'] = [
                'allBorders' => ['borderStyle' => $o['border'], 'color' => ['rgb' => '000000']],
            ];
        }

        $sheet->getStyle($range)->applyFromArray($style);
    }
}