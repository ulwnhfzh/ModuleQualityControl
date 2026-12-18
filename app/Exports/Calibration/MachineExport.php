<?php

namespace App\Exports\Calibration;

use App\Models\ExternalMachine;
use Carbon\Carbon;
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

class MachineExport implements FromCollection, WithHeadings, WithMapping, WithEvents, WithTitle
{
    // Warna dan nilai sesuai file acuan "Jadwal Kalibrasi Eksternal Mesin Alat Ukur".
    private const BLUE = '00B0F0';
    private const WHITE = 'FFFFFF';
    private const BLACK = '000000';
    private const TAB_COLOR = '00B050';

    // Data kontrol dokumen. Ubah di sini jika berbeda.
    private const NOMOR_DOKUMEN = 'F-QC-93';
    private const REVISI = '02';
    private const TANGGAL_TERBIT = '10 Juli 2023';
    private const HEADER_ROW = 8;
    private const HEADER_HEIGHT = 100.2;
    private const FIRST_DATA_ROW = 9;
    private const ROW_HEIGHT = 50.1;
    private const SPACER_HEIGHT = 4.9;
    private const GAP_HEIGHT = 33.0;

    private const HEADINGS = [
        'NO', 'TOOL NAME', 'MACHINE MODEL', 'CODE NUMBER', 'NUMBER SERI', 'MAKER',
        'NO MACHINE', 'RETENTION', 'START CALIBRATION', 'NEXT CALIBRATION',
        'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DES',
        'QTY (SET)',
    ];

    private const MONTH_COLUMNS = ['K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V'];

    private const COLUMN_WIDTHS = [
        'A' => 10.75, 'B' => 30.625, 'C' => 41.125,
        'D' => 32.375, 'E' => 32.375, 'F' => 32.375,
        'G' => 20.625, 'H' => 20.625,
        'I' => 36, 'J' => 36,
        'K' => 11.75, 'L' => 11.75, 'M' => 11.75, 'N' => 11.75, 'O' => 11.75, 'P' => 11.75,
        'Q' => 11.75, 'R' => 11.75, 'S' => 11.75, 'T' => 11.75, 'U' => 11.75, 'V' => 11.75,
        'W' => 11.75,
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
        return 'Kalibrasi Machine';
    }

