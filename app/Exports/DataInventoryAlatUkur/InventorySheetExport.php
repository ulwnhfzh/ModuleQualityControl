<?php

namespace App\Exports\DataInventoryAlatUkur;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventorySheetExport implements FromArray, WithHeadings, WithTitle, WithStyles, WithEvents
{
    public function __construct(
        private readonly array $headers,
        private readonly array $rows,
        private readonly string $sheetTitle,
    ) {
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function headings(): array
    {
        if (mb_strtoupper($this->sheetTitle) !== 'SPP') {
            return $this->headers;
        }

        $topHeader = $this->headers;
        $subHeader = $this->headers;
        $columnIndex = array_flip($this->headers);

        foreach ($this->sppHeaderGroups() as $group) {
            $topHeader[$columnIndex[$group['columns'][0]]] = $group['title'];
        }

        return [$topHeader, $subHeader];
    }

    public function title(): string
    {
        return mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $this->sheetTitle) ?: 'Inventory', 0, 31);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0070F2']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $isSpp = mb_strtoupper($this->sheetTitle) === 'SPP';
            $headerRows = $isSpp ? 2 : 1;
            $lastColumn = $sheet->getHighestDataColumn();
            $lastRow = $sheet->getHighestDataRow();
            $range = 'A1:' . $lastColumn . $lastRow;

            $sheet->freezePane(($isSpp ? 'D' : 'A') . ($headerRows + 1));
            $sheet->setAutoFilter('A' . $headerRows . ':' . $lastColumn . $lastRow);
            $sheet->getRowDimension(1)->setRowHeight($isSpp ? 25 : 30);
            if ($isSpp) {
                $sheet->getRowDimension(2)->setRowHeight(30);
            }

            $lastColumnIndex = Coordinate::columnIndexFromString($lastColumn);
            for ($columnIndex = 1; $columnIndex <= $lastColumnIndex; $columnIndex++) {
                $columnLetter = Coordinate::stringFromColumnIndex($columnIndex);
                $maxLength = 0;

                for ($row = ($isSpp ? 2 : 1); $row <= $lastRow; $row++) {
                    $value = (string) $sheet->getCell($columnLetter . $row)->getFormattedValue();
                    $maxLength = max($maxLength, mb_strlen($value));
                }

                $sheet->getColumnDimension($columnLetter)->setAutoSize(false);
                $sheet->getColumnDimension($columnLetter)->setWidth(min(30, max(14, $maxLength + 2)));
            }

            $sheet->getStyle($range)->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '000000']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
                ],
            ]);

            if ($isSpp) {
                $this->formatSppHeader($sheet);
            } else {
                $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            }
        }];
    }

    private function formatSppHeader(Worksheet $sheet): void
    {
        $columnIndex = array_flip($this->headers);
        $groupedColumns = [];

        foreach ($this->sppHeaderGroups() as $group) {
            $first = Coordinate::stringFromColumnIndex($columnIndex[$group['columns'][0]] + 1);
            $lastName = $group['columns'][count($group['columns']) - 1];
            $last = Coordinate::stringFromColumnIndex($columnIndex[$lastName] + 1);

            if (count($group['columns']) > 1) {
                foreach ($group['columns'] as $name) {
                    $groupedColumns[$name] = true;
                }
                $headerRange = $first . '1:' . $last . '2';
            } else {
                $headerRange = $first . '1:' . $first . '2';
            }

            $sheet->getStyle($headerRange)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $group['font']]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $group['fill']]],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ]);
        }

        foreach ($this->headers as $index => $header) {
            if (isset($groupedColumns[$header])) {
                continue;
            }
            $cell = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->mergeCells($cell . '1:' . $cell . '2');
            $sheet->getStyle($cell . '1:' . $cell . '2')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0070F2']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
        }
    }

    private function sppHeaderGroups(): array
    {
        $definitions = [
            [
                'title' => 'PROGRESS SIGN SPP (PER SIGN MAX 2 HARI)',
                'columns' => ['ISSUED', 'SPV', 'ASST. MAN', 'GM', 'ASST. PRESDIR'],
                'fill' => '00A65A', 'font' => 'FFFFFF',
            ],
            [
                'title' => 'STATUS SIGN SPP',
                'columns' => ['STATUS SIGN SPP'],
                'fill' => '00A65A', 'font' => 'FFFFFF',
            ],
            [
                'title' => 'PROGRESS PO (MAX 5 HARI)',
                'columns' => ['RECEIVED SPP', 'ESTIMATE MAKE PO', 'PURCH.', 'PRESDIR.', 'SIGN PO'],
                'fill' => 'F4B183', 'font' => '000000',
            ],
            [
                'title' => 'STATUS PO',
                'columns' => ['STATUS PO'],
                'fill' => 'F4B183', 'font' => '000000',
            ],
            [
                'title' => 'QTY & PENERIMAAN',
                'columns' => ['PO QTY (PCS)', 'ETA HAMATETSU', 'DATE RECEIVED', 'RECEIVED QTY (PCS)', 'NOTE'],
                'fill' => '00A6D6', 'font' => 'FFFFFF',
            ],
        ];

        $available = array_fill_keys($this->headers, true);
        foreach ($definitions as &$group) {
            $group['columns'] = array_values(array_filter($group['columns'], fn (string $column): bool => isset($available[$column])));
        }
        unset($group);

        return array_values(array_filter($definitions, fn (array $group): bool => $group['columns'] !== []));
    }
}








