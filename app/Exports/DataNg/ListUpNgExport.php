<?php

namespace App\Exports\DataNg;

use App\Models\ListUpNg;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ListUpNgExport implements FromArray, WithStyles, WithTitle
{
    private const JUDUL = 'LIST UP TOTAL TOOL MEASUREMENT';
    private const KOLOM_AKHIR = 'L';           // A (NO) sampai L (NOTE)
    private const JUMLAH_KOLOM = 12;
    private const BARIS_DATA_MULAI = 4;
    private const TINGGI_DATA = 55.35;
    private const BARIS_TABEL_MINIMAL = 102;   // tabel diberi garis sampai baris ini, seperti contoh
    private const ZOOM = 40;                   // ukuran tampilan sama seperti contoh
    private const KOLOM_LEBAR = [
        'A' => 11, 'B' => 40.9, 'C' => 28.1, 'D' => 35.1, 'E' => 32.0, 'F' => 32.7,
        'G' => 43.9, 'H' => 38.0, 'I' => 36.0, 'J' => 17.7, 'K' => 39.1, 'L' => 89.7,
    ];

    protected $tahun;
    protected $division;
    protected $categoryNg;
    protected $bulan;
    private int $rowNumber = 0;

    public function __construct($tahun, $division = null, $categoryNg = null, $bulan = null)
    {
        $this->tahun = $tahun;
        $this->division = $division;
        $this->categoryNg = $categoryNg;
        $this->bulan = $bulan;
    }

    public function title(): string
    {
        return 'LIST UP NG';
    }

    /** Label header kolom (12 kolom, A sampai L). */
    public function headings(): array
    {
        return [
            'NO', 'TOOL NAME', 'TYPE', 'SIZE', 'NUMBER SERI', 'NUMBER REG.',
            'PART NAME', 'PART NUMBER', 'NG DATE', 'DEPT.', 'CATEGORY NG', 'NOTE',
        ];
    }

    /** Mengubah satu baris List Up NG menjadi 12 nilai kolom. */
    public function map($row): array
    {
        $no = ++$this->rowNumber;

        return [
            $no,
            strtoupper($row->tool_name),
            $row->type ?? '-',
            $row->size ?? '-',
            $row->number_seri ?? '-',
            $row->number_reg ?? '-',
            $row->part_name ?? '-',
            $row->part_number ?? '-',
            $row->ng_date ? Date::PHPToExcel($row->ng_date) : '-',
            $row->division ?? '-',
            $row->category_ng ?? '-',
            $row->note ?? '-',
        ];
    }

    private function query(): Collection
    {
        $query = ListUpNg::where('tahun', $this->tahun);

        if ($this->bulan) {
            $query->whereMonth('ng_date', $this->bulan);
        }
        if ($this->division) {
            $query->where('division', $this->division);
        }
        if ($this->categoryNg) {
            $query->where('category_ng', $this->categoryNg);
        }

        return $query->orderBy('ng_date', 'asc')->get();
    }

    public function array(): array
    {
        $this->rowNumber = 0;
        $rows = [];

        // Baris 1: judul besar
        $rows[] = array_merge([self::JUDUL], array_fill(0, self::JUMLAH_KOLOM - 1, ''));

        // Baris 2: header
        $rows[] = $this->headings();

        // Baris 3: kosong (header digabung vertikal dengan baris 2)
        $rows[] = array_fill(0, self::JUMLAH_KOLOM, '');

        // Baris data
        foreach ($this->query() as $row) {
            $rows[] = $this->map($row);
        }

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = self::KOLOM_AKHIR;
        $lastRow = max(3, $sheet->getHighestRow());
        $tableEnd = max($lastRow, self::BARIS_TABEL_MINIMAL);

        $sheet->getSheetView()->setZoomScale(self::ZOOM);
        $sheet->getSheetView()->setZoomScaleNormal(self::ZOOM);

        // 1. Judul (baris 1)
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 48, 'name' => 'Calibri'],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(115.5);

        // 2. Header: setiap kolom digabung vertikal (baris 2-3)
        foreach (range('A', $lastCol) as $col) {
            $sheet->mergeCells("{$col}2:{$col}3");
        }

        $sheet->getStyle("A2:{$lastCol}3")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
            'font' => ['bold' => true, 'size' => 20, 'name' => 'Calibri'],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(43.5);
        $sheet->getRowDimension(3)->setRowHeight(43.5);

        // 3. Garis tabel untuk seluruh area (baris 2 sampai baris 102)
        $sheet->getStyle("A2:{$lastCol}{$tableEnd}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);

        // 4. Isi data
        if ($tableEnd >= self::BARIS_DATA_MULAI) {
            $dataMulai = self::BARIS_DATA_MULAI;

            $sheet->getStyle("A{$dataMulai}:{$lastCol}{$tableEnd}")->applyFromArray([
                'font' => ['size' => 16, 'name' => 'Calibri'],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getStyle("B{$dataMulai}:B{$tableEnd}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("L{$dataMulai}:L{$tableEnd}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setWrapText(true);

            // Tanggal dalam format Indonesia: 22 Januari 2026
            $sheet->getStyle("I{$dataMulai}:I{$tableEnd}")->getNumberFormat()
                ->setFormatCode('[$-421]dd\\ mmmm\\ yyyy;@');

            for ($row = $dataMulai; $row <= $tableEnd; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(self::TINGGI_DATA);
            }
        }

        // 5. Lebar kolom
        foreach (self::KOLOM_LEBAR as $col => $lebar) {
            $sheet->getColumnDimension($col)->setWidth($lebar);
        }

        // 6. Filter otomatis pada header sub (baris 3)
        $sheet->setAutoFilter("A3:{$lastCol}{$lastRow}");

        return [];
    }
}