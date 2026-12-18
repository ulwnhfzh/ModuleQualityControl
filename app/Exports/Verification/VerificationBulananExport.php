<?php

namespace App\Exports\Verification;

use App\Models\Verification;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\WorkSheet\sheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export "Verification Bulanan" Hamatetsu, mengikuti template F-QC-05 rev.04
 * (sheet "VERIF. 6 MONT"): dua blok berurutan, Periode 1 dan Periode 2,
 * masing-masing dengan kop, logo, tabel, total, tanggal issued, dan tanda tangan.
 */
class VerificationBulananExport implements FromArray, WithTitle, WithEvents
{
    private const HEADINGS = [
        'NO', 'TOOL NAME', 'QA 1', 'QA 1.2', 'QA INC', 'QA INSP', 'PPIC 1', 'PPIC 2',
        'LINE SCC', 'P1', 'P2', 'P3', 'P5', 'P6', 'P7', 'P8', 'ENG', 'TOTAL',
    ];

    // Field DB untuk kolom C sampai Q (15 kolom). Kolom R (TOTAL) berupa SUM.
    private const DATA_FIELDS = [
        'qa_1', 'qa_1_2', 'qa_inc', 'qa_insp', 'ppic_1', 'ppic_2', 'line_scc',
        'p1', 'p2', 'p3', 'p5', 'p6', 'p7', 'p8', 'eng',
    ];

