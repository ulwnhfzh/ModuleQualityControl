<?php

namespace App\Exports\Production;

use App\Models\ProductionData;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductionDataExport implements FromQuery, WithHeadings, WithMapping, WithTitle, WithColumnWidths, WithStyles, WithEvents, WithCustomStartCell
{
    // Status bulan terakhir yang dianggap "belum verifikasi" (warna kuning)
    private const PENDING_STATUSES = ['NO VERIFICATION', 'NO VERIF. & CAL.', 'NO CALIBRATION & VERIFICATION'];

    // Baris judul (1), header grup (2), header kolom (3), data mulai baris 4
    private const HEADER_ROW = 3;
    private const FIRST_DATA_ROW = 4;
    private const HEADER_GREEN = 'FF008000';
    private const LEGEND_FILE = 'images/legenda-status-export.png';

    private string $division;
    private ?string $category;
    private ?int $year;
    private int $rowNumber = 0;
    private array $rowColors = [];

    public function __construct(string $division, ?string $category = null, ?int $year = null)
    {
        $this->division = $division;
        $this->category = $category;
        $this->year = $year;
    }

    // Menamai Sheet Excel sesuai nama Division
    public function title(): string
    {
        if ($this->division === 'ALL') {
            return 'Data All Produksi';
        }
        return $this->division;
    }

    // Header kolom ditulis mulai baris 3, sehingga ada ruang untuk judul dan header grup di atasnya
    public function startCell(): string
    {
        return 'A' . self::HEADER_ROW;
    }

    public function query(): Builder
    {
        $query = ProductionData::query()->where('is_year_template', false);
        if ($this->year !== null) {
            $query->where('year', $this->year);
        }
        if ($this->division !== 'ALL') {
            $query->where('division', $this->division);
        }
        if ($this->category !== null && $this->category !== '') {
            $query->where('category', $this->category);
        }

        return $query->orderBy('division', 'asc')->orderBy('id', 'asc');
    }

    public function headings(): array
    {
        $headers = ['NO'];
        if ($this->division === 'ALL') {
            $headers[] = 'DIVISION';
        }
        $headers[] = 'CATEGORY';
        array_push($headers,
            'TOOL NAME', 'TYPE', 'SIZE', 'NUMBER SERI', 'NUMBER REG',
            'PART NAME', 'PART NUMBER', 'ADJUSTMENT',
            'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN',
            'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC',
            'NOTE'
        );

        return $headers;
    }

    public function map($row): array
    {
        $no = ++$this->rowNumber;
        if ($color = $row->rowColor()) {
            $this->rowColors[self::FIRST_DATA_ROW + $no - 1] = [
                'FF' . ltrim($color, '#'),
                $row->colorsMonth(13) ? null : (int) $row->mutation_month,
            ];
        }

        $data = [$no];
        if ($this->division === 'ALL') {
            $data[] = $row->division;
        }
        $data[] = $row->category;
        array_push($data,
            $row->tool_name,
            $row->type,
            $row->size,
            $row->number_seri,
            $row->number_reg,
            $row->part_name,
            $row->part_number,
            $row->adjustment,
            $row->jan,
            $row->feb,
            $row->mar,
            $row->apr,
            $row->may,
            $row->jun,
            $row->jul,
            $row->aug,
            $row->sep,
            $row->oct,
            $row->nov,
            $row->dec,
            $row->note
        );

        return $data;
    }

    public function columnWidths(): array
    {
        if ($this->division === 'ALL') {
            return [
                'A' => 7, 'B' => 18, 'C' => 28, 'D' => 30, 'E' => 18,
                'F' => 18, 'G' => 20, 'H' => 20, 'I' => 26, 'J' => 28, 'K' => 30,
                'L' => 11, 'M' => 11, 'N' => 11, 'O' => 11, 'P' => 11, 'Q' => 11,
                'R' => 11, 'S' => 11, 'T' => 11, 'U' => 11, 'V' => 11, 'W' => 11,
                'X' => 36,
            ];
        }

        return [
            'A' => 7, 'B' => 28, 'C' => 30, 'D' => 18, 'E' => 18,
            'F' => 20, 'G' => 20, 'H' => 26, 'I' => 28, 'J' => 30,
            'K' => 11, 'L' => 11, 'M' => 11, 'N' => 11, 'O' => 11, 'P' => 11,
            'Q' => 11, 'R' => 11, 'S' => 11, 'T' => 11, 'U' => 11, 'V' => 11,
            'W' => 36,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        // Semua styling header dilakukan di registerEvents()
        return [];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event): void {
            $sheet = $event->sheet->getDelegate();
            $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings()));
            $lastRow = max(self::HEADER_ROW, $sheet->getHighestRow());

            $this->addLegend($sheet);
            $this->applyTitleAndHeader($sheet, $lastColumn);

            $sheet->freezePane($this->division === 'ALL' ? 'D4' : 'C4');
            $sheet->setAutoFilter('A' . self::HEADER_ROW . ":{$lastColumn}{$lastRow}");

            if ($lastRow >= self::FIRST_DATA_ROW) {
                $sheet->getStyle('A' . self::FIRST_DATA_ROW . ":{$lastColumn}{$lastRow}")->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
                $sheet->getStyle('A' . self::FIRST_DATA_ROW . ":A{$lastRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Garis tabel: dari header grup (baris 2) sampai baris data terakhir
                $sheet->getStyle("A2:{$lastColumn}{$lastRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['argb' => 'FF000000']]],
                ]);

                foreach ($this->rowColors as $rowIndex => [$argb, $stopMonth]) {
                    $monthStartIndex = Coordinate::columnIndexFromString($this->division === 'ALL' ? 'L' : 'K');
                    $endColumn = $stopMonth ? Coordinate::stringFromColumnIndex($monthStartIndex + $stopMonth - 1) : $lastColumn;
                    $sheet->getStyle("A{$rowIndex}:{$endColumn}{$rowIndex}")->getFill()
                        ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($argb);
                }
                $this->applyStatusColors($sheet, $lastColumn, $lastRow);
                // Tinggi baris seragam untuk semuda data (tidak mengikuti isi teks yang membungkus)
                for ($row = self::FIRST_DATA_ROW; $row <= $lastRow; $row++) {
                    $sheet->getRowDimension($row)->setRowHeight(30);
                }
            }
        }];
    }

    /** Keterangan warna di pojok kiri atas, sejajar dengan judul. */
    private function addLegend(Worksheet $sheet): void
    {
        $path = public_path(self::LEGEND_FILE);
        if (! is_file($path)) {
            return;
        }

        $drawing = new Drawing();
        $drawing->setName('Keterangan Warna');
        $drawing->setDescription('Keterangan warna status');
        $drawing->setPath($path);
        $drawing->setCoordinates('A1');
        $drawing->setResizeProportional(false);
        $drawing->setWidth(638);
        $drawing->setHeight(108);
        $drawing->setWorksheet($sheet);
    }

    /**
     * Judul "LIST UP TOOL MEASUREMENT" di baris 1, serta header dua baris seperti contoh:
     * baris 2 = label kolom (digabung vertikal dengan baris 3) dan grup RESULT,
     * baris 3 = bulan JAN..DEC.
     */
    private function applyTitleAndHeader(Worksheet $sheet, string $lastColumn): void
    {
        $monthStart = $this->division === 'ALL' ? 'L' : 'K';
        $monthEnd = $this->division === 'ALL' ? 'W' : 'V';
        $monthStartIndex = Coordinate::columnIndexFromString($monthStart);
        $monthEndIndex = Coordinate::columnIndexFromString($monthEnd);
        $lastIndex = Coordinate::columnIndexFromString($lastColumn);

        // Judul
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'LIST UP TOOL MEASUREMENT');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 26, 'name' => 'Calibri'],
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(79.9);

        // Kolom non-bulan (dan NOTE): label dipindah ke baris 2, digabung dengan baris 3
        for ($index = 1; $index <= $lastIndex; $index++) {
            if ($index >= $monthStartIndex && $index <= $monthEndIndex) {
                continue;
            }
            $letter = Coordinate::stringFromColumnIndex($index);
            $label = (string) $sheet->getCell($letter . self::HEADER_ROW)->getValue();
            $sheet->setCellValue($letter . '2', $label);
            $sheet->setCellValue($letter . self::HEADER_ROW, null);
            $sheet->mergeCells($letter . '2:' . $letter . self::HEADER_ROW);
        }

        // Grup RESULT di atas bulan
        $sheet->mergeCells("{$monthStart}2:{$monthEnd}2");
        $sheet->setCellValue("{$monthStart}2", 'RESULT');

        $sheet->getStyle("A2:{$lastColumn}2")->applyFromArray($this->headerStyle(18));
        $sheet->getStyle("A3:{$lastColumn}3")->applyFromArray($this->headerStyle(16));
        $sheet->getRowDimension(2)->setRowHeight(45);
        $sheet->getRowDimension(3)->setRowHeight(30);
    }

    /**
     * Warna baris otomatis (berbasis rumus, jadi ikut berubah saat hasil diketik di Excel):
     *  - merah   : status bulan terakhir = NG (seluruh baris selain ADJUSTMENT)
     *  - kuning  : status bulan terakhir = NO VERIFICATION / NO CALIBRATION (seluruh baris selain ADJUSTMENT)
     *  - oranye  : belum ada hasil sama sekali (kolom bulan)
     *  - ADJUSTMENT: warna hanya pada kolom ADJUSTMENT sesuai isi sel
     */
    private function applyStatusColors(Worksheet $sheet, string $lastColumn, int $lastRow): void
    {
        $adjustmentColumn = $this->division === 'ALL' ? 'K' : 'J';
        $monthStart = $this->division === 'ALL' ? 'L' : 'K';
        $monthEnd = $this->division === 'ALL' ? 'W' : 'V';
        $first = self::FIRST_DATA_ROW;
        $range = '$' . $monthStart . $first . ':$' . $monthEnd . $first;
        $lastStatus = 'IFERROR(LOOKUP(2,1/(' . $range . '<>""),' . $range . '),"")';

        $pendingChecks = array_map(
            fn (string $status): string => $lastStatus . '="' . $status . '"',
            self::PENDING_STATUSES,
        );

        $red = $this->conditional('FFFF0000', $lastStatus . '="NG"');
        $yellow = $this->conditional('FFFFFF00', 'OR(' . implode(',', $pendingChecks) . ')');


        $columnBeforeAdjustment = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($adjustmentColumn) - 1);
        $columnAfterAdjustment = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($adjustmentColumn) + 1);
        $sheet->getStyle("A{$first}:{$columnBeforeAdjustment}{$lastRow}")->setConditionalStyles([$red, $yellow]);
        $sheet->getStyle("{$columnAfterAdjustment}{$first}:{$lastColumn}{$lastRow}")->setConditionalStyles([$red, $yellow]);
        for ($r = $first; $r <= $lastRow; $r++) {
            if (isset($this->rowColors[$r])) {
                continue;
            }
            $sheet->getStyle("{$monthStart}{$r}:{$monthEnd}{$r}")->setConditionalStyles([
                $this->conditional('FFFF9900', "COUNTA(\${$monthStart}{$r}:\${$monthEnd}{$r})=0"),
            ]);
        }

        $adjustmentCell = '$' . $adjustmentColumn . $first;
        $progress = $this->conditional('FFFFF2CC', 'ISNUMBER(SEARCH("PROGRESS",' . $adjustmentCell . '))');
        $verified = $this->conditional(
            'FFD9EAD3',
            'OR(ISNUMBER(SEARCH("VERIFIKASI",' . $adjustmentCell . ')),ISNUMBER(SEARCH("KALIBRASI",' . $adjustmentCell . ')))',
        );
        $otherAdjustment = $this->conditional(
            'FFFCE4D6',
            'AND(' . $adjustmentCell . '<>"",NOT(OR(ISNUMBER(SEARCH("PROGRESS",' . $adjustmentCell . ')),ISNUMBER(SEARCH("VERIFIKASI",' . $adjustmentCell . ')),ISNUMBER(SEARCH("KALIBRASI",' . $adjustmentCell . ')))))',
        );
        $sheet->getStyle("{$adjustmentColumn}{$first}:{$adjustmentColumn}{$lastRow}")
            ->setConditionalStyles([$progress, $verified, $otherAdjustment]);
    }

    /** @return array<string, mixed> */
    private function headerStyle(int $size): array
    {
        return [
            'font' => ['bold' => true, 'size' => $size, 'color' => ['argb' => 'FFFFFFFF'], 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::HEADER_GREEN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => 'thin', 'color' => ['argb' => 'FF000000']]],
        ];
    }

    private function conditional(string $argb, string $formula): Conditional
    {
        $conditional = new Conditional();
        $conditional->setConditionType(Conditional::CONDITION_EXPRESSION);
        $conditional->addCondition($formula);
        $conditional->getStyle()->getFill()->setFillType(Fill::FILL_SOLID);
        $conditional->getStyle()->getFill()->getStartColor()->setARGB($argb);
        $conditional->getStyle()->getFill()->getEndColor()->setARGB($argb);

        return $conditional;
    }
}