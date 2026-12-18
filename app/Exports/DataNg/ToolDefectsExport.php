<?php

namespace App\Exports\DataNg;

use App\Models\ToolDefect;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ToolDefectsExport implements FromArray, WithStyles, WithColumnWidths, WithTitle
{
    // Warna sesuai contoh
    private const BLUE = '00B0F0';   // judul bulan, header, dan baris TOTAL
    private const GREY = 'D9D9D9';   // kolom NO, DIVISION, kolom TOTAL per bulan, dan GRAND TOTAL
    private const BLACK = '000000';

    // Setiap bulan = 12 kategori + 1 TOTAL = 13 kolom. Kolom A = NO, B = DIVISION.
    private const BLOK_BULAN = 13;
    private const KOLOM_MULAI = 3;                                  // kolom C
    private const KOLOM_AKHIR = 3 + (13 * 12);                      // kolom GRAND TOTAL (FC)

    private const BULAN_NAMA = [
        'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE',
        'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DESEMBER',
    ];

    // Kategori NG (12 jenis)
    private const HEADER_KATEGORI = [
        'AUS', 'ERORR', 'GOMPAL', 'HILANG', 'KARAT', 'MACET',
        'MIN STD', 'OVER STD', 'PATAH', 'RUSAK', 'SERET', 'LAIN-LAIN',
    ];

    protected $tahun;

    public function __construct($tahun)
    {
        $this->tahun = $tahun;
    }

    public function title(): string { return 'Data NG'; }

    private static function huruf(int $index): string
    {
        return Coordinate::stringFromColumnIndex($index);
    }

    public function array(): array
    {
        $tahun = $this->tahun;
        $dataTahunan = ToolDefect::where('tahun', $tahun)->get();

        $bulanKode = ToolDefect::MONTHS;          // JAN..DEC
        $jenisKerusakan = ToolDefect::COUNT_FIELDS;
        $urutanDivisi = ToolDefect::DIVISIONS;

        // Susun data: [divisi][bulan][jenis]
        $matrix = [];
        foreach ($urutanDivisi as $div) {
            foreach ($bulanKode as $bln) {
                $matrix[$div][$bln] = array_fill_keys($jenisKerusakan, 0);
            }
        }
        foreach ($dataTahunan as $row) {
            if (isset($matrix[$row->division][$row->bulan])) {
                foreach ($jenisKerusakan as $jenis) {
                    $matrix[$row->division][$row->bulan][$jenis] += (int) $row->$jenis;
                }
            }
        }

        $rows = [];

        // Baris 1: judul
        $rows[] = ['DATA RECORD TOOL ALL DIVISION ' . $tahun];

        // Baris 2: NO, DIVISION, lalu nama bulan di awal setiap blok (digabung 13 kolom)
        $baris2 = ['NO', 'DIVISION'];
        foreach (self::BULAN_NAMA as $nama) {
            $baris2[] = $nama;
            for ($i = 1; $i < self::BLOK_BULAN; $i++) {
                $baris2[] = '';
            }
        }
        $baris2[] = 'GRAND TOTAL';
        $rows[] = $baris2;

        // Baris 3: kategori NG (diputar vertikal), TOTAL per bulan
        $baris3 = ['', ''];
        foreach (self::BULAN_NAMA as $nama) {
            foreach (self::HEADER_KATEGORI as $kategori) {
                $baris3[] = $kategori;
            }
            $baris3[] = 'TOTAL';
        }
        $baris3[] = '';
        $rows[] = $baris3;

        // Baris 4 dst: data per divisi
        $firstDiv = count($rows) + 1;
        $no = 1;
        foreach ($urutanDivisi as $divisi) {
            $r = count($rows) + 1;
            $row = [$no++, $divisi];
            $refTotalBulan = [];

            foreach ($bulanKode as $m => $kode) {
                $mulai = self::KOLOM_MULAI + (self::BLOK_BULAN * $m);
                foreach ($jenisKerusakan as $jenis) {
                    $row[] = $matrix[$divisi][$kode][$jenis];   // 0 tetap ditampilkan
                }
                $row[] = '=SUM(' . self::huruf($mulai) . $r . ':' . self::huruf($mulai + 11) . $r . ')';
                $refTotalBulan[] = self::huruf($mulai + 12) . $r;
            }

            $row[] = '=SUM(' . implode(',', $refTotalBulan) . ')';
            $rows[] = $row;
        }
        $lastDiv = count($rows);

        // Baris TOTAL bawah: jumlah tiap kolom
        $totalRow = ['', 'TOTAL'];
        for ($c = self::KOLOM_MULAI; $c <= self::KOLOM_AKHIR; $c++) {
            $h = self::huruf($c);
            $totalRow[] = '=SUM(' . $h . $firstDiv . ':' . $h . $lastDiv . ')';
        }
        $rows[] = $totalRow;

        return $rows;
    }

    public function columnWidths(): array
    {
        $widths = ['A' => 6, 'B' => 22];
        for ($m = 0; $m < 12; $m++) {
            $mulai = self::KOLOM_MULAI + (self::BLOK_BULAN * $m);
            for ($i = 0; $i < 12; $i++) {
                $widths[self::huruf($mulai + $i)] = 7;
            }
            $widths[self::huruf($mulai + 12)] = 9;
        }
        $widths[self::huruf(self::KOLOM_AKHIR)] = 12;

        return $widths;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        $lastCol = self::huruf(self::KOLOM_AKHIR);

        $sheet->getStyle("A1:{$lastCol}{$lastRow}")->getFont()->setName('Arial');

        // 1. Judul (baris 1): membentang ke samping seperti contoh
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 24, 'color' => ['rgb' => self::BLUE]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(50);

        // 2. Header: NO dan DIVISION digabung vertikal (baris 2-3)
        $sheet->mergeCells('A2:A3');
        $sheet->mergeCells('B2:B3');
        $sheet->getStyle('A2:B3')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'font' => ['bold' => false, 'color' => ['rgb' => self::BLACK], 'size' => 11],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        // 3. Judul setiap bulan (baris 2): digabung 13 kolom, biru, tebal, di tengah
        for ($m = 0; $m < 12; $m++) {
            $mulai = self::KOLOM_MULAI + (self::BLOK_BULAN * $m);
            $awal = self::huruf($mulai);
            $akhir = self::huruf($mulai + 12);
            $sheet->mergeCells("{$awal}2:{$akhir}2");
            $sheet->getStyle("{$awal}2:{$akhir}2")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => self::BLACK]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
        }

        // 4. GRAND TOTAL digabung vertikal (baris 2-3), abu-abu
        $sheet->mergeCells("{$lastCol}2:{$lastCol}3");
        $sheet->getStyle("{$lastCol}2:{$lastCol}3")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GREY]],
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        // 5. Baris 3: kategori NG diputar 90 derajat, kolom TOTAL per bulan abu-abu
        $sheet->getStyle("C3:{$lastCol}3")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'font' => ['bold' => false, 'color' => ['rgb' => self::BLACK], 'size' => 10],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'textRotation' => 90],
        ]);
        for ($m = 0; $m < 12; $m++) {
            $totalHeader = self::huruf(self::KOLOM_MULAI + (self::BLOK_BULAN * $m) + 12) . '3';
            $sheet->getStyle($totalHeader)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GREY);
        }
        $sheet->getRowDimension(2)->setRowHeight(28);
        $sheet->getRowDimension(3)->setRowHeight(110);

        // 6. Garis tabel untuk seluruh area tabel (baris 2 sampai baris terakhir)
        $sheet->getStyle("A2:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::BLACK]]],
        ]);

        // 7. Isi divisi (baris 4 sampai sebelum TOTAL): NO & DIVISION abu-abu, kolom TOTAL abu-abu
        $lastDiv = $lastRow - 1;
        $sheet->getStyle("A4:{$lastCol}{$lastDiv}")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A4:A{$lastDiv}")->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GREY);
        $sheet->getStyle("B4:B{$lastDiv}")->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GREY);
        $sheet->getStyle("B4:B{$lastDiv}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        for ($m = 0; $m < 12; $m++) {
            $totalCol = self::huruf(self::KOLOM_MULAI + (self::BLOK_BULAN * $m) + 12);
            $sheet->getStyle("{$totalCol}4:{$totalCol}{$lastDiv}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GREY);
        }
        $sheet->getStyle("{$lastCol}4:{$lastCol}{$lastDiv}")->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::GREY);

        // 8. Baris TOTAL bawah: biru, tebal
        $sheet->getStyle("A{$lastRow}:{$lastCol}{$lastRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'font' => ['bold' => true, 'color' => ['rgb' => self::BLACK]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Bekukan kolom NO & DIVISION serta baris judul & header
        $sheet->freezePane('C4');

        return [];
    }
}