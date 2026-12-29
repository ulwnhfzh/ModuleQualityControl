<?php

namespace App\Exports\ExternalCalibration;

use App\Models\ExternalCalibrationListUp;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/* =====================================================================
 *  BAGIAN A: EXPORT UTAMA (satu workbook, satu sheet per TOOL NAME)
 * ===================================================================== */

class ExternalCalibrationListUpExport implements WithMultipleSheets
{
    public function __construct(private readonly int $year) {}

    public function sheets(): array
    {
        $grouped = ExternalCalibrationListUp::where('tahun', $this->year)
            ->whereNotNull('tool_name')
            ->where('tool_name', '<>', '')
            ->orderBy('tool_name')
            ->orderBy('registration_number')
            ->orderBy('id')
            ->get()
            ->groupBy('tool_name');

        // Tidak ada data: tetap buat satu sheet kosong agar file tetap bisa diunduh
        if ($grouped->isEmpty()) {
            return [new ExternalCalibrationToolSheet('EXTERNAL CALIBRATION', collect(), $this->year)];
        }

        $usedTitles = [];
        $sheets = [];

        foreach ($grouped as $toolName => $items) {
            $title = ExternalCalibrationToolSheet::makeTitle((string) $toolName, $usedTitles);
            $sheets[] = new ExternalCalibrationToolSheet($title, $items, $this->year);
        }

        return $sheets;
    }
}

/* =====================================================================
 *  BAGIAN B: TAMPILAN SATU SHEET (satu TOOL NAME)
 *
 *  Susunan:
 *   1. Konstanta (warna, tinggi baris, lebar kolom, ukuran font)
 *   2. Penamaan sheet (makeTitle)
 *   3. Pengambilan data (buildRows)
 *   4. Penggambaran sheet (render, drawTitle, drawHeader, drawRows)
 *   5. Tampilan dan cetak (applyView)
 *   6. Helper (estimateRowHeight, formatDate, thinBorders)
 * ===================================================================== */

class ExternalCalibrationToolSheet implements FromArray, WithEvents, WithTitle
{
    /* ---------- 1. KONSTANTA ---------- */

    private const BLACK = '000000';
    private const BLUE_LINK = '0000FF';
    private const TAB_COLOR = 'FFCC00';

    private const FIRST_DATA_ROW = 5;
    private const TITLE_ROW_HEIGHT = 30.0;
    private const HEADER_ROW_HEIGHT = 45.0;
    private const MIN_DATA_ROW_HEIGHT = 45.0;

    private const DATA_FONT_SIZE = 16;
    private const NOTE_FONT_SIZE = 12;

    private const COLUMN_WIDTHS = [
        'A' => 5.74, 'B' => 31.25, 'C' => 30.74, 'D' => 20.74, 'E' => 22.37, 'F' => 10.74,
        'G' => 24.49, 'H' => 24.75, 'I' => 10.74, 'J' => 20.74, 'K' => 50.00,
    ];

    /** Kolom yang teksnya boleh turun ke baris berikutnya (rata kiri). */
    private const WRAP_COLUMNS = ['B', 'C', 'E', 'K'];

    public function __construct(
        private readonly string $title,
        private readonly Collection $items,
        private readonly int $year,
    ) {}

    /* ---------- 2. PENAMAAN SHEET ---------- */

