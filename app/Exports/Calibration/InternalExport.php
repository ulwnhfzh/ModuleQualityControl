<?php

namespace App\Exports\Calibration;

use App\Models\Internal;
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

class InternalExport implements
    FromCollection,
    WithHeadings,
    WithCustomStartCell,
    WithColumnWidths,
    WithEvents,
    WithTitle
{
    private const HEADER_ROW = 7;
    private const FIRST_DATA_ROW = 8;
    private const LAST_COL = 'O';
    private const MONTH_KEYS = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    private int $rowCount = 0;

    public function __construct(private readonly string $tahun, private readonly string $company = 'HAMATETSU') {}

    public function title(): string
    {
        return $this->tahun;
    }

    // Header tabel mulai di A7; baris 1-6 adalah blok judul (diisi di AfterSheet)
    public function startCell(): string
    {
        return 'A' . self::HEADER_ROW;
    }

    public function columnWidths(): array
    {
        $widths = ['A' => 6.0, 'B' => 26.7];
        foreach (range('C', self::LAST_COL) as $col) {
            $widths[$col] = 7.4;
        }

        return $widths;
    }

    public function headings(): array
    {
        return array_merge(
            ['NO', 'TOOL NAME'],
            ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'],
            ['QTY']
        );
    }

    public function collection(): Collection
    {
        $items = Internal::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->orderBy('tool_name', 'asc')
            ->get();

        $this->rowCount = $items->count();

        $rows = collect();
        foreach ($items->values() as $index => $item) {
            $line = [$index + 1, strtoupper((string) $item->tool_name)];
            foreach (self::MONTH_KEYS as $key) {
                $line[] = (int) ($item->{$key} ?? 0);
            }
            $rowNumber = self::FIRST_DATA_ROW + $index;
            $line[] = "=SUM(C{$rowNumber}:N{$rowNumber})";

            $rows->push($line);
        }

        // Baris TOTAL: jumlah setiap kolom dari baris data pertama sampai terakhir
        $lastData = self::FIRST_DATA_ROW + $this->rowCount - 1;
        $total = ['TOTAL', ''];
        foreach (range('C', self::LAST_COL) as $col) {
            $total[] = $this->rowCount === 0
                ? 0
                : "=SUM({$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData})";
        }
        $rows->push($total);

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $totalRow = self::FIRST_DATA_ROW + $this->rowCount;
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
        $sheet->getStyle('A1:' . self::LAST_COL . $lastRow)->getFont()->setName('Calibri')->setSize(11);
        $sheet->getStyle('A1:' . self::LAST_COL . $lastRow)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        // Tampilan Page Break Preview: area di luar cetak tampil abu-abu, tanpa garis kisi
        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $sheet->getSheetView()->setShowZeros(true);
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

        $rightLabel = $this->company === 'HAMATETSU'
            ? 'KATEGORI: SMALL TOOL'
            : 'TO: PT NISSHO GIKEN';

        $sheet->mergeCells('L5:O5');
        $sheet->setCellValue('L5', $rightLabel);
        $sheet->getStyle('L5:O5')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_RIGHT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    private function applyTable(Worksheet $sheet, int $totalRow): void
    {
        $header = self::HEADER_ROW;
        $last = self::LAST_COL;

        // Semua kotak tabel: border tipis hitam
        $sheet->getStyle("A{$header}:{$last}{$totalRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('000000');

        // Header biru
        $sheet->getRowDimension($header)->setRowHeight(30);
        $sheet->getStyle("A{$header}:{$last}{$header}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '00B0F0']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
        ]);
        $sheet->getStyle("A{$header}")->getAlignment()->setWrapText(false)->setShrinkToFit(true);

        $lastData = $totalRow - 1;
        if ($lastData >= self::FIRST_DATA_ROW) {
            $first = self::FIRST_DATA_ROW;
            $sheet->getStyle("A{$first}:{$last}{$lastData}")->getFont()->setSize(12);
            $sheet->getStyle("A{$first}:A{$lastData}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$first}:B{$lastData}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("B{$first}:B{$lastData}")->getFont()->setBold(true);
            $sheet->getStyle("C{$first}:{$last}{$lastData}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            // Format '0' menampilkan angka 0, tidak menyembunyikannya
            $sheet->getstyle("C{$first}:{$last}{$lastData}")->getNumberFormat()->setFormatCode('0');
        }

        // Baris TOTAL
        $sheet->mergeCells("A{$totalRow}:B{$totalRow}");
        $sheet->getStyle("A{$totalRow}:{$last}{$totalRow}")->applyFromArray([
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
        // Seluruh area cetak dipaksa muat dalam satu halaman
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(1);
        $pageSetup->setFitToPage(true);
        $pageSetup->setPrintArea('A1:' . self::LAST_COL . $sigEnd);

        $sheet->getHeaderFooter()->setOddFooter('&RHalaman &P dari &N');
    }

    private function addLogo(Worksheet $sheet): void
    {
        $logoPath = public_path('images/hamatetsu_indonesia_logo.jpg');
        if (! is_file($logoPath)) {
            return;
        }

        // Buang area putih di sekeliling logo, lalu pakai ukuran gambar yang sudah dipangkas
        $logoPath = $this->trimLogo($logoPath);

        $imageSize = getimagesize($logoPath);
        if ($imageSize === false) {
            return;
        }
        [$imgWidth, $imgHeight] = $imageSize;

        // Ukuran kotak A1:B4 dalam pixel
        $boxWidthPx = 0;
        foreach (['A', 'B'] as $col) {
            $boxWidthPx += (int) floor((float) $sheet->getColumnDimension($col)->getWidth() * 7 + 5);
        }
        $boxHeightPx = (int) round(4 * 20.1 * 96 / 72);

        // Jarak aman dari garis kotak
        $padding = 12;
        $width = $boxWidthPx - $padding * 2;
        $height = $boxHeightPx - $padding * 2;

        // Logo dibuat mengisi kotak A1:B4 penuh (tidak mempertahankan rasio)
        $logo = new Drawing();
        $logo->setName('Logo PT Hamatetsu Indonesia');
        $logo->setPath($logoPath);
        $logo->setCoordinates('A1');
        $logo->setOffsetX($padding);
        $logo->setOffsetY($padding);
        $logo->setResizeProportional(false);
        $logo->setWidth($width);
        $logo->setHeight($height);
        $logo->setWorksheet($sheet);
    }

    /** Memotong area putih di sekeliling logo dan menyimpannya ke file sementara. */
    private function trimLogo(string $path): string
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