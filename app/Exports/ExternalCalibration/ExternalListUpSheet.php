<?php

namespace App\Exports\ExternalCalibration;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export satu sheet dengan tampilan seperti Excel "LIST UP KALIBRASI EKSTERNAL":
 * judul 2 baris, header 2 baris (kelompok "YEAR xxxx"), garis tabel hitam, angka NO hitam,
 * baris sudah-dikalibrasi berwarna hijau, nomor sertifikat biru bergaris bawah,
 * dan area di luar tabel abu-abu (Page Break Preview).
 *
 * Dipakai oleh: Machine Alat Ukur, Master Kalibrator, dan Kalibrasi Internal.
 */
class ExternalListUpSheet implements FromArray, WithEvents, WithTitle
{
    /* ---------- 1. KONSTANTA (ubah warna / ukuran di sini) ---------- */

    private const BLACK = '000000';
    private const BLUE_LINK = '0000FF';
    private const GREEN = '00B050';      // warna baris hijau (sudah dikalibrasi)
    private const TAB_COLOR = 'FFCC00';  // warna tab default

    private const FIRST_DATA_ROW = 5;
    private const TITLE_ROW_HEIGHT = 30.0;
    private const HEADER_ROW_HEIGHT = 45.0;
    private const MIN_DATA_ROW_HEIGHT = 45.0;

    private const DATA_FONT_SIZE = 16;
    private const NOTE_FONT_SIZE = 12;
    private const HEADER_CHAR_WIDTH = 2.1;  // perkiraan lebar 1 huruf kapital tebal 18pt, dalam satuan lebar kolom

    /** @var array<int, array<string, mixed>> semua kolom, termasuk NO di paling kiri */
    private array $columns;

    /**
     * @param array<int, array<string, mixed>> $columns kolom setelah NO. Kunci: field, label, width,
     *        year (di bawah "YEAR"), wrap (teks boleh turun baris), date, link (biru bergaris bawah), note (font kecil)
     * @param string|null $tabColor warna tab sheet (RGB tanpa #), null = tanpa warna tab
     * @param bool $greenCalibrated true = baris yang sudah punya tanggal kalibrasi diberi warna hijau
     * @param string $subtitle teks baris kedua judul, mis. nama perusahaan
     */
    public function __construct(
        private readonly string $sheetTitle,
        private readonly string $heading,
        array $columns,
        private readonly Collection $items,
        private readonly int $year,
        private readonly ?string $tabColor = self::TAB_COLOR,
        private readonly bool $greenCalibrated = true,
        private readonly string $subtitle = 'PT HAMATETSU INDONESIA',
    ) {
        $this->columns = array_merge([['field' => null, 'label' => 'NO', 'width' => 5.74]], $columns);
    }

    /* ---------- 2. DEFINISI KOLOM PER JENIS ---------- */

    /** Machine Alat Ukur. Nama sheet "MESIN ALAT UKUR" agar file hasil export bisa di-import ulang. */
    public static function machine(int $year, Collection $items): self
    {
        return new self('MESIN ALAT UKUR', 'PT HAMATETSU INDONESIA', [
            ['field' => 'tool_name', 'label' => 'TOOL NAME', 'width' => 24, 'wrap' => true],
            ['field' => 'machine_model', 'label' => 'MACHINE MODEL', 'width' => 30, 'wrap' => true],
            ['field' => 'code_number', 'label' => 'CODE NUMBER', 'width' => 18],
            ['field' => 'serial_number', 'label' => 'NUMBER SERI', 'width' => 22],
            ['field' => 'machine_number', 'label' => 'NUMBER MACHINE', 'width' => 16],
            ['field' => 'shop', 'label' => 'SHOP', 'width' => 12],
            ['field' => 'calibration_date', 'label' => 'CALIBRATION DATE', 'width' => 24, 'year' => true, 'date' => true],
            ['field' => 'next_calibration_date', 'label' => 'NEXT CALIBRATION DATE', 'width' => 24, 'year' => true, 'date' => true],
            ['field' => 'jgm', 'label' => 'JGM', 'width' => 10, 'year' => true],
            ['field' => 'certificate_number', 'label' => 'NUMBER SERTIFIKAT', 'width' => 22, 'year' => true, 'link' => true],
            ['field' => 'note', 'label' => 'NOTE', 'width' => 40, 'wrap' => true, 'note' => true],
        ], $items, $year);
    }