    /**
     * Nama sheet: maks. 31 karakter, tanpa \ / ? * [ ] :, dan unik (tanpa membedakan huruf besar/kecil).
     */
    public static function makeTitle(string $name, array &$usedTitles): string
    {
        $base = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name), " '");
        $base = mb_substr($base !== '' ? $base : 'TOOL', 0, 31);

        $title = $base;
        $counter = 2;
        while (in_array(mb_strtoupper($title), $usedTitles, true)) {
            $suffix = ' ' . $counter++;
            $title = mb_substr($base, 0, 31 - mb_strlen($suffix)) . $suffix;
        }

        $usedTitles[] = mb_strtoupper($title);

        return $title;
    }

    public function title(): string
    {
        return $this->title;
    }

    /* ---------- 3. PENGAMBILAN DATA ---------- */

    public function array(): array
    {
        return []; // Isi sheet digambar di registerEvents()
    }

    /** @return array<int, array> setiap baris berisi 11 nilai (kolom A sampai K) */
    private function buildRows(): array
    {
        $rows = [];
        $no = 0;

        foreach ($this->items as $item) {
            $rows[] = [
                ++$no,
                (string) $item->tool_name,
                (string) ($item->specification ?? ''),
                (string) ($item->serial_number ?? ''),
                (string) ($item->registration_number ?? ''),
                (string) ($item->shop ?? ''),
                self::formatDate($item->calibration_date),
                self::formatDate($item->next_calibration_date),
                (string) ($item->jgm ?? ''),
                self::calibrationNumber($item),
                (string) ($item->note ?? ''),
            ];
        }

        return $rows;
    }

    /* ---------- 4. PENGGAMBARAN SHEET ---------- */

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $this->render($event->sheet->getDelegate());
            },
        ];
    }

    private function render(Worksheet $sheet): void
    {
        $rows = $this->buildRows();
        $lastRow = max(4, self::FIRST_DATA_ROW + count($rows) - 1);

        foreach (self::COLUMN_WIDTHS as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $this->drawTitle($sheet);
        $this->drawHeader($sheet);
        $this->drawRows($sheet, $rows);

        $sheet->getStyle("A1:K{$lastRow}")->getFont()->setName('Calibri');
        $this->applyView($sheet, $lastRow);
    }

    /** Judul dua baris: LIST UP EXTERNAL CALIBRATION dan nama perusahaan. */
    private function drawTitle(Worksheet $sheet): void
    {
        $sheet->getRowDimension(1)->setRowHeight(self::TITLE_ROW_HEIGHT);
        $sheet->getRowDimension(2)->setRowHeight(self::TITLE_ROW_HEIGHT);

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'LIST UP EXTERNAL CALIBRATION');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 26, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue('A2', 'PT HAMATETSU INDONESIA');
        $sheet->getStyle('A2:K2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 26, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
        ]);
    }

    /** Header dua baris: kolom biasa digabung vertikal, kolom tanggal dan lainnya di bawah "YEAR". */
    private function drawHeader(Worksheet $sheet): void
    {
        $sheet->getRowDimension(3)->setRowHeight(self::HEADER_ROW_HEIGHT);
        $sheet->getRowDimension(4)->setRowHeight(self::HEADER_ROW_HEIGHT);

        $singleColumns = [
            'A' => 'NO', 'B' => 'TOOL NAME', 'C' => 'SPECIFICATION', 'D' => 'NUMBER SERI',
            'E' => 'NUMBER REGISTRATION', 'F' => 'SHOP', 'K' => 'NOTE',
        ];
        foreach ($singleColumns as $col => $label) {
            $sheet->mergeCells("{$col}3:{$col}4");
            $sheet->setCellValue("{$col}3", $label);
        }

        $sheet->mergeCells('G3:J3');
        $sheet->setCellValue('G3', 'YEAR ' . $this->year);
        $sheet->setCellValue('G4', 'CALIBRATION DATE');
        $sheet->setCellValue('H4', 'NEXT CALIBRATION DATE');
        $sheet->setCellValue('I4', 'JGM');
        $sheet->setCellValue('J4', 'NUMBER KALIBRASI');

        $sheet->getStyle('A3:K4')->applyFromArray([
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => self::thinBorders(),
        ]);

        $sheet->getStyle('A3:A4')->getAlignment()->setWrapText(false)->setShrinkToFit(true);
    }

    /** Isi tabel mulai baris FIRST_DATA_ROW. Tinggi tiap baris menyesuaikan panjang teks. */
    private function drawRows(Worksheet $sheet, array $rows): void
    {
        $row = self::FIRST_DATA_ROW;

        foreach ($rows as $values) {
            $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($values));
            foreach ($values as $i => $value) {
                $col = Coordinate::stringFromColumnIndex($i + 1);
                $sheet->setCellValue("{$col}{$row}", $value);
            }
            $row++;
        }

        if ($rows === []) {
            return;
        }

        $lastData = $row - 1;

        $sheet->getStyle('A' . self::FIRST_DATA_ROW . ":K{$lastData}")->applyFromArray([
            'font' => ['size' => self::DATA_FONT_SIZE, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => self::thinBorders(),
        ]);

        // Kolom teks panjang: rata kiri dan boleh turun baris
        foreach (self::WRAP_COLUMNS as $col) {
            $sheet->getStyle("{$col}" . self::FIRST_DATA_ROW . ":{$col}{$lastData}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
        }

        // Catatan dibuat sedikit lebih kecil agar lebih banyak teks muat
        $sheet->getStyle("K" . self::FIRST_DATA_ROW . ":K{$lastData}")->getFont()->setSize(self::NOTE_FONT_SIZE);

        // Hanya nomor yang memiliki scan dan nilai sertifikat yang tampil seperti tautan.
        foreach ($this->items as $index => $item) {
            if (self::calibrationNumber($item) === '') {
                continue;
            }
            $linkRow = self::FIRST_DATA_ROW + $index;
            $sheet->getCell("J{$linkRow}")->getHyperlink()
                ->setUrl($item->scan_url)
                ->setTooltip('Buka scan sertifikat kalibrasi');
            $sheet->getStyle("J{$linkRow}")->applyFromArray([
                'font' => ['color' => ['rgb' => self::BLUE_LINK], 'underline' => true],
            ]);
        }
    }

    /* ---------- 5. TAMPILAN DAN CETAK ---------- */

    /** Dibuka dalam Page Break Preview: area di luar print area tampil abu-abu. */
    private function applyView(Worksheet $sheet, int $lastRow): void
    {
        $view = $sheet->getSheetView();
        $view->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $view->setZoomScale(50);
        $view->setZoomScaleNormal(100);

        $sheet->getTabColor()->setRGB(self::TAB_COLOR);

        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(false)
            ->setScale(52)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:K{$lastRow}");

        $sheet->getPageMargins()
            ->setTop(0.39375)->setBottom(0)
            ->setLeft(0)->setRight(0)
            ->setHeader(0.511811023622047)->setFooter(0);
    }

    /* ---------- 6. HELPER ---------- */

    /**
     * Perkiraan tinggi baris dari jumlah baris teks di kolom yang boleh wrap.
     * Jika teks makin panjang, tinggi baris ikut bertambah.
     */
    private function estimateRowHeight(array $values): float
    {
        $height = self::MIN_DATA_ROW_HEIGHT;

        foreach (self::WRAP_COLUMNS as $col) {
            $index = Coordinate::columnIndexFromString($col) - 1;
            $text = str_replace(["\r\n", "\r"], "\n", (string) ($values[$index] ?? ''));
            $fontSize = $col === 'K' ? self::NOTE_FONT_SIZE : self::DATA_FONT_SIZE;

            // Lebar kolom diukur dalam karakter font 11 pt, jadi disesuaikan dengan ukuran font sel
            $charsPerLine = max(1, (int) floor(self::COLUMN_WIDTHS[$col] * 11 / $fontSize));

            $lines = 0;
            foreach (explode("\n", $text) as $segment) {
                $lines += max(1, (int) ceil(mb_strlen($segment) / $charsPerLine));
            }

            $height = max($height, $lines * $fontSize * 1.4 + 6);
        }

        return $height;
    }

    private static function formatDate($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        try {
            return Carbon::parse($value)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    private static function calibrationNumber(ExternalCalibrationListUp $item): string
    {
        $number = trim((string) ($item->calibration_number ?? ''));

        if (!$item->scan_path || $number === '' || $number === '0') {
            return '';
        }

        return $number;
    }

    private static function thinBorders(): array
    {
        return ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]];
    }
}
