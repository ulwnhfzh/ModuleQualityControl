<?php

namespace App\Exports\Shared;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Shared visible document header and approval block for spreadsheet exports. */
class DocumentExportLayout
{
    public static function apply(
        Worksheet $sheet,
        string $lastColumn,
        string $title,
        ?string $year = null,
        ?string $category = null,
        int $rowsPerPage = 0,
        string $headerFill = 'A0A8B4'
    ): void
    {
        // Blok header ditaruh di baris 1-4, tabel mulai di baris 7 dan kolom A.
        $sheet->insertNewRowBefore(1, 6);

        $tableStartColumnIndex = 1; // Tabel mulai di kolom A (tanpa margin).
        $lastColumnIndex = Coordinate::columnIndexFromString($lastColumn);
        $metaStartIndex = max(5, $lastColumnIndex - 4);
        $metaStart = Coordinate::stringFromColumnIndex($metaStartIndex);
        $metaLabelEnd = Coordinate::stringFromColumnIndex($metaStartIndex + 1);
        $metaValueStart = Coordinate::stringFromColumnIndex($metaStartIndex + 2);

        // Kotak logo: kolom A:B, baris 1-4.
        $sheet->mergeCells('A1:B4');
        $sheet->getStyle('A1:B4')->applyFromArray([
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            'borders' => ['outline' => ['borderStyle' => 'thin', 'color' => ['rgb' => '333333']]],
        ]);

        // Judul: kolom C sampai sebelum blok meta.
        $titleEnd = Coordinate::stringFromColumnIndex($metaStartIndex - 1);
        $sheet->mergeCells("C1:{$titleEnd}4");
        $sheet->setCellValue('C1', strtoupper($title));
        $sheet->getStyle("C1:{$titleEnd}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => '172033']],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            'borders' => ['outline' => ['borderStyle' => 'thin', 'color' => ['rgb' => '333333']]],
        ]);

        foreach ([
            ['Halaman', 'Otomatis saat dicetak'],
            ['Nomor Dokumen', 'F-QC-01'],
            ['Tanggal Terbit', '10 Juli 2023'],
            ['Revisi', '02'],
        ] as $offset => [$label, $value]) {
            $row = $offset + 1;
            $sheet->mergeCells("{$metaStart}{$row}:{$metaLabelEnd}{$row}");
            $sheet->mergeCells("{$metaValueStart}{$row}:{$lastColumn}{$row}");
            $sheet->setCellValue("{$metaStart}{$row}", $label);
            $sheet->setCellValue("{$metaValueStart}{$row}", $value);
            $sheet->getStyle("{$metaStart}{$row}:{$lastColumn}{$row}")->applyFromArray([
                'font' => ['size' => 9],
                'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => '777777']]],
                'alignment' => ['vertical' => 'center', 'wrapText' => true],
            ]);
            $sheet->getStyle("{$metaStart}{$row}")->getFont()->setBold(true);
        }

        for ($row = 1; $row <= 4; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(20);
        }
        $sheet->getRowDimension(5)->setRowHeight(8);
        $sheet->getRowDimension(6)->setRowHeight(20);