    /** Master Kalibrator. Nama sheet sengaja BUKAN "MASTER CALIBRATOR" supaya import memakai pembaca tabel. */
    public static function master(int $year, Collection $items): self
    {
        return new self('LIST UP MASTER KALIBRATOR', 'LIST UP MASTER KALIBRATOR', [
            ['field' => 'tool_name', 'label' => 'TOOL NAME', 'width' => 31.25, 'wrap' => true],
            ['field' => 'specification', 'label' => 'SPECIFICATION', 'width' => 30.74, 'wrap' => true],
            ['field' => 'serial_number', 'label' => 'NUMBER SERI', 'width' => 20.74],
            ['field' => 'registration_number', 'label' => 'NUMBER REGISTRATION', 'width' => 22.37, 'wrap' => true],
            ['field' => 'shop', 'label' => 'SHOP', 'width' => 10.74],
            ['field' => 'calibration_date', 'label' => 'CALIBRATION DATE', 'width' => 24.49, 'year' => true, 'date' => true],
            ['field' => 'next_calibration_date', 'label' => 'NEXT CALIBRATION DATE', 'width' => 24.75, 'year' => true, 'date' => true],
            ['field' => 'jgm', 'label' => 'JGM', 'width' => 10.74, 'year' => true],
            ['field' => 'calibration_number', 'label' => 'NUMBER KALIBRASI', 'width' => 20.74, 'year' => true, 'link' => true],
            ['field' => 'note', 'label' => 'NOTE', 'width' => 50, 'wrap' => true, 'note' => true],
        ], $items, $year);
    }

    /**
     * Kalibrasi Internal. Dipakai untuk HAMATETSU (per alat) dan NISSHO GIKEN (satu sheet).
     */
    public static function internal(
        string $sheetTitle,
        int $year,
        Collection $items,
        string $heading = 'LIST UP KALIBRASI INTERNAL',
        string $subtitle = 'PT HAMATETSU INDONESIA',
        ?string $tabColor = '7030A0',
    ): self {
        return new self($sheetTitle, $heading, [
            ['field' => 'tool_name', 'label' => 'TOOL NAME', 'width' => 28, 'wrap' => true],
            ['field' => 'tool_type', 'label' => 'TYPE', 'width' => 14, 'wrap' => true],
            ['field' => 'specification', 'label' => 'SPECIFICATION', 'width' => 24, 'wrap' => true],
            ['field' => 'serial_number', 'label' => 'NUMBER SERI', 'width' => 20],
            ['field' => 'registration_number', 'label' => 'NUMBER REGISTRATION', 'width' => 22, 'wrap' => true],
            ['field' => 'shop', 'label' => 'SHOP', 'width' => 12],
            ['field' => 'calibration_date', 'label' => 'CALIBRATION DATE', 'width' => 24, 'year' => true, 'date' => true],
            ['field' => 'next_calibration_date', 'label' => 'NEXT CALIBRATION DATE', 'width' => 24, 'year' => true, 'date' => true],
            ['field' => 'jgm', 'label' => 'JGM', 'width' => 10, 'year' => true],
            ['field' => 'note', 'label' => 'NOTE', 'width' => 36, 'wrap' => true, 'note' => true],
        ], $items, $year, $tabColor, false, $subtitle);
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    /* ---------- 3. DATA ---------- */

    public function array(): array
    {
        return []; // Isi sheet digambar di registerEvents()
    }

    /** @return array<int, array> satu baris per item, urut sesuai $this->columns */
    private function buildRows(): array
    {
        $rows = [];
        $no = 0;

        foreach ($this->items as $item) {
            $row = [];
            foreach ($this->columns as $col) {
                if ($col['field'] === null) {
                    $row[] = ++$no;
                    continue;
                }
                $value = $item->{$col['field']} ?? null;
                if (!empty($col['link'])) {
                    $value = trim((string) ($value ?? ''));
                    if (!$item->scan_path || $value === '' || $value === '0') {
                        $value = '';
                    }
                }
                $row[] = !empty($col['date']) ? self::formatDate($value) : (string) ($value ?? '');
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /** Baris hijau = item yang sudah punya tanggal kalibrasi. Ubah aturannya di sini. */
    private function greenFlags(): array
    {
        if (! $this->greenCalibrated) {
            return [];
        }

        return $this->items->map(fn ($item) => $item->calibration_date !== null)->values()->all();
    }

    /* ---------- 4. PENGGAMBARAN ---------- */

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
        $last = Coordinate::stringFromColumnIndex(count($this->columns));
        $lastRow = max(4, self::FIRST_DATA_ROW + count($rows) - 1);

        foreach ($this->columns as $i => $col) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i + 1))->setWidth($this->columnWidth($col));
        }

        $this->drawTitle($sheet, $last);
        $this->drawHeader($sheet, $last);
        $this->drawRows($sheet, $rows, $last);

        $sheet->getStyle("A1:{$last}{$lastRow}")->getFont()->setName('Calibri');
        $this->applyView($sheet, $last, $lastRow);
    }

