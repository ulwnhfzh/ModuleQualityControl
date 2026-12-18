<?php

namespace App\Exports\ExternalCalibration;

use App\Models\ExternalMachineListUp;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class ExternalMachineExport implements FromArray, WithEvents, WithTitle
{
    private const COLUMN_WIDTHS = [
        'A' => 6, 'B' => 30, 'C' => 28, 'D' => 18, 'E' => 24, 'F' => 12,
        'G' => 20, 'H' => 20, 'I' => 10, 'J' => 22, 'K' => 26,
    ];

    public function __construct(private int $year) {}

    public function title(): string
    {
        return 'Machine Alat Ukur';
    }

    public function array(): array
    {
        $items = ExternalMachineListUp::where('tahun', $this->year)->orderBy('id')->get();

        $rows = [
            ['LIST UP MACHINE ALAT UKUR', '', '', '', '', '', '', '', '', '', ''],
            ['PT HAMATETSU INDONESIA', '', '', '', '', '', '', '', '', '', ''],
            ['NO', 'TOOL NAME', 'SPECIFICATION', 'NUMBER SERI', 'NUMBER REGISTRATION', 'SHOP',
                'YEAR ' . $this->year, '', '', '', 'NOTE'],
            ['', '', '', '', '', '', 'CALIBRATION DATE', 'NEXT CALIBRATION', 'JGM', 'NUMBER KALIBRASI', ''],
        ];

        foreach ($items as $index => $item) {
            $rows[] = [
                $index + 1,
                $item->tool_name ?: '-',
                $item->machine_model ?: '-',
                $item->serial_number ?: '-',
                $item->machine_number ?: '-',
                $item->shop ?: '-',
                $item->calibration_date?->locale('id')->translatedFormat('d F Y') ?? '-',
                $item->next_calibration_date?->locale('id')->translatedFormat('d F Y') ?? '-',
                $item->jgm ?: '-',
                $item->certificate_number ?: '-',
                $item->note ?: '-',
            ];
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(4, $sheet->getHighestRow());

                // Lebar kolom
                foreach (self::COLUMN_WIDTHS as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                // Tinggi baris
                $sheet->getRowDimension(1)->setRowHeight(34);
                $sheet->getRowDimension(2)->setRowHeight(34);
                $sheet->getRowDimension(3)->setRowHeight(30);
                $sheet->getRowDimension(4)->setRowHeight(30);

                // Merge judul
                $sheet->mergeCells('A1:K1');
                $sheet->mergeCells('A2:K2');

                // Merge header
                $sheet->mergeCells('G3:J3');
                foreach (['A', 'B', 'C', 'D', 'E', 'F', 'K'] as $col) {
                    $sheet->mergeCells("{$col}3:{$col}4");
                }

                // Judul: tebal, besar, di tengah
                $sheet->getStyle('A1:K2')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 18],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Header tabel: tebal, di tengah, wrap
                $sheet->getStyle('A3:K4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ]);

                // Border seluruh tabel (judul sampai data terakhir)
                $sheet->getStyle("A1:K{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                    ],
                ]);

                // Isi data: di tengah, wrap
                if ($lastRow >= 5) {
                    $sheet->getStyle("A5:K{$lastRow}")->applyFromArray([
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                        ],
                    ]);
                }

                // Cetak: landscape, muat satu lebar halaman
                $sheet->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0);
                $sheet->getPageSetup()->setFitToPage(true);

                $sheet->freezePane('A5');
            },
        ];
    }
}