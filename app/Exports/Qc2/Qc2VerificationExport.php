<?php

namespace App\Exports\Qc2;

use App\Models\Qc2Verification;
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
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class Qc2VerificationExport implements
    FromCollection,
    WithHeadings,
    WithCustomStartCell,
    WithColumnWidths,
    WithEvents,
    WithTitle
{
    // Jumlah baris data per halaman cetak. Ubah sesuai kebutuhan.
    private const ROWS_PER_PAGE = 40;

    protected $tahun;
    protected $company;
    protected ?Collection $rows;
    protected ?string $sheetTitle;

    /**
     * @param Collection|null $rows       Data siap pakai (opsional). Jika null, data diambil dari database.
     * @param string|null     $sheetTitle Nama sheet (opsional). Default: "Verifikasi Stock QA".
     */
    public function __construct($tahun, $company = 'HAMATETSU', ?Collection $rows = null, ?string $sheetTitle = null)
    {
        $this->tahun = $tahun;
        $this->company = $company;
        $this->rows = $rows;
        $this->sheetTitle = $sheetTitle;
    }

    public function title(): string
    {
        return $this->sheetTitle ?? 'Verifikasi Stock QA';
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
            'B' => 30.8,
            'C' => 17.1,
            'D' => 30.8,
            'E' => 20.8,
            'F' => 20.8,
            'G' => 10.8,
            'H' => 25.8,
            'I' => 25.8,
            'J' => 10.0,
            'K' => 30.8,
        ];
    }

    public function headings(): array
    {
        return [
            ['NO', 'TOOL NAME', 'TYPE', 'SPECIFICATION', 'NUMBER SERI', 'NUMBER REGISTRATION', 'SHOP', 'YEAR 2026', '', '', 'NOTE'],
            ['', '', '', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', 'VERIFICATION DATE', 'NEXT VERIFICATION DATE', 'JGM', ''],
        ];
    }

    public function collection()
    {
        $data = $this->rows ?? Qc2Verification::where('tahun', $this->tahun)
            ->where('company', $this->company)
            ->orderBy('tool_name')
            ->orderBy('id')
            ->get();

        return $data->map(function ($item, $key) {
            return [
                'NO' => $key + 1,
                'TOOL NAME' => $item->tool_name,
                'TYPE' => $item->tool_type,
                'SPECIFICATION' => $item->specification,
                'NUMBER SERI' => $item->serial_number,
                'NUMBER REGISTRATION' => $item->registration_number,
                'SHOP' => $item->shop,
                'VERIFICATION DATE' => $this->formatDate(
                    $item->period1_verification_date ?: $item->verification_date
                ),
                'NEXT VERIFICATION DATE' => $this->formatDate(
                    $item->period1_next_verification_date ?: $item->next_verification_date
                ),
                'JGM' => $item->period1_jgm ?: $item->jgm,
                'NOTE' => '',
            ];
        });
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(6, $sheet->getHighestDataRow());
                $all = "A1:K{$lastRow}";

                // Tampilan Page Break Preview: area di luar area cetak tampil abu-abu
                $sheet->getSheetView()->setView(SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
                $sheet->setShowGridlines(false);

                // Judul
                $sheet->setCellValue('A1', 'LIST UP INTERNAL VERIFICATION');
                $sheet->setCellValue('A2', 'PT HAMATETSU INDONESIA');
                $sheet->mergeCells('A1:K1');
                $sheet->mergeCells('A2:K2');

                // Merge header
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $col) {
                    $sheet->mergeCells("{$col}3:{$col}5");
                }
                $sheet->mergeCells('H3:J4');
                $sheet->mergeCells('K3:K5');

                // Font dan border seragam
                $sheet->getStyle($all)->getFont()->setName('Calibri')->setSize(11);
                $sheet->getStyle($all)->getBorders()->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()->setRGB('000000');
                $sheet->getStyle($all)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                // Judul
                $sheet->getStyle('A1:K2')->getFont()->setBold(true)->setSize(12);
                $sheet->getStyle('A1:K2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(22);
                $sheet->getRowDimension(2)->setRowHeight(22);

                // Header kolom
                $sheet->getStyle('A3:K5')->getFont()->setBold(true);
                $sheet->getStyle('A3:K5')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setWrapText(true);

                // Perataan isi data per kolom
                $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B6:D{$lastRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                    ->setWrapText(true);
                $sheet->getStyle("E6:G{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H6:J{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("K6:K{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                // Filter dan freeze pane
                $sheet->setAutoFilter("A5:K{$lastRow}");
                $sheet->freezePane('A6');

                // Pengaturan cetak
                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
                $pageSetup->setFitToPage(true);
                $pageSetup->setRowsToRepeatAtTop([1, 5]);
                $pageSetup->setPrintArea("A1:K{$lastRow}");

                // Pemisah halaman: setiap ROWS_PER_PAGE baris data mulai halaman baru
                for ($breakRow = 6 + self::ROWS_PER_PAGE; $breakRow <= $lastRow; $breakRow += self::ROWS_PER_PAGE) {
                    $sheet->setBreak("A{$breakRow}", Worksheet::BREAK_ROW);
                }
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