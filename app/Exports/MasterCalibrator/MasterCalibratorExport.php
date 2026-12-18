<?php

namespace App\Exports\MasterCalibrator;

use App\Models\MasterCalibrator;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MasterCalibratorExport implements FromCollection, WithEvents, WithHeadings, WithMapping, WithTitle
{
    // Warna dan nilai sesuai file acuan "Jadwal Kalibrasi Eksternal Master Kalibrator".
    private const BLUE = '00B0F0';
    private const WHITE = 'FFFFFF';
    private const BLACK = '000000';
    private const TAB_COLOR = 'FFFF00';

    // Data kontrol dokumen. Ubah di sini jika berbeda.
    private const NOMOR_DOKUMEN = 'F-QC-93';
    private const REVISI = '02';
    private const TANGGAL_TERBIT = '10 Juli 2023';

    private const HEADER_ROW = 7;
    private const FIRST_DATA_ROW = 8;
    private const TOP_ROW_HEIGHT = 30.0;
    private const HEADER_HEIGHT = 42.9;
    private const ROW_HEIGHT = 39.9;
    private const GAP_HEIGHT = 180.0;

    private const HEADINGS = [
        'NO', 'TOOL NAME', 'RETENTION CALIBRATION', 'START CALIBRATION', 'NEXT CALIBRATION',
        'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC',
        'QTY (SET)',
    ];

    private const MONTH_COLUMNS = ['F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q'];

    private const COLUMN_WIDTHS = [
        'A' => 5.699, 'B' => 30.598, 'C' => 20.598, 'D' => 20.598, 'E' => 20.598,
        'F' => 9.699, 'G' => 9.699, 'H' => 9.699, 'I' => 9.699, 'J' => 9.699, 'K' => 9.699,
        'L' => 9.699, 'M' => 9.699, 'N' => 9.699, 'O' => 9.699, 'P' => 9.699, 'Q' => 9.699,
        'R' => 9.699,
    ];

    private $data;

    public function __construct(private int $year)
    {
        $this->year = $year;
    }

    public function title(): string
    {
        return 'Master Kalibrator';
    }

    public function collection()
    {
        $this->data = MasterCalibrator::where('tahun', $this->year)
            ->orderByRaw('CASE WHEN sort_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $this->data;
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function map($item): array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();

                $rows = [];
                $no = 0;
                foreach ($this->data as $item) {
                    $rows[] = [
                        ++$no,
                        strtoupper((string) $item->tool_name),
                        $item->retention_calibration,
                        $item->start_calibration,
                        $item->next_calibration,
                        (int) $item->jan, (int) $item->feb, (int) $item->mar, (int) $item->apr,
                        (int) $item->may, (int) $item->jun, (int) $item->jul, (int) $item->aug,
                        (int) $item->sep, (int) $item->oct, (int) $item->nov, (int) $item->dec,
                    ];
                }

                self::render($sheet, $rows, $this->year, 'Master Calibrator', 'JADWAL KALIBRASI EKSTERNAL');
            },
        ];
    }

    /* ==========================================================
     *  LAYOUT (dibuat di dalam kelas ini, tidak memakai Export lain)
     * ========================================================== */

    /**
     * @param array<int, array> $rows  setiap baris berisi 17 nilai: No, Tool, Retention, Start, Next, Jan..Dec
     */
    private static function render(Worksheet $sheet, array $rows, int $year, string $kategori, string $title): void
    {
        $sheet->removeRow(1, max(1, $sheet->getHighestRow()));

        foreach (self::COLUMN_WIDTHS as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        self::drawHeader($sheet, $year, $kategori, $title);
        $total = self::drawTable($sheet, $rows);
        $printEnd = self::drawSignature($sheet, $total);

        $sheet->getStyle("A1:R{$printEnd}")->getFont()->setName('Calibri');
        self::setView($sheet, $printEnd);
    }

    private static function drawHeader(Worksheet $sheet, int $year, string $kategori, string $title): void
    {
        for ($r = 1; $r <= 5; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::TOP_ROW_HEIGHT);
        }
        $sheet->getRowDimension(6)->setRowHeight(3.9);

        $sheet->mergeCells('A1:B4');
        $sheet->getStyle('A1:B4')->applyFromArray(['borders' => self::thinBorders()]);
        self::placeLogo($sheet);

        $sheet->mergeCells('C1:M4');
        $sheet->setCellValue('C1', strtoupper($title));
        $sheet->getStyle('C1:M4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 48, 'color' => ['rgb' => self::BLACK]],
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
            $sheet->mergeCells("N{$row}:P{$row}");
            $sheet->mergeCells("Q{$row}:R{$row}");
            $sheet->setCellValue("N{$row}", $label);
            $sheet->setCellValue("Q{$row}", $value);
        }
        $sheet->getStyle('N1:R4')->applyFromArray([
            'font' => ['size' => 16, 'color' => ['rgb' => self::BLACK]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => self::thinBorders(),
        ]);
        // Nilai di Q:R boleh turun dua baris (contoh: "Otomatis saat dicetak")
        $sheet->getStyle('Q1:R4')->getAlignment()->setWrapText(true);
        // Baris 1 dibuat lebih tinggi agar dua baris teks muat
        $sheet->getRowDimension(1)->setRowHeight(42.0);

        $sheet->mergeCells('A5:B5');
        $sheet->setCellValue('A5', 'PERIODE : YEAR ' . $year);
        $sheet->getStyle('A5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells('N5:R5');
        $sheet->setCellValue('N5', 'KATEGORI: ' . strtoupper($kategori));
        $sheet->getStyle('N5:R5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    /** Header baris 7, data mulai baris 8, lalu baris TOTAL. Mengembalikan nomor baris TOTAL. */
    private static function drawTable(Worksheet $sheet, array $rows): int
    {
        $headerRow = self::HEADER_ROW;
        $sheet->getRowDimension($headerRow)->setRowHeight(self::HEADER_HEIGHT);

        foreach (self::HEADINGS as $i => $label) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }
        $sheet->getStyle("A{$headerRow}:R{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => self::WHITE]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => self::thinBorders(),
        ]);
        $sheet->getStyle("A{$headerRow}")->getAlignment()->setWrapText(false)->setShrinkToFit(true);

        $row = self::FIRST_DATA_ROW;
        foreach ($rows as $values) {
            $sheet->getRowDimension($row)->setRowHeight(self::ROW_HEIGHT);
            foreach ($values as $i => $value) {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue("{$col}{$row}", $value);
            }
            $sheet->setCellValue("R{$row}", "=SUM(F{$row}:Q{$row})");
            $row++;
        }
        $lastData = $row - 1; // jika tidak ada data, sama dengan baris header

        if ($rows !== []) {
            $first = self::FIRST_DATA_ROW;
            $sheet->getStyle("A{$first}:R{$lastData}")->applyFromArray([
                'font' => ['size' => 16, 'color' => ['rgb' => self::BLACK]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);
            $sheet->getStyle("B{$first}:B{$lastData}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setWrapText(true);
        }

        $total = $lastData + 1;
        $sheet->getRowDimension($total)->setRowHeight(self::ROW_HEIGHT);
        $sheet->mergeCells("A{$total}:E{$total}");
        $sheet->setCellValue("A{$total}", 'TOTAL');
        foreach (array_merge(self::MONTH_COLUMNS, ['R']) as $col) {
            $sheet->setCellValue(
                "{$col}{$total}",
                $rows === [] ? 0 : "=SUM({$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData})"
            );
        }
        $sheet->getStyle("A{$total}:R{$total}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => self::thinBorders(),
        ]);

        return $total;
    }

    /** Blok APPROVED / CHECKED / ISSUED di kolom J sampai R. Mengembalikan baris terakhir area cetak. */
    private static function drawSignature(Worksheet $sheet, int $total): int
    {
        $sheet->getRowDimension($total + 1)->setRowHeight(self::GAP_HEIGHT);

        $issued = $total + 2;
        $labels = $total + 3;
        $boxStart = $total + 4;
        $boxEnd = $total + 6;
        $sheet->getRowDimension($issued)->setRowHeight(self::ROW_HEIGHT);
        $sheet->getRowDimension($labels)->setRowHeight(self::ROW_HEIGHT);
        for ($r = $boxStart; $r <= $boxEnd; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::ROW_HEIGHT);
        }
        $sheet->getRowDimension($boxEnd + 1)->setRowHeight(3.0);
        $printEnd = $boxEnd + 2;
        $sheet->getRowDimension($printEnd)->setRowHeight(24.0);

        $sheet->mergeCells("O{$issued}:R{$issued}");
        $sheet->setCellValue("O{$issued}", 'Issued date : ' . date('d.m.Y'));
        $sheet->getStyle("O{$issued}:R{$issued}")->applyFromArray([
            'font' => ['size' => 14, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
        ]);

        foreach ([['J', 'L', 'APPROVED'], ['M', 'O', 'CHECKED'], ['P', 'R', 'ISSUED']] as [$start, $end, $label]) {
            $sheet->mergeCells("{$start}{$labels}:{$end}{$labels}");
            $sheet->setCellValue("{$start}{$labels}", $label);
            $sheet->getStyle("{$start}{$labels}:{$end}{$labels}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => self::BLACK]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);

            $sheet->mergeCells("{$start}{$boxStart}:{$end}{$boxEnd}");
            $sheet->getStyle("{$start}{$boxStart}:{$end}{$boxEnd}")->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);
        }

        return $printEnd;
    }

    /** Dibuka dalam Page Break Preview, sehingga area di luar area cetak tampil abu-abu. */
    private static function setView(Worksheet $sheet, int $printEnd): void
    {
        $view = $sheet->getSheetView();
        $view->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $view->setZoomScale(70);
        $view->setZoomScaleNormal(70);

        $sheet->getTabColor()->setRGB(self::TAB_COLOR);

        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(false)
            ->setScale(58)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:R{$printEnd}");

        $sheet->getPageMargins()
            ->setTop(0.19685039370078741)->setBottom(0)
            ->setLeft(0)->setRight(0)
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
        $boxHeightPx = (int) round(4 * self::TOP_ROW_HEIGHT * 96 / 72);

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