    private function drawTitle(Worksheet $sheet, string $last): void
    {
        $sheet->getRowDimension(1)->setRowHeight(self::TITLE_ROW_HEIGHT);
        $sheet->getRowDimension(2)->setRowHeight(self::TITLE_ROW_HEIGHT);

        $sheet->mergeCells("A1:{$last}1");
        $sheet->setCellValue('A1', $this->heading);
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 26, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $sheet->mergeCells("A2:{$last}2");
        $sheet->setCellValue('A2', $this->subtitle);
        $sheet->getStyle("A2:{$last}2")->applyFromArray([
            'font' => ['bold' => true, 'size' => 26, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
        ]);
    }

    /** Header 2 baris: kolom biasa digabung vertikal, kolom "year" berada di bawah judul "YEAR xxxx". */
    private function drawHeader(Worksheet $sheet, string $last): void
    {
        $sheet->getRowDimension(3)->setRowHeight(self::HEADER_ROW_HEIGHT);
        $sheet->getRowDimension(4)->setRowHeight(self::HEADER_ROW_HEIGHT);

        $yearIdx = [];
        foreach ($this->columns as $i => $col) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            if (!empty($col['year'])) {
                $yearIdx[] = $i + 1;
                $sheet->setCellValue("{$letter}4", $col['label']);
                continue;
            }
            $sheet->mergeCells("{$letter}3:{$letter}4");
            $sheet->setCellValue("{$letter}3", $col['label']);
        }

        if ($yearIdx) {
            $from = Coordinate::stringFromColumnIndex(min($yearIdx));
            $to = Coordinate::stringFromColumnIndex(max($yearIdx));
            $sheet->mergeCells("{$from}3:{$to}3");
            $sheet->setCellValue("{$from}3", 'YEAR ' . $this->year);
        }

        $sheet->getStyle("A3:{$last}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => self::thinBorders(),
        ]);