    private const LAST_COL = 'R';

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
        return 'Verification Bulanan';
    }

    // Seluruh isi sheet ditulis di AfterSheet, jadi tidak ada data array di sini.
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
        $sheet->getColumnDimension('A')->setWidth(12.9);
        $sheet->getColumnDimension('B')->setWidth(50.6);
        foreach (range('C', self::LAST_COL) as $col) {
            $sheet->getColumnDimension($col)->setWidth(16.6);
        }

        $labelRow = 6; // Periode 1: kop di baris 1-4, label di baris 6
        $lastRow = 0;

        foreach ([1, 2] as $periode) {
            $top = $labelRow - 5; // kop 4 baris, lalu 1 baris spacer

            if ($periode === 2) {
                // Periode 2 dimulai di halaman baru saat dicetak.
                $sheet->setBreak('A' . $top, Worksheet::BREAK_ROW);
            }

            $this->kop($sheet, $top, $periode);
            $lastRow = $this->blok($sheet, $periode, $labelRow);
            $labelRow = $lastRow + 9; // jarak antar blok, sama seperti template
        }

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setPrintArea('A1:' . self::LAST_COL . $lastRow)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(2);
        $sheet->getPageMargins()->setTop(0)->setBottom(0)->setLeft(0)->setRight(0);

        // Buka sheet dalam mode Page Break Preview: area di luar dokumen tampil abu-abu.
        $sheet->getSheetView()->setView(\PhpOffice\PhpSpreadsheet\Worksheet\SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $sheet->getSheetView()->setZoomScale(60);

    }

    /** Kop dokumen: logo, judul, dan informasi dokumen. Dipasang di setiap blok. */
    private function kop(Worksheet $sheet, int $top, int $periode): void
    {
        $bottom = $top + 3;
        for ($r = $top; $r <= $bottom; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(40.35);
        }

        // Kotak logo A:B
        $sheet->mergeCells("A{$top}:B{$bottom}");
        $this->style($sheet, "A{$top}:B{$bottom}", ['border' => 'thin']);
        $this->logo($sheet, $top);

        // Judul
        $sheet->mergeCells("C{$top}:N{$bottom}");
        $sheet->setCellValue("C{$top}", 'JADWAL VERIFIKASI INTERNAL');
        $this->style($sheet, "C{$top}:N{$bottom}", ['size' => 48, 'bold' => true, 'border' => 'thin']);

        // Informasi dokumen
        $meta = [
            ['Halaman', "{$periode} dari 2"],
            ['Nomor Dokumen', 'F-QC-05'],
            ['Tanggal Terbit', '10 Juli 2023'],
            ['Revisi', '04'],
        ];
        foreach ($meta as $i => [$label, $value]) {
            $row = $top + $i;
            $sheet->mergeCells("O{$row}:P{$row}");
            $sheet->mergeCells("Q{$row}:R{$row}");
            $sheet->setCellValue("O{$row}", $label);
            $sheet->setCellValue("Q{$row}", $value);
            $this->style($sheet, "O{$row}:R{$row}", ['h' => 'left', 'border' => 'thin']);
        }
    }

    /** Menaruh logo di kotak A:B pada blok kop, diskalakan agar pas dan proporsional. */
    private function logo(Worksheet $sheet, int $top): void
    {
        $path = public_path('images/hamatetsu_indonesia_logo.jpg');
        if (! is_file($path)) {
            return;
        }

        $bottom = $top + 3;

        $logo = new Drawing();
        $logo->setName('Hamatetsu Indonesia');
        $logo->setDescription('Logo PT. Hamatetsu Indonesia');
        $logo->setPath($path);
        // Sudut kiri atas kotak A{top}, sudut kanan bawah = tepi kanan B dan tepi bawah baris $bottom.
        $logo->setCoordinates('A' . $top);
        $logo->setCoordinates2('C' . ($bottom + 1));
        $logo->setOffsetX(0);
        $logo->setOffsetY(0);
        $logo->setWorksheet($sheet);
    }

    /** Menulis satu blok periode. Mengembalikan nomor baris tanda tangan (baris terakhir blok). */
    private function blok(Worksheet $sheet, int $periode, int $labelRow): int
    {
        $items = Verification::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->where('tipe', 'harian')
            ->where('periode', $periode)
            ->orderBy('tool_name')
            ->get();

        // Label periode
        $sheet->getRowDimension($labelRow)->setRowHeight(40.35);
        $sheet->mergeCells("A{$labelRow}:B{$labelRow}");
        $sheet->setCellValue("A{$labelRow}", "PERIODE {$periode} : YEAR {$this->tahun}");
        $sheet->mergeCells("O{$labelRow}:R{$labelRow}");
        $sheet->setCellValue("O{$labelRow}", 'PERIODE : 6 BULAN SEKALI');
        $this->style($sheet, "A{$labelRow}:B{$labelRow}", ['bold' => true, 'h' => 'left']);
        $this->style($sheet, "O{$labelRow}:R{$labelRow}", ['bold' => true, 'h' => 'right']);
        $sheet->getRowDimension($labelRow + 1)->setRowHeight(8.1);

        // Header: dua baris, digabung vertikal per kolom
        $headerRow = $labelRow + 2;
        $sheet->getRowDimension($headerRow)->setRowHeight(26.1);
        $sheet->getRowDimension($headerRow + 1)->setRowHeight(23.25);
        foreach (self::HEADINGS as $i => $heading) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->mergeCells("{$col}{$headerRow}:{$col}" . ($headerRow + 1));
            $sheet->setCellValue("{$col}{$headerRow}", $heading);
        }
        $this->style($sheet, "A{$headerRow}:R" . ($headerRow + 1), [
            'bold' => true, 'color' => 'FFFFFF', 'fill' => '00CCFF', 'border' => 'medium',
        ]);

        // Baris tool, mulai dua baris di bawah header
        $first = $headerRow + 2;
        $row = $first;
        $no = 0;
        foreach ($items as $item) {
            $no++;
            $sheet->getRowDimension($row)->setRowHeight(35.1);
            $sheet->setCellValue("A{$row}", $no);
            $sheet->setCellValue("B{$row}", strtoupper((string) $item->tool_name));
            foreach (self::DATA_FIELDS as $i => $field) {
                $col = Coordinate::stringFromColumnIndex(3 + $i);
                $sheet->setCellValue("{$col}{$row}", (int) ($item->{$field} ?? 0));
            }
            $sheet->setCellValue("R{$row}", "=SUM(C{$row}:Q{$row})");
            $row++;
        }
        $last = max($first, $row - 1);

        $this->style($sheet, "A{$first}:R{$last}", ['border' => 'medium']);
        $this->style($sheet, "B{$first}:B{$last}", ['h' => 'left']);
        $this->style($sheet, "R{$first}:R{$last}", ['bold' => true]);

        // TOTAL
        $totalRow = $last + 1;
        $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL');
        for ($c = 3; $c <= 18; $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->setCellValue("{$col}{$totalRow}", "=SUM({$col}{$first}:{$col}{$last})");
        }
        $sheet->getRowDimension($totalRow)->setRowHeight(40.35);
        $this->style($sheet, "A{$totalRow}:R{$totalRow}", ['bold' => true, 'border' => 'medium']);

        // Spacer
        $spacerRow = $totalRow + 1;
        $sheet->getRowDimension($spacerRow)->setRowHeight(8.1);

        // Issued date
        $issuedRow = $totalRow + 2;
        $sheet->mergeCells("P{$issuedRow}:R{$issuedRow}");
        $sheet->setCellValue("P{$issuedRow}", 'Issued date: ' . $this->issuedDate);
        $this->style($sheet, "P{$issuedRow}:R{$issuedRow}", ['h' => 'right']);
        $sheet->getRowDimension($issuedRow)->setRowHeight(22.5);

        // Kotak tanda tangan: label di baris approval, ruang tanda tangan di baris di bawahnya
        $approvalRow = $issuedRow + 1;
        $sigRow = $approvalRow + 1;

        $boxes = [['J', 'L', 'APPROVED'], ['M', 'O', 'CHECKED'], ['P', 'R', 'ISSUED']];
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