    public function collection()
    {
        $this->data = ExternalMachine::where('tahun', $this->tahun)
            ->orderBy('tool_name', 'asc')
            ->get();

        return $this->data;
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function map($item): array
    {
        return $this->rowValues($item, ++$this->mapNo);
    }

    /** 23 nilai per baris: No, Tool Name, ..., Jan..Dec (indeks 10..21), dan Total (indeks 22). */
    private function rowValues($item, int $no): array
    {
        return [
            $no,
            strtoupper($item->tool_name),
            $item->machine_model ?? '',
            $item->code_number ?? '',
            $item->serial_number ?? '',
            $item->maker ?? '',
            $item->no_machine ?? '',
            $item->retension ?? '',
            self::formatDate($item->start_date),
            self::formatDate($item->next_date),
            (int) ($item->jan ?? 0), (int) ($item->feb ?? 0), (int) ($item->mar ?? 0),
            (int) ($item->apr ?? 0), (int) ($item->may ?? 0), (int) ($item->jun ?? 0),
            (int) ($item->jul ?? 0), (int) ($item->aug ?? 0), (int) ($item->sep ?? 0),
            (int) ($item->oct ?? 0), (int) ($item->nov ?? 0), (int) ($item->dec ?? 0),
            (int) ($item->total ?? 0),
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
                    $rows[] = $this->rowValues($item, ++$no);
                }

                self::render($sheet, $rows, $this->tahun, 'Mesin Alat Ukur', 'JADWAL KALIBRASI EKSTERNAL');
            },
        ];
    }

    /* ==========================================================
     *  LAYOUT (dibuat di dalam kelas ini, tidak memakai Export lain)
     * ========================================================== */

    /**
     * @param array<int, array> $rows  setiap baris berisi 23 nilai (lihat rowValues)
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

        $sheet->getStyle("A1:W{$printEnd}")->getFont()->setName('Calibri');
        self::setView($sheet, $printEnd);
    }

    private static function drawHeader(Worksheet $sheet, string $tahun, string $kategori, string $title): void
    {
        for ($r = 1; $r <= 4; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::ROW_HEIGHT);
        }
        $sheet->getRowDimension(5)->setRowHeight(self::SPACER_HEIGHT);
        $sheet->getRowDimension(6)->setRowHeight(self::ROW_HEIGHT);
        $sheet->getRowDimension(7)->setRowHeight(self::SPACER_HEIGHT);

        $sheet->mergeCells('A1:B4');
        $sheet->getStyle('A1:B4')->applyFromArray(['borders' => self::thinBorders()]);
        self::placeLogo($sheet);

        $sheet->mergeCells('C1:R4');
        $sheet->setCellValue('C1', strtoupper($title));
        $sheet->getStyle('C1:R4')->applyFromArray([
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
            $sheet->mergeCells("S{$row}:U{$row}");
            $sheet->mergeCells("V{$row}:W{$row}");
            $sheet->setCellValue("S{$row}", $label);
            $sheet->setCellValue("V{$row}", $value);
        }
        $sheet->getStyle('S1:W4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 20, 'color' => ['rgb' => self::BLACK]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => self::thinBorders(),
        ]);
        $sheet->getStyle('V1:W4')->getAlignment()->setWrapText(true);

        $sheet->mergeCells('A6:B6');
        $sheet->setCellValue('A6', 'PERIODE : YEAR ' . $tahun);
        $sheet->getStyle('A6')->applyFromArray([
            'font' => ['bold' => true, 'size' => 22, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells('S6:W6');
        $sheet->setCellValue('S6', 'KATEGORI: ' . strtoupper($kategori));
        $sheet->getStyle('S6')->applyFromArray([
            'font' => ['bold' => true, 'size' => 22, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    /** Header dua baris (8 dan 9) lalu data mulai baris 10. Mengembalikan nomor baris TOTAL. */
    /** Header satu baris (setinggi dua baris lama) agar bisa difilter. Data mulai baris 9. */
    private static function drawTable(Worksheet $sheet, array $rows): int
    {
        $headerRow = self::HEADER_ROW;
        $sheet->getRowDimension($headerRow)->setRowHeight(self::HEADER_HEIGHT);

        foreach (self::HEADINGS as $i => $label) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }
        $sheet->getStyle("A{$headerRow}:W{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 22, 'color' => ['rgb' => self::WHITE]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => self::thinBorders(),
        ]);

        $row = self::FIRST_DATA_ROW;
        foreach ($rows as $values) {
            $sheet->getRowDimension($row)->setRowHeight(self::ROW_HEIGHT);
            foreach ($values as $i => $value) {
                if ($i >= 22) {
                    break; // indeks 22 (Total) dihitung dengan rumus di bawah
                }
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue("{$col}{$row}", $value);
            }
            $sheet->setCellValue("W{$row}", "=SUM(K{$row}:V{$row})");
            $row++;
        }
        $lastData = $row - 1; // jika tidak ada data, sama dengan baris header

        if ($rows !== []) {
            $sheet->getStyle("A" . self::FIRST_DATA_ROW . ":W{$lastData}")->applyFromArray([
                'font' => ['size' => 20, 'color' => ['rgb' => self::BLACK]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);
            $sheet->getStyle("A" . self::FIRST_DATA_ROW . ":J{$lastData}")->getFont()->setBold(true);
            foreach (['B', 'C', 'D', 'E', 'I', 'J'] as $col) {
                $sheet->getStyle("{$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true)
                    ->setShrinkToFit(false);
            }

            // Kolom retensi (G dan H): rata tengah, boleh dua baris
            foreach (['G', 'H'] as $col) {
                $sheet->getStyle("{$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true)
                ->setShrinkToFit(false);
            }

            // Tanggal (I dan J): satu baris penuh, tidak di-wrap dan tidak diperkecil
            foreach (['I', 'J'] as $col) {
                $sheet->getStyle("{$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(false)
                ->setShrinkToFit(false);
            }
        }

        // Filter hanya di header dan data, baris TOTAL tidak ikut tersaring.
        $sheet->setAutoFilter("A{$headerRow}:W{$lastData}");

        $total = $lastData + 1;
        $sheet->getRowDimension($total)->setRowHeight(self::ROW_HEIGHT);
        $sheet->mergeCells("A{$total}:J{$total}");
        $sheet->setCellValue("A{$total}", 'TOTAL');
        foreach (self::MONTH_COLUMNS as $col) {
            $sheet->setCellValue(
                "{$col}{$total}",
                $rows === [] ? 0 : "=SUM({$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData})"
            );
        }
        $sheet->setCellValue("W{$total}", "=SUM(K{$total}:V{$total})");

        $sheet->getStyle("A{$total}:W{$total}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 20, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => self::thinBorders(),
        ]);

        return $total;
    }

    /** Blok APPROVED / CHECKED / ISSUED di kolom O sampai W. Mengembalikan baris terakhir area cetak. */
    private static function drawSignature(Worksheet $sheet, int $total): int
    {
        $sheet->getRowDimension($total + 1)->setRowHeight(self::GAP_HEIGHT);
        for ($r = $total + 2; $r <= $total + 5; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::ROW_HEIGHT);
        }

        $issued = $total + 6;
        $labels = $total + 7;
        $boxStart = $total + 8;
        $boxEnd = $total + 9;

        for ($r = $issued; $r <= $boxEnd; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(self::ROW_HEIGHT);
        }

        $sheet->mergeCells("T{$issued}:W{$issued}");
        $sheet->setCellValue("T{$issued}", 'Issued date: ' . date('d.m.Y'));
        $sheet->getStyle("T{$issued}:W{$issued}")->applyFromArray([
            'font' => ['size' => 20, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
        ]);

        foreach ([['O', 'Q', 'APPROVED'], ['R', 'T', 'CHECKED'], ['U', 'W', 'ISSUED']] as [$start, $end, $label]) {
            $sheet->mergeCells("{$start}{$labels}:{$end}{$labels}");
            $sheet->setCellValue("{$start}{$labels}", $label);
            $sheet->getStyle("{$start}{$labels}:{$end}{$labels}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 22, 'color' => ['rgb' => self::BLACK]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);

            $sheet->mergeCells("{$start}{$boxStart}:{$end}{$boxEnd}");
            $sheet->getStyle("{$start}{$boxStart}:{$end}{$boxEnd}")->applyFromArray([
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => self::thinBorders(),
            ]);
        }

        return $boxEnd;
    }

    /** Dibuka dalam Page Break Preview, sehingga area di luar area cetak tampil abu-abu. */
    private static function setView(Worksheet $sheet, int $printEnd): void
    {
        $view = $sheet->getSheetView();
        $view->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $view->setZoomScale(75);
        $view->setZoomScaleNormal(100);

        $sheet->getTabColor()->setRGB(self::TAB_COLOR);

        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(false)
            ->setScale(30)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:W{$printEnd}");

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
        $boxHeightPx = (int) round(4 * self::ROW_HEIGHT * 96 / 72);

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

    private static function formatDate($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        try {
            return Carbon::parse($value)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            return (string) $value;
        }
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