        if ($year !== null) {
            $sheet->setCellValue('A6', 'PERIODE: YEAR ' . $year);
            $sheet->getStyle('A6')->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '172033']],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ]);
        }
        if ($category !== null) {
            $sheet->mergeCells("{$metaStart}6:{$lastColumn}6");
            $sheet->setCellValue("{$metaStart}6", 'KATEGORI: ' . strtoupper($category));
            $sheet->getStyle("{$metaStart}6:{$lastColumn}6")->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '172033']],
                'alignment' => ['horizontal' => 'right', 'vertical' => 'center'],
            ]);
        }

        $logoPath = public_path('images/hamatetsu_indonesia_logo.jpg');
        if (is_file($logoPath)) {
            // Lebar kotak A1:B4 = jumlah lebar kolom A dan B (karakter dikonversi ke px, Calibri 11).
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

            // Tinggi kotak A1:B4 = jumlah tinggi baris 1 sampai 4 (pt) dikonversi ke px (96 dpi).
            $boxHeightPt = 0;
            for ($row = 1; $row <= 4; $row++) {
                $boxHeightPt += (float) $sheet->getRowDimension($row)->getRowHeight();
            }
            $boxHeightPx = (int) round($boxHeightPt * 96 / 72);

            $padding = 2;

            $logo = new Drawing();
            $logo->setName('Hamatetsu Indonesia');
            $logo->setDescription('Logo PT. Hamatetsu Indonesia');
            $logo->setPath(self::trimLogo($logoPath));
            $logo->setCoordinates('A1');
            $logo->setOffsetX($padding);
            $logo->setOffsetY($padding);
            $logo->setResizeProportional(false); // Isi penuh kotak, bukan proporsional.
            $logo->setWidth($boxWidthPx - ($padding * 2));
            $logo->setHeight($boxHeightPx - ($padding * 2));
            $logo->setWorksheet($sheet);
        }

        $tableHeaderRow = 7;
        $lastRow = $sheet->getHighestRow();
        $tableStartColumn = Coordinate::stringFromColumnIndex($tableStartColumnIndex);
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getFont()->setName('Arial');
        $sheet->getStyle("{$tableStartColumn}{$tableHeaderRow}:{$lastColumn}{$tableHeaderRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '111827']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $headerFill]],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => '000000']]],
        ]);
        if ($lastRow > $tableHeaderRow) {
            $sheet->getStyle("{$tableStartColumn}{$tableHeaderRow}:{$lastColumn}{$lastRow}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => '000000']]],
            ]);
        }
        if (strtoupper((string) $sheet->getCell("{$tableStartColumn}{$lastRow}")->getValue()) === 'TOTAL') {
            $sheet->getStyle("{$tableStartColumn}{$lastRow}:{$lastColumn}{$lastRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '111827']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'A0A8B4']],
                'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => '000000']]],
            ]);
        }
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, $tableHeaderRow);

        // Setiap $rowsPerPage baris data dimulai halaman baru. Blok header (baris 1 sampai header tabel)
        // otomatis diulang di setiap halaman karena sudah diset sebagai print titles di atas.
        if ($rowsPerPage > 0) {
            for ($breakRow = $tableHeaderRow + $rowsPerPage + 1; $breakRow <= $lastRow; $breakRow += $rowsPerPage) {
                $sheet->setBreak("A{$breakRow}", Worksheet::BREAK_ROW);
            }
        }

        $signatureRow = $lastRow + 2;
        // Match the paper form: keep the approval area under the right side.
        $tableColumnCount = $lastColumnIndex - $tableStartColumnIndex + 1;
        $signatureStart = min($lastColumnIndex - 5, $tableStartColumnIndex + (int) floor(($tableColumnCount - 1) * 0.50));
        $signatureColumns = $lastColumnIndex - $signatureStart + 1;
        $firstWidth = (int) round($signatureColumns / 3);
        $secondWidth = (int) round(($signatureColumns * 2) / 3) - $firstWidth;
        $ranges = [
            [$signatureStart, $signatureStart + $firstWidth - 1],
            [$signatureStart + $firstWidth, $signatureStart + $firstWidth + $secondWidth - 1],
            [$signatureStart + $firstWidth + $secondWidth, $lastColumnIndex],
        ];
        foreach (['APPROVED', 'CHECKED', 'ISSUED'] as $index => $label) {
            [$start, $end] = $ranges[$index];
            $startColumn = Coordinate::stringFromColumnIndex($start);
            $endColumn = Coordinate::stringFromColumnIndex(max($start, $end));
            $sheet->mergeCells("{$startColumn}{$signatureRow}:{$endColumn}{$signatureRow}");
            $sheet->mergeCells("{$startColumn}" . ($signatureRow + 1) . ":{$endColumn}" . ($signatureRow + 4));
            $sheet->setCellValue("{$startColumn}{$signatureRow}", $label);
            $sheet->getStyle("{$startColumn}{$signatureRow}:{$endColumn}" . ($signatureRow + 4))->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['rgb' => '333333']]],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ]);
            $sheet->getStyle("{$startColumn}{$signatureRow}")->getFont()->setBold(true);
        }
        $sheet->getRowDimension($signatureRow)->setRowHeight(20);
        for ($row = $signatureRow + 1; $row <= $signatureRow + 4; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(16);
        }
        $sheet->getStyle('A1:' . $lastColumn . ($signatureRow + 4))->getFont()->setName('Arial');
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setFitToPage(true)
            ->setPrintArea('A1:' . $lastColumn . ($signatureRow + 4));
        $sheet->getPageMargins()->setTop(0.35)->setBottom(0.45)->setLeft(0.25)->setRight(0.25);
        $sheet->getHeaderFooter()->setOddHeader('');
        $sheet->getHeaderFooter()->setOddFooter('&LQC Measurement Tools&RHalaman &P dari &N');
    }

    /**
     * Memangkas margin putih di sekitar logo, lalu menyimpannya ke file sementara.
     * Kalau GD tidak tersedia atau gagal, file asli dipakai apa adanya.
     */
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