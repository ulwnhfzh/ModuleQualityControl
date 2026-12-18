<?php

namespace App\Exports\VerificationPeriod;

use App\Models\InternalVerificationSchedule;
use Illuminate\Support\Carbon;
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
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\SheetView;

class VerificationPeriodExport implements
    FromCollection,
    WithHeadings,
    WithCustomStartCell,
    WithColumnWidths,
    WithEvents,
    WithTitle
{
    protected int $tahun;
    protected string $company;
    /** @var Collection<int, InternalVerificationSchedule>|null */
    protected ?Collection $rows;
    protected ?string $sheetTitle;

    /**
     * @param Collection<int, InternalVerificationSchedule>|null $rows Data siap pakai (opsional). Jika null, data diambil dari database.
     * @param string|null     $sheetTitle Nama sheet (opsional). Default: "Verification Periode".
     */
    public function __construct(int $tahun, string $company = 'HAMATETSU', ?Collection $rows = null, ?string $sheetTitle = null)
    {
        $this->tahun = $tahun;
        $this->company = $company;
        $this->rows = $rows;
        $this->sheetTitle = $sheetTitle;
    }

    public function title(): string
    {
        return $this->sheetTitle ?? 'Verification Periode';
    }

    // Header mulai di A3; baris 1-2 adalah judul (diisi di AfterSheet)
    public function startCell(): string
    {
        return 'A3';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8.8,
            'B' => 30.6,
            'C' => 17.1,
            'D' => 30.8,
            'E' => 30.6,
            'F' => 20.8,
            'G' => 10.8,
            'H' => 25.8,
            'I' => 25.8,
            'J' => 10.0,
            'K' => 25.8,
            'L' => 25.8,
            'M' => 10.0,
            'N' => 30.8,
        ];
    }

    public function headings(): array
    {
        return [
            ['NO', 'TOOL NAME', 'TYPE', 'SPECIFICATION', 'NUMBER SERI', 'NUMBER REGISTRATION', 'SHOP', 'YEAR 2026', '', '', '', '', '', 'NOTE'],
            ['', '', '', '', '', '', '', 'PERIODE 1', '', '', 'PERIODE 2', '', '', ''],
            ['', '', '', '', '', '', '', 'VERIFICATION DATE', 'NEXT VERIFICATION DATE', 'JGM', 'VERIFICATION DATE', 'NEXT VERIFICATION DATE', 'JGM', ''],
        ];
    }

    public function collection(): Collection
    {
        $items = $this->rows ?? InternalVerificationSchedule::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->orderBy('tool_name')
            ->orderBy('id')
            ->get();

        return $items->values()->map(function ($item, $key) {
            return [
                $key + 1,
                $item->getAttribute('tool_name'),
                $item->getAttribute('tool_type'),
                $item->getAttribute('specification'),
                $item->getAttribute('serial_number'),
                $item->getAttribute('registration_number'),
                $item->getAttribute('shop'),
                $this->formatDate($item->getAttribute('period1_verification_date')),
                $this->formatDate($item->getAttribute('period1_next_verification_date')),
                $item->getAttribute('period1_jgm'),
                $this->formatDate($item->getAttribute('period2_verification_date')),
                $this->formatDate($item->getAttribute('period2_next_verification_date')),
                $item->getAttribute('period2_jgm'),
                '',
            ];
        });
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(5, $sheet->getHighestDataRow());
                $all = "A1:N{$lastRow}";

                // Tampilan Page Break Preview, sama seperti QC2
                $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
                $sheet->setShowGridlines(false);

                // Zoom awal saat file dibuka (75%)
                $sheet->getSheetView()->setZoomScale(75);
                $sheet->getSheetView()->setZoomScaleNormal(75);

                // Judul
                $sheet->setCellValue('A1', 'LIST UP INTERNAL VERIFICATION');
                $sheet->setCellValue('A2', 'PT HAMATETSU INDONESIA');
                $sheet->mergeCells('A1:N1');
                $sheet->mergeCells('A2:N2');

                // Merge header
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'N'] as $col) {
                    $sheet->mergeCells("{$col}3:{$col}5");
                }
                $sheet->mergeCells('H3:M3');
                $sheet->mergeCells('H4:J4');
                $sheet->mergeCells('K4:M4');

                // Font dan border seragam di semua kotak
                $sheet->getStyle($all)->getFont()->setName('Calibri')->setSize(11);
                $sheet->getStyle($all)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()->setRGB('000000');
                $sheet->getStyle($all)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                // Judul
                $sheet->getStyle('A1:N2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A1:N2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(22);
                $sheet->getRowDimension(2)->setRowHeight(22);

                // Header kolom
                $sheet->getStyle('A3:N5')->getFont()->setBold(true);
                $sheet->getStyle('A3:N5')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setWrapText(true);

                // Perataan isi data per kolom
                $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B6:D{$lastRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setWrapText(true);
                $sheet->getStyle("E6:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H6:M{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("N6:N{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                // Filter dan freeze pane
                $sheet->setAutoFilter("A5:N{$lastRow}");
                $sheet->freezePane('A6');

                // Pengaturan cetak: hanya tabel yang dicetak
                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
                $pageSetup->setFitToPage(true);
                $pageSetup->setRowsToRepeatAtTop([1, 5]);
                $pageSetup->setPrintArea("A1:N{$lastRow}");
            },
        ];
    }

    private function formatDate($date): ?string
    {
        if (!$date) {
            return null;
        }

        return $date instanceof \DateTimeInterface
            ? $date->format('d/m/Y')
            : Carbon::parse($date)->format('d/m/Y');
    }
}