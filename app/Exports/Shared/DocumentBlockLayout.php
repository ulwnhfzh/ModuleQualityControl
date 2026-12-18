<?php

namespace App\Exports\Shared;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Layout "Daftar Induk" seperti contoh Excel:
 * setiap $rowsPerBlock data dibuat blok baru di bawahnya, lengkap dengan logo,
 * judul, meta, periode dan header tabel, lalu ditutup dengan baris TOTAL.
 * Baris GRAND TOTAL dibuat di bawah blok terakhir kalau datanya lebih dari satu blok.
 */
class DocumentBlockLayout
{
    private const HEADER_FILL = '00B0F0';
    private const BLACK = '000000';

    /** Tinggi tiap elemen dalam satu blok header (pt), sama dengan contoh Excel. */
    private const HEADER_ROW_HEIGHT = 39.6;   // baris 1-4 blok
    private const SPACER_SMALL_HEIGHT = 3.6;  // baris setelah blok logo
    private const PERIODE_ROW_HEIGHT = 45.0;  // baris periode
    private const SPACER_TINY_HEIGHT = 4.35;  // baris sebelum header tabel
    private const TABLE_HEADER_HEIGHT = 26.1;
    private const DATA_ROW_HEIGHT = 30.0;

    /**
     * @param array<int, string>   $headings           header kolom tabel
     * @param array<int, array>    $rows               data, sudah dalam urutan kolom $headings
     * @param int                  $firstNumericIndex  indeks kolom (0-based) pertama yang dijumlahkan
     */
    public static function render(
        Worksheet $sheet,
        array $headings,
        array $rows,
        string $title,
        ?string $year,
        ?string $category,
        int $rowsPerBlock = 40,
        int $firstNumericIndex = 4
    ): void {
        // Bersihkan isi hasil tulisan Maatwebsite, lalu tulis ulang per blok.
        $sheet->removeRow(1, max(1, $sheet->getHighestRow()));

        $lastIndex = count($headings);
        $lastColumn = Coordinate::stringFromColumnIndex($lastIndex);
        self::setColumnWidths($sheet, $lastIndex, $rows);
        $chunks = $rows === [] ? [[]] : array_chunk($rows, max(1, $rowsPerBlock));

        $grand = array_fill(0, $lastIndex, 0);
        $top = 1;
        $lastTotalRow = 1;
        $firstBlockEndRow = 1;
        $lastBlockStart = 1;

        foreach ($chunks as $i => $chunk) {
            $lastBlockStart = $top;
            if ($i > 0) {
                // Pemisah halaman dipasang di baris spasi sebelum blok (Excel memotong setelah baris yang diberi break).
                $sheet->setBreak('A' . ($top - 1), Worksheet::BREAK_ROW);
            }

            self::drawHeader($sheet, $top, $lastIndex, $title, $year, $category);

            $headerRow = $top + 7;
            self::writeTableHeader($sheet, $headings, $headerRow, $lastIndex);

            $dataStart = $headerRow + 1;
            $sums = array_fill(0, $lastIndex, 0);
            foreach ($chunk as $r => $values) {
                $row = $dataStart + $r;
                self::writeDataRow($sheet, $values, $row, $lastIndex, $firstNumericIndex);
                foreach ($values as $c => $v) {
                    if ($c >= $firstNumericIndex) {
                        $sums[$c] += (int) $v;
                    }
                }
            }

            $totalRow = $dataStart + count($chunk);
            self::writeTotalRow($sheet, $sums, $totalRow, $lastIndex, $firstNumericIndex, 'TOTAL');
            foreach ($sums as $c => $v) {
                if ($c >= $firstNumericIndex) {
                    $grand[$c] += $v;
                }
            }

            $sheet->getRowDimension($totalRow + 1)->setRowHeight(15.75);
            if ($i === 0) {
                $firstBlockEndRow = $totalRow;
            }
            $lastTotalRow = $totalRow;
            $top = $totalRow + 2; // Satu baris kosong sebagai pemisah antar blok.
        }

        $endRow = $lastTotalRow;
        if (count($chunks) > 1) {
            $endRow = $lastTotalRow + 1;
            self::writeTotalRow($sheet, $grand, $endRow, $lastIndex, $firstNumericIndex, 'GRAND TOTAL');
        }

        self::writeSignature($sheet, $lastIndex, $endRow + 2);
        $printEndRow = $endRow + 2 + 4;
        $scale = self::fitScale($sheet, $lastIndex, $firstBlockEndRow, $lastBlockStart, $printEndRow);
        self::setPage($sheet, $lastColumn, $printEndRow, $scale);
    }