        // Header "NO" tidak boleh turun baris (N / O): satu baris, mengecil otomatis jika kolom menyempit.
        $sheet->getStyle('A3:A4')->getAlignment()->setWrapText(false)->setShrinkToFit(true);
    }

    private function drawRows(Worksheet $sheet, array $rows, string $last): void
    {
        $row = self::FIRST_DATA_ROW;

        foreach ($rows as $values) {
            $sheet->getRowDimension($row)->setRowHeight($this->estimateRowHeight($values));
            foreach ($values as $i => $value) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($i + 1) . $row, $value);
            }
            $row++;
        }

        if ($rows === []) {
            return;
        }

        $first = self::FIRST_DATA_ROW;
        $lastData = $row - 1;

        // Dasar: semua teks HITAM (termasuk angka NO), rata tengah, garis hitam
        $sheet->getStyle("A{$first}:{$last}{$lastData}")->applyFromArray([
            'font' => ['size' => self::DATA_FONT_SIZE, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => self::thinBorders(),
        ]);

        foreach ($this->columns as $i => $col) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);
            $range = "{$letter}{$first}:{$letter}{$lastData}";

            if (!empty($col['wrap'])) {
                $sheet->getStyle($range)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
            }
            if (!empty($col['note'])) {
                $sheet->getStyle($range)->getFont()->setSize(self::NOTE_FONT_SIZE);
            }
            if (!empty($col['link'])) {
                foreach ($this->items as $index => $item) {
                    $value = trim((string) ($item->{$col['field']} ?? ''));
                    if (!$item->scan_path || $value === '' || $value === '0') {
                        continue;
                    }
                    $linkRow = $first + $index;
                    $cell = $sheet->getCell("{$letter}{$linkRow}");
                    $cell->getHyperlink()->setUrl($item->scan_url)->setTooltip('Buka scan sertifikat');
                    $sheet->getStyle("{$letter}{$linkRow}")->applyFromArray([
                        'font' => ['color' => ['rgb' => self::BLUE_LINK], 'underline' => true],
                    ]);
                }
            }
        }

        // Baris hijau (sudah dikalibrasi), hanya jika diaktifkan
        foreach ($this->greenFlags() as $index => $isGreen) {
            if (!$isGreen) {
                continue;
            }
            $r = $first + $index;
            $sheet->getStyle("A{$r}:{$last}{$r}")->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB(self::GREEN);
        }
    }

    /* ---------- 5. TAMPILAN DAN CETAK ---------- */

    /** Dibuka dalam Page Break Preview: area di luar print area tampil abu-abu. */
    private function applyView(Worksheet $sheet, string $last, int $lastRow): void
    {
        $view = $sheet->getSheetView();
        $view->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
        $view->setZoomScale(50);
        $view->setZoomScaleNormal(100);

        if ($this->tabColor !== null) {
            $sheet->getTabColor()->setRGB($this->tabColor);
        }

        $sheet->getPageSetup()
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setPrintArea("A1:{$last}{$lastRow}");

        $sheet->getPageMargins()
            ->setTop(0.39375)->setBottom(0)
            ->setLeft(0)->setRight(0)
            ->setHeader(0.511811023622047)->setFooter(0);
    }

    /* ---------- 6. HELPER ---------- */

    /**
     * Lebar kolom minimal cukup untuk kata terpanjang di header (huruf tebal 18pt),
     * supaya kata seperti REGISTRATION tidak terpotong menjadi REGISTRATIO / N.
     */
    private function columnWidth(array $col): float
    {
        $longestWord = 0;
        foreach (preg_split('/\s+/', (string) ($col['label'] ?? '')) ?: [] as $word) {
            $longestWord = max($longestWord, mb_strlen($word));
        }

        $needed = ceil($longestWord * self::HEADER_CHAR_WIDTH) + 3;

        return max((float) $col['width'], (float) $needed);
    }

    private function estimateRowHeight(array $values): float
    {
        $height = self::MIN_DATA_ROW_HEIGHT;

        foreach ($this->columns as $i => $col) {
            if (empty($col['wrap'])) {
                continue;
            }
            $text = str_replace(["\r\n", "\r"], "\n", (string) ($values[$i] ?? ''));
            $fontSize = !empty($col['note']) ? self::NOTE_FONT_SIZE : self::DATA_FONT_SIZE;
            $charsPerLine = max(1, (int) floor($col['width'] * 11 / $fontSize));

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

    private static function thinBorders(): array
    {
        return ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]];
    }
}
