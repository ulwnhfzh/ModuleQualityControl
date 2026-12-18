<?php

namespace App\Exports\Calibration;

use App\Models\External;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExternalExport implements FromCollection, WithHeadings, WithMapping, WithEvents, WithTitle
{
    // Warna dan nilai sesuai file acuan "Jadwal Kalibrasi Eksternal Small Tool".
    private const BLUE = '00B0F0';
    private const HEADER_TEXT = 'F2F2F2';
    private const BLACK = '000000';
    private const TAB_COLOR = '92D050';
    private const OUTSIDE_FILL = 'D9D9D9'; // Warna area di luar tabel. Ganti ke 'BFBFBF' jika ingin lebih gelap.

    // Data kontrol dokumen. Ubah di sini jika berbeda.
    private const NOMOR_DOKUMEN = 'F-QC-93';
    private const REVISI = '03';
    private const TANGGAL_TERBIT = '10 Juli 2023';

    private const FIRST_DATA_ROW = 8;
    private const MONTH_COLUMNS = ['C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N'];

    private const COLUMN_WIDTHS = [
        'A' => 4.125, 'B' => 36.125, 'C' => 8,
        'D' => 7.625, 'E' => 7.625, 'F' => 7.625, 'G' => 7.625,
        'H' => 8.5,
        'I' => 7.625, 'J' => 7.625, 'K' => 7.625, 'L' => 7.625, 'M' => 7.625, 'N' => 7.625, 'O' => 7.625,
    ];

    protected string $tahun;
    protected string $company;
    protected $data;
    private int $mapNo = 0;

    public function __construct(string $tahun, string $company = 'HAMATETSU')
    {
        $this->tahun = $tahun;
        $this->company = $company;
    }

    public function title(): string
    {
        return 'Kalibrasi External';
    }

    public function collection()
    {
        // Samakan dengan halaman web dan PDF: kalibrasi eksternal tidak difilter per perusahaan.
        $this->data = External::where('tahun', $this->tahun)
            ->orderBy('tool_name', 'asc')
            ->get();

        return $this->data;
    }

    public function headings(): array
    {
        return [
            'NO', 'TOOL NAME',
            'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN',
            'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC',
            'QTY',
        ];
    }

    public function map($item): array
    {
        return $this->rowValues($item, ++$this->mapNo);
    }

    private function rowValues($item, int $no): array
    {
        return [
            $no,
            strtoupper($item->tool_name),
            (int) $item->jan, (int) $item->feb, (int) $item->mar, (int) $item->apr,
            (int) $item->may, (int) $item->jun, (int) $item->jul, (int) $item->aug,
            (int) $item->sep, (int) $item->oct, (int) $item->nov, (int) $item->dec,
            (int) $item->qty_set,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $rows = [];
                $no = 0;
                foreach ($this->data as $item) {
                    $rows[] = [
                        'no' => ++$no,
                        'name' => strtoupper($item->tool_name),
                        'months' => [
                            (int) $item->jan, (int) $item->feb, (int) $item->mar, (int) $item->apr,
                            (int) $item->may, (int) $item->jun, (int) $item->jul, (int) $item->aug,
                            (int) $item->sep, (int) $item->oct, (int) $item->nov, (int) $item->dec,
                        ],
                    ];
                }

                self::render($sheet, $rows, $this->tahun, 'Small Tool', 'JADWAL KALIBRASI EKSTERNAL');
            },
        ];
    }

    /* ==========================================================
     *  LAYOUT (dibuat ulang di sini, tidak memakai Export lain)
     * ========================================================== */

    /**
     * @param array<int, array{no:int, name:string, months:array<int,int>}> $rows
     */
    private static function render(Worksheet $sheet, array $rows, string $tahun, string $kategori, string $title): void
    {
        $sheet->removeRow(1, max(1, $sheet->getHighestRow()));

        foreach (self::COLUMN_WIDTHS as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        self::drawHeader($sheet, $tahun, $kategori, $title);
        $total = self::drawTable($sheet, $rows);
        $printEnd = self::drawSignature($sheet, $total);

        $sheet->getStyle("A1:O{$printEnd}")->getFont()->setName('Calibri');
        self::greyOutsidePrintArea($sheet, $printEnd);
        self::setView($sheet, $printEnd);
    }

    private static function drawHeader(Worksheet $sheet, string $tahun, string $kategori, string $title): void
    {
        for ($r = 1; $r <= 4; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(20.1);
        }
        $sheet->getRowDimension(5)->setRowHeight(24.95);

        $sheet->mergeCells('A1:B4');
        $sheet->getStyle('A1:B4')->applyFromArray(['borders' => self::thinBorders()]);
        self::placeLogo($sheet);

        $sheet->mergeCells('C1:K4');
        $sheet->setCellValue('C1', strtoupper($title));
        $sheet->getStyle('C1:K4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 24, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => self::thinBorders(),
        ]);

        $meta = [
            1 => ['Halaman', 'Otomatis saat dicetak'],
            2 => ['Nomor Dokumen', self::NOMOR_DOKUMEN],
            3 => ['Tanggal Terbit', self::TANGGAL_TERBIT],
            4 => ['Revisi', self::REVISI],
        ];
        foreach ($meta as $row => [$label, $value]) {
            $sheet->mergeCells("L{$row}:M{$row}");
            $sheet->mergeCells("N{$row}:O{$row}");
            $sheet->setCellValue("L{$row}", $label);
            $sheet->setCellValue("N{$row}", $value);
        }
        $sheet->getStyle('L1:O4')->applyFromArray([
            'font' => ['size' => 11],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => false,
            ],
            'borders' => self::thinBorders(),
        ]);

        $sheet->mergeCells('A5:B5');
        $sheet->setCellValue('A5', 'PERIODE : YEAR ' . $tahun);
        $sheet->getStyle('A5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells('L5:O5');
        $sheet->setCellValue('L5', 'KATEGORI: ' . strtoupper($kategori));
        $sheet->getStyle('L5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    /** Header dan data tabel, lalu baris TOTAL. Mengembalikan nomor baris TOTAL. */
    private static function drawTable(Worksheet $sheet, array $rows): int
    {
        $sheet->getRowDimension(6)->setRowHeight(3.95);
        $sheet->getRowDimension(7)->setRowHeight(24.95);

        $headings = [
            'A' => 'NO', 'B' => 'TOOL NAME',
            'C' => 'JAN', 'D' => 'FEB', 'E' => 'MAR', 'F' => 'APR', 'G' => 'MAY', 'H' => 'JUN',
            'I' => 'JUL', 'J' => 'AUG', 'K' => 'SEP', 'L' => 'OCT', 'M' => 'NOV', 'N' => 'DEC',
            'O' => 'QTY',
        ];
        foreach ($headings as $col => $label) {
            $sheet->setCellValue("{$col}7", $label);
        }
        $sheet->getStyle('A7:O7')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => self::HEADER_TEXT]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => self::thinBorders(),
        ]);

        $row = self::FIRST_DATA_ROW;
        $no = 0;
        foreach ($rows as $item) {
            $sheet->getRowDimension($row)->setRowHeight(20.1);
            $sheet->setCellValue("A{$row}", ++$no);
            $sheet->setCellValue("B{$row}", $item['name']);
            foreach (self::MONTH_COLUMNS as $i => $col) {
                $value = (int) ($item['months'][$i] ?? 0);
                $sheet->setCellValue("{$col}{$row}", $value);
            }
            $sheet->setCellValue("O{$row}", "=SUM(C{$row}:N{$row})");
            $row++;
        }
        $lastData = $row - 1;

        if ($rows !== []) {
            $sheet->getStyle("A8:O{$lastData}")->applyFromArray([
                'font' => ['size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);
            $sheet->getStyle("A8:B{$lastData}")->getFont()->setBold(true);
            $sheet->getStyle("B8:B{$lastData}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setShrinkToFit(true);
        }

        $total = $lastData + 1;
        $sheet->getRowDimension($total)->setRowHeight(19.5);
        $sheet->mergeCells("A{$total}:B{$total}");
        $sheet->setCellValue("A{$total}", 'TOTAL');
        foreach (array_merge(self::MONTH_COLUMNS, ['O']) as $col) {
            $sheet->setCellValue(
                "{$col}{$total}",
                $rows === [] ? 0 : '=SUM(' . $col . self::FIRST_DATA_ROW . ':' . $col . $lastData . ')'
            );
        }
        $sheet->getStyle("A{$total}:O{$total}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => self::thinBorders(),
        ]);

        // Garis khusus seperti file acuan (ditulis terakhir agar tidak tertimpa thinBorders)
        $sheet->getStyle('A7:O7')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_DOUBLE);
        return $total;
    }

    /** Blok APPROVED / CHECKED / ISSUED di kolom G sampai O. Mengembalikan baris terakhir area cetak. */
    private static function drawSignature(Worksheet $sheet, int $total): int
    {
        $sheet->getRowDimension($total + 1)->setRowHeight(70.15);
        $sheet->getRowDimension($total + 2)->setRowHeight(70.15);

        $issued = $total + 3;
        $labels = $total + 4;
        $boxStart = $total + 5;
        $boxEnd = $total + 8;

        for ($r = $issued; $r <= $boxEnd; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(19.5);
        }

        $sheet->mergeCells("M{$issued}:O{$issued}");
        $sheet->setCellValue("M{$issued}", 'Issued date ' . date('d.m.Y'));
        $sheet->getStyle("M{$issued}:O{$issued}")->applyFromArray([
            'font' => ['size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
        ]);

        foreach ([['G', 'I', 'APPROVED'], ['J', 'L', 'CHECKED'], ['M', 'O', 'ISSUED']] as [$start, $end, $label]) {
            $sheet->mergeCells("{$start}{$labels}:{$end}{$labels}");
            $sheet->setCellValue("{$start}{$labels}", $label);
            $sheet->getStyle("{$start}{$labels}:{$end}{$labels}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);

            $sheet->mergeCells("{$start}{$boxStart}:{$end}{$boxEnd}");
            $sheet->getStyle("{$start}{$boxStart}:{$end}{$boxEnd}")->applyFromArray([
                'font' => ['size' => 10],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);
        }

        return $boxEnd;
    }

    /** Mewarnai abu-abu area di luar tabel: kolom kanan setelah O dan baris di bawah area cetak. */
    private static function greyOutsidePrintArea(Worksheet $sheet, int $printEnd): void
    {
        $lastRow = $printEnd + 60;
        $grey = ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::OUTSIDE_FILL]]];

        $sheet->getStyle("P1:AZ{$lastRow}")->applyFromArray($grey);
        $sheet->getStyle('A' . ($printEnd + 1) . ":O{$lastRow}")->applyFromArray($grey);
    }

    /** Dibuka dalam Page Break Preview, sehingga area di luar area cetak tampil abu-abu. */
    private static function setView(Worksheet $sheet, int $printEnd): void
    {
        $view = $sheet->getSheetView();
        $view->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $view->setZoomScale(85);
        $view->setZoomScaleNormal(85);

        $sheet->freezePane('C8');
        $sheet->getTabColor()->setRGB(self::TAB_COLOR);

        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(false)
            ->setScale(90)
            ->setPrintArea("A1:O{$printEnd}");

        $sheet->getPageMargins()
            ->setTop(0)->setBottom(0)->setLeft(0)->setRight(0)
            ->setHeader(0)->setFooter(0);
    }

    private static function placeLogo(Worksheet $sheet): void
    {
        $logoPath = public_path('images/hamatetsu_indonesia_logo.jpg');
        if (! is_file($logoPath)) {
            return;
        }

        $boxWidthPx = 0;
        foreach (['A', 'B'] as $col) {
            $boxWidthPx += (int) floor(self::COLUMN_WIDTHS[$col] * 7 + 5);
        }
        $boxHeightPx = (int) round(4 * 20.1 * 96 / 72);

        $logoWidth = (int) round($boxWidthPx * 0.9);
        $logoHeight = (int) round($boxHeightPx * 0.9);

        $logo = new Drawing();
        $logo->setName('Hamatetsu Indonesia');
        $logo->setDescription('Logo PT. Hamatetsu Indonesia');
        $logo->setPath(self::trimLogo($logoPath));
        $logo->setCoordinates('A1');
        $logo->setOffsetX((int) round(($boxWidthPx - $logoWidth) / 2));
        $logo->setOffsetY((int) round(($boxHeightPx - $logoHeight) / 2));
        $logo->setResizeProportional(false);
        $logo->setWidth($logoWidth);
        $logo->setHeight($logoHeight);
        $logo->setWorksheet($sheet);
    }

    private static function thinBorders(): array
    {
        return ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]];
    }

    /** Memangkas margin putih logo, hasilnya disimpan ke file sementara. */
    private static function trimLogo(string $path): string
    {
        if (! function_exists('imagecreatefromjpeg')) {
            return $path;
        }
        $img = @imagecreatefromjpeg($path);
        if ($img === false) {
            return $path;
        }

        $width = imagesx($img);
        $height = imagesy($img);
        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgb = imagecolorat($img, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                if ($r < 240 || $g < 240 || $b < 240) {
                    $minX = min($minX, $x);
                    $minY = min($minY, $y);
                    $maxX = max($maxX, $x);
                    $maxY = max($maxY, $y);
                }
            }
        }
        if ($maxX < 0) {
            imagedestroy($img);
            return $path;
        }

        $cropWidth = $maxX - $minX + 1;
        $cropHeight = $maxY - $minY + 1;
        $out = imagecreatetruecolor($cropWidth, $cropHeight);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopy($out, $img, 0, 0, $minX, $minY, $cropWidth, $cropHeight);

        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hamatetsu_logo_trim_' . md5($path) . '.png';
        imagepng($out, $tmp);
        imagedestroy($img);
        imagedestroy($out);

        return $tmp;
    }
}