    /**
     * Lebar kolom dibuat tetap (tidak autosize), supaya kolom No tidak melebar
     * dan label meta (Halaman, Nomor Dokumen, ...) punya ruang yang cukup.
     */
    private static function setColumnWidths(Worksheet $sheet, int $lastIndex, array $rows): void
    {
        // Lebar Tool Name mengikuti nama terpanjang (font 20 tebal butuh sekitar 2,6 unit per huruf).
        $maxNameLength = 0;
        foreach ($rows as $values) {
            $maxNameLength = max($maxNameLength, mb_strlen((string) ($values[1] ?? '')));
        }
        // Batas lebar 60 agar kolom tidak terlalu lebar. Nama yang lebih panjang diperkecil otomatis (shrink to fit).
        $nameWidth = min(60, max(55, (int) ceil($maxNameLength * 2.6) + 4));

        $widths = [1 => 9, 2 => $nameWidth];
        for ($c = 3; $c <= $lastIndex; $c++) {
            $widths[$c] = 14;
        }
        $metaStartIndex = max(5, $lastIndex - 4);
        $widths[$metaStartIndex] = 16;     // label meta (kolom 1)
        $widths[$metaStartIndex + 1] = 16; // label meta (kolom 2)

        foreach ($widths as $c => $w) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth($w);
        }
    }

    private static function drawHeader(Worksheet $sheet, int $top, int $lastIndex, string $title, ?string $year, ?string $category): void
    {
        $lastColumn = Coordinate::stringFromColumnIndex($lastIndex);
        $metaStartIndex = max(5, $lastIndex - 4);
        $metaStart = Coordinate::stringFromColumnIndex($metaStartIndex);
        $metaLabelEnd = Coordinate::stringFromColumnIndex($metaStartIndex + 1);
        $metaValueStart = Coordinate::stringFromColumnIndex($metaStartIndex + 2);
        $titleEnd = Coordinate::stringFromColumnIndex($metaStartIndex - 1);

        $blockEnd = $top + 3;

        // Garis di seluruh area header (sel gabungan tetap mendapat garis tepinya).
        $sheet->getStyle("A{$top}:{$lastColumn}{$blockEnd}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => self::BLACK]]],
        ]);

        $sheet->getRowDimension($top)->setRowHeight(self::HEADER_ROW_HEIGHT);
        for ($r = $top; $r <= $blockEnd; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::HEADER_ROW_HEIGHT);
        }
        $sheet->getRowDimension($top + 4)->setRowHeight(self::SPACER_SMALL_HEIGHT);
        $sheet->getRowDimension($top + 5)->setRowHeight(self::PERIODE_ROW_HEIGHT);
        $sheet->getRowDimension($top + 6)->setRowHeight(self::SPACER_TINY_HEIGHT);

        // Kotak logo A:B.
        $sheet->mergeCells("A{$top}:B{$blockEnd}");
        $sheet->getStyle("A{$top}:B{$blockEnd}")->applyFromArray([
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => self::BLACK]]],
        ]);

        $logoPath = public_path('images/hamatetsu_indonesia_logo.jpg');
        if (is_file($logoPath)) {
            $boxWidthPx = 0;
            foreach (['A', 'B'] as $col) {
                $width = (float) $sheet->getColumnDimension($col)->getWidth();
                if ($width <= 0) {
                    $width = (float) $sheet->getDefaultColumnDimension()->getWidth();
                }
                if ($width <= 0) {
                    $width = 8.43;
                }
                $boxWidthPx += (int) floor($width * 7 + 5);
            }
            $boxHeightPt = 4 * self::HEADER_ROW_HEIGHT;
            $boxHeightPx = (int) round($boxHeightPt * 96 / 72);
            // Logo dibuat 90% dari kotak dan diletakkan di tengah, supaya tidak pernah menutupi garis tepi.
            $logoWidth = (int) round($boxWidthPx * 0.9);
            $logoHeight = (int) round($boxHeightPx * 0.9);

            $logo = new Drawing();
            $logo->setName('Hamatetsu Indonesia');
            $logo->setDescription('Logo PT. Hamatetsu Indonesia');
            $logo->setPath(self::trimLogo($logoPath));
            $logo->setCoordinates("A{$top}");
            $logo->setOffsetX((int) round(($boxWidthPx - $logoWidth) / 2));
            $logo->setOffsetY((int) round(($boxHeightPx - $logoHeight) / 2));
            $logo->setResizeProportional(false);
            $logo->setWidth($logoWidth);
            $logo->setHeight($logoHeight);
            $logo->setWorksheet($sheet);
        }

        // Judul.
        $sheet->mergeCells("C{$top}:{$titleEnd}{$blockEnd}");
        $sheet->setCellValue("C{$top}", strtoupper($title));
        $sheet->getStyle("C{$top}:{$titleEnd}{$blockEnd}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 45, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => self::BLACK]]],
        ]);

        // Meta: Halaman, Nomor Dokumen, Tanggal Terbit, Revisi.
        foreach ([
            ['Halaman', 'Otomatis saat dicetak'],
            ['Nomor Dokumen', 'F-QC-01'],
            ['Tanggal Terbit', '10 Juli 2023'],
            ['Revisi', '02'],
        ] as $offset => [$label, $value]) {
            $row = $top + $offset;
            $sheet->mergeCells("{$metaStart}{$row}:{$metaLabelEnd}{$row}");
            $sheet->mergeCells("{$metaValueStart}{$row}:{$lastColumn}{$row}");
            $sheet->setCellValue("{$metaStart}{$row}", $label);
            $sheet->setCellValue("{$metaValueStart}{$row}", $value);
            $sheet->getStyle("{$metaStart}{$row}:{$lastColumn}{$row}")->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 20, 'color' => ['rgb' => self::BLACK]],
                'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => self::BLACK]]],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center', 'wrapText' => false, 'indent' => 1],
            ]);
        }

        // Periode (kiri) dan kategori (kanan, sejajar periode).
        $periodeRow = $top + 5;
        if ($year !== null) {
            $sheet->setCellValue("A{$periodeRow}", 'PERIODE : YEAR ' . $year);
            $sheet->getStyle("A{$periodeRow}")->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 26, 'color' => ['rgb' => self::BLACK]],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ]);
        }
        if ($category !== null) {
            $sheet->mergeCells("{$metaStart}{$periodeRow}:{$lastColumn}{$periodeRow}");
            $sheet->setCellValue("{$metaStart}{$periodeRow}", 'KATEGORI: ' . strtoupper($category));
            $sheet->getStyle("{$metaStart}{$periodeRow}:{$lastColumn}{$periodeRow}")->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 26, 'color' => ['rgb' => self::BLACK]],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ]);
        }
    }

    private static function writeTableHeader(Worksheet $sheet, array $headings, int $row, int $lastIndex): void
    {
        $sheet->getRowDimension($row)->setRowHeight(self::TABLE_HEADER_HEIGHT);
        foreach ($headings as $c => $label) {
            $sheet->setCellValueByColumnAndRow($c + 1, $row, $label);
        }
        $lastColumn = Coordinate::stringFromColumnIndex($lastIndex);
        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 20, 'color' => ['rgb' => self::BLACK]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::HEADER_FILL]],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => 'medium', 'color' => ['rgb' => self::BLACK]]],
        ]);
    }

    private static function writeDataRow(Worksheet $sheet, array $values, int $row, int $lastIndex, int $firstNumericIndex): void
    {
        $sheet->getRowDimension($row)->setRowHeight(self::DATA_ROW_HEIGHT);
        foreach ($values as $c => $v) {
            $sheet->setCellValueByColumnAndRow($c + 1, $row, $v);
        }
        $lastColumn = Coordinate::stringFromColumnIndex($lastIndex);
        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 20, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            'borders' => ['allBorders' => ['borderStyle' => 'medium', 'color' => ['rgb' => self::BLACK]]],
        ]);
        // Kolom No dan Tool Name tebal dan rata kiri untuk nama.
        $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        $sheet->getStyle("B{$row}")->getFont()->setBold(true);
        $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal('left')->setShrinkToFit(true);
        $sheet->getStyle("{$lastColumn}{$row}")->getFont()->setBold(true);
    }

    private static function writeTotalRow(Worksheet $sheet, array $sums, int $row, int $lastIndex, int $firstNumericIndex, string $label): void
    {
        $sheet->getRowDimension($row)->setRowHeight(self::DATA_ROW_HEIGHT);
        // Label TOTAL digabung dari kolom A sampai kolom sebelum angka pertama.
        // Indeks 0-based $firstNumericIndex = kolom 1-based $firstNumericIndex, jadi itulah kolom terakhir label.
        $labelEnd = Coordinate::stringFromColumnIndex($firstNumericIndex);
        $sheet->mergeCells("A{$row}:{$labelEnd}{$row}");
        $sheet->setCellValue("A{$row}", $label);

        foreach ($sums as $c => $v) {
            if ($c >= $firstNumericIndex) {
                $sheet->setCellValueByColumnAndRow($c + 1, $row, $v);
            }
        }
        $lastColumn = Coordinate::stringFromColumnIndex($lastIndex);
        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 20, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            'borders' => ['allBorders' => ['borderStyle' => 'medium', 'color' => ['rgb' => self::BLACK]]],
        ]);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal('left');
    }

    private static function writeSignature(Worksheet $sheet, int $lastIndex, int $signatureRow): void
    {
        $tableStartIndex = 1;
        $tableColumnCount = $lastIndex - $tableStartIndex + 1;
        $signatureStart = min($lastIndex - 5, $tableStartIndex + (int) floor(($tableColumnCount - 1) * 0.50));
        $signatureColumns = $lastIndex - $signatureStart + 1;
        $firstWidth = (int) round($signatureColumns / 3);
        $secondWidth = (int) round(($signatureColumns * 2) / 3) - $firstWidth;
        $ranges = [
            [$signatureStart, $signatureStart + $firstWidth - 1],
            [$signatureStart + $firstWidth, $signatureStart + $firstWidth + $secondWidth - 1],
            [$signatureStart + $firstWidth + $secondWidth, $lastIndex],
        ];
        foreach (['APPROVED', 'CHECKED', 'ISSUED'] as $index => $label) {
            [$start, $end] = $ranges[$index];
            $startColumn = Coordinate::stringFromColumnIndex($start);
            $endColumn = Coordinate::stringFromColumnIndex(max($start, $end));
            $sheet->mergeCells("{$startColumn}{$signatureRow}:{$endColumn}{$signatureRow}");
            $sheet->mergeCells("{$startColumn}" . ($signatureRow + 1) . ":{$endColumn}" . ($signatureRow + 4));
            $sheet->setCellValue("{$startColumn}{$signatureRow}", $label);
            $sheet->getStyle("{$startColumn}{$signatureRow}:{$endColumn}" . ($signatureRow + 4))->applyFromArray([
                'font' => ['name' => 'Calibri', 'color' => ['rgb' => self::BLACK]],
                'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => self::BLACK]]],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ]);
            $sheet->getStyle("{$startColumn}{$signatureRow}")->getFont()->setBold(true);
        }
        $sheet->getRowDimension($signatureRow)->setRowHeight(20);
        for ($row = $signatureRow + 1; $row <= $signatureRow + 4; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(16);
        }
    }

    /**
     * Skala cetak supaya setiap halaman muat di A3 landscape.
     * Halaman 1 = blok pertama, halaman 2 = blok terakhir + GRAND TOTAL + tanda tangan.
     * Diambil tinggi terbesar dari keduanya, lalu skala terkecil antara lebar dan tinggi.
     */
    private static function fitScale(Worksheet $sheet, int $lastIndex, int $firstBlockEndRow, int $lastBlockStart, int $printEndRow): int
    {
        $widthPx = 0;
        for ($c = 1; $c <= $lastIndex; $c++) {
            $w = (float) $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->getWidth();
            $widthPx += (int) floor($w * 7 + 5);
        }
        $widthPt = $widthPx * 0.75;

        $heightPt = max(
            self::heightOfRows($sheet, 1, $firstBlockEndRow),
            self::heightOfRows($sheet, $lastBlockStart, $printEndRow)
        );

        // A3 landscape (1190,55 x 841,89 pt) dikurangi margin: kiri/kanan 0,25 in, atas 0,35 in, bawah 0,45 in.
        $usableW = 1190.55 - 36;
        $usableH = 841.89 - 57.6;

        $scale = (int) floor(min($usableW / max(1, $widthPt), $usableH / max(1, $heightPt)) * 100);
        return max(10, min(100, $scale));
    }

    private static function heightOfRows(Worksheet $sheet, int $from, int $to): float
    {
        $height = 0.0;
        for ($r = $from; $r <= $to; $r++) {
            $height += (float) $sheet->getRowDimension($r)->getRowHeight();
        }
        return $height;
    }

    private static function setPage(Worksheet $sheet, string $lastColumn, int $printEndRow, int $scale): void
    {
        // Buka file dalam Page Break Preview: area di luar tabel abu-abu dan tidak terlihat.
        $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        // Buka file dengan zoom 75% supaya tampilan tidak terlalu besar saat dibuka.
        $sheet->getSheetView()->setZoomScale(75);
        $sheet->getSheetView()->setZoomScaleNormal(75);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A3)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(false)
            ->setScale($scale)
            ->setPrintArea('A1:' . $lastColumn . $printEndRow);
        $sheet->getPageMargins()->setTop(0.35)->setBottom(0.45)->setLeft(0.25)->setRight(0.25);
        $sheet->getHeaderFooter()->setOddHeader('');
        $sheet->getHeaderFooter()->setOddFooter('&LQC Measurement Tools&RHalaman &P dari &N');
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