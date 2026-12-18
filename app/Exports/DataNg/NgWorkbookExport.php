<?php

namespace App\Exports\DataNg;

use App\Models\ToolDefect;
use App\Models\ListUpNg;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCharts;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use RuntimeException;
use ZipArchive;

/**
 * File Excel List Up NG dalam satu file (tiga sheet):
 * 1. LIST UP NG  -> ListUpNgExport
 * 2. Data NG     -> ToolDefectsExport
 * 3. Grafik NG   -> NgGrafikSheet (di file ini)
 *
 * Garis persen pada grafik ditambahkan oleh tambahGarisPersen() setelah file dibuat.
 */
class NgWorkbookExport implements WithMultipleSheets
{
    private const AX_KATEGORI = '500001';
    private const AX_PERSEN = '500002';

    public function __construct(
        private readonly int $tahun,
        private readonly ?string $division = null,
        private readonly ?string $categoryNg = null,
        private readonly ?string $bulan = null,
    ) {
    }

    public function sheets(): array
    {
        return [
            new ListUpNgExport($this->tahun, $this->division, $this->categoryNg, $this->bulan),
            new ToolDefectsExport($this->tahun),
            new NgGrafikSheet($this->tahun),
        ];
    }


    public static function tambahGarisPersen(string $xlsx): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ngxlsx');
        file_put_contents($tmp, $xlsx);

        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) {
            unlink($tmp);
            throw new RuntimeException('Gagal membuka file Excel untuk menambahkan garis persen.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = $zip->getNameIndex($i);
            if (! preg_match('#^xl/charts/chart\d+\.xml$#', $nama)) {
                continue;
            }
            $xml = $zip->getFromIndex($i);
            $baru = self::tambahGarisPersenKeXml($xml);
            if ($baru !== $xml) {
                $zip->addFromString($nama, $baru);
            }
        }

        $zip->close();
        $hasil = file_get_contents($tmp);
        unlink($tmp);

        return $hasil;
    }

    private static function tambahGarisPersenKeXml(string $xml): string
    {
        // Garis bantu horizontal di dalam diagram (sumbu nilai kiri), seperti contoh.
        if (str_contains($xml, '<c:barChart>') && ! str_contains($xml, 'majorGridlines')) {
            $posisiValAx = strpos($xml, '<c:valAx>');
            if ($posisiValAx !== false
                && preg_match('#<c:axPos val="[^"]*"/>#', $xml, $m, PREG_OFFSET_CAPTURE, $posisiValAx)) {
                $akhir = $m[0][1] + strlen($m[0][0]);
                $xml = substr($xml, 0, $akhir)
                    . '<c:majorGridlines><c:spPr><a:ln w="6350"><a:solidFill><a:srgbClr val="D9D9D9"/></a:solidFill></a:ln></c:spPr></c:majorGridlines>'
                    . substr($xml, $akhir);
            }
        }

        // Bingkai diagram: garis biru di sekeliling setiap grafik, seperti contoh.
        if (str_contains($xml, 'Grafik NG') && str_contains($xml, '<c:barChart>')) {
            $xml = str_replace(
                '</c:chart><c:spPr><a:ln/></c:spPr>',
                '</c:chart><c:spPr><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill>'
                . '<a:ln w="9525"><a:solidFill><a:srgbClr val="4F81BD"/></a:solidFill></a:ln></c:spPr>',
                $xml
            );
        }

        if (! str_contains($xml, '<c:barChart>') || ! str_contains($xml, 'Grafik NG') || str_contains($xml, '<c:lineChart>')) {
            return $xml;
        }

        // Rentang nilai (kolom B) dan kategori dari seri batang.
        if (! preg_match('#<c:val>\s*<c:numRef>\s*<c:f>([^<]+)</c:f>#', $xml, $nilai)) {
            return $xml;
        }
        if (! preg_match('#<c:cat>.*?</c:cat>#s', $xml, $kategori)) {
            return $xml;
        }

        $refPersen = str_replace('$AB$', '$AC$', $nilai[1]);

        $garis = '<c:lineChart><c:grouping val="standard"/><c:varyColors val="0"/>'
            . '<c:ser><c:idx val="1"/><c:order val="1"/>'
            . '<c:tx><c:v>% dari total</c:v></c:tx>'
            . '<c:spPr><a:ln w="28575" cap="rnd"><a:solidFill><a:srgbClr val="C00000"/></a:solidFill><a:round/></a:ln></c:spPr>'
            . '<c:marker><c:symbol val="circle"/><c:size val="5"/></c:marker>'
            . '<c:dLbls><c:numFmt formatCode="0%" sourceLinked="0"/>'
            . '<c:spPr><a:solidFill><a:srgbClr val="DCE6F2"/></a:solidFill>'
            . '<a:ln w="6350"><a:solidFill><a:srgbClr val="4F81BD"/></a:solidFill></a:ln></c:spPr>'
            . '<c:dLblPos val="ctr"/>'
            . '<c:showLegendKey val="0"/><c:showVal val="1"/><c:showCatName val="0"/>'
            . '<c:showSerName val="0"/><c:showPercent val="0"/><c:showBubbleSize val="0"/></c:dLbls>'
            . $kategori[0]
            . '<c:val><c:numRef><c:f>' . $refPersen . '</c:f></c:numRef></c:val>'
            . '<c:smooth val="0"/></c:ser>'
            . '<c:marker val="1"/>'
            . '<c:axId val="' . self::AX_KATEGORI . '"/><c:axId val="' . self::AX_PERSEN . '"/>'
            . '</c:lineChart>';

        $sumbu = '<c:catAx><c:axId val="' . self::AX_KATEGORI . '"/><c:scaling><c:orientation val="minMax"/></c:scaling>'
            . '<c:delete val="1"/><c:axPos val="b"/><c:majorTickMark val="none"/><c:minorTickMark val="none"/>'
            . '<c:tickLblPos val="nextTo"/><c:crossAx val="' . self::AX_PERSEN . '"/><c:crosses val="autoZero"/>'
            . '<c:auto val="1"/><c:lblAlgn val="ctr"/><c:lblOffset val="100"/><c:noMultiLvlLbl val="0"/></c:catAx>'
            . '<c:valAx><c:axId val="' . self::AX_PERSEN . '"/><c:scaling><c:orientation val="minMax"/><c:min val="0"/></c:scaling>'
            . '<c:delete val="0"/><c:axPos val="r"/><c:numFmt formatCode="0%" sourceLinked="0"/>'
            . '<c:majorTickMark val="out"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/>'
            . '<c:crossAx val="' . self::AX_KATEGORI . '"/><c:crosses val="max"/><c:crossBetween val="between"/></c:valAx>';

        // Seri garis disisipkan setelah grafik batang; sumbu baru setelah sumbu terakhir yang sudah ada.
        // str_replace (bukan preg_replace) agar tanda $ pada referensi sel tidak diartikan sebagai backreference.
        // Label nilai batang dibuat kotak kuning dengan garis hitam, seperti contoh.
        $xml = str_replace(
            '<c:dLbls><c:showVal val="1"/></c:dLbls>',
            '<c:dLbls><c:spPr><a:solidFill><a:srgbClr val="FFFF00"/></a:solidFill>'
            . '<a:ln w="6350"><a:solidFill><a:srgbClr val="000000"/></a:solidFill></a:ln></c:spPr>'
            . '<c:dLblPos val="outEnd"/>'
            . '<c:showLegendKey val="0"/><c:showVal val="1"/><c:showCatName val="0"/>'
            . '<c:showSerName val="0"/><c:showPercent val="0"/><c:showBubbleSize val="0"/></c:dLbls>',
            $xml
        );
        $xml = str_replace('</c:barChart>', '</c:barChart>' . $garis, $xml);

        $posisiValAx = strrpos($xml, '</c:valAx>');
        if ($posisiValAx === false) {
            return $xml;
        }
        $posisiValAx += strlen('</c:valAx>');

        return substr($xml, 0, $posisiValAx) . $sumbu . substr($xml, $posisiValAx);
    }
}

/**
 * Sheet "Grafik NG": grafik ANALISIS NG seperti halaman aplikasi.
 * Angka diambil dari rekap Data NG (tabel tool_defect dan tool_defect_details),
 * ditulis di kolom AA:AC yang disembunyikan. Persen dihitung sebagai rumus.
 */
class NgGrafikSheet implements FromArray, WithTitle, WithCharts, WithEvents, WithCustomStartCell
{
    private const SHEET = 'Grafik NG';

    /** Kolom data (tersembunyi): AA = label, AB = nilai, AC = persen dari total. */
    private const KOLOM_LABEL = 'AA';
    private const KOLOM_NILAI = 'AB';
    private const KOLOM_PERSEN = 'AC';
    private const START_CELL = 'AA1';

    /** Kategori: label tampilan dan kolom di ToolDefect (sama dengan ANALISIS NG). */
    private const KATEGORI = [
        'AUS' => 'aus', 'ERORR' => 'erorr', 'GOMPAL' => 'gompal', 'HILANG' => 'hilang',
        'KARAT' => 'karat', 'MACET' => 'macet', 'MIN STD' => 'min_std', 'OVER STD' => 'over_std',
        'PATAH' => 'patah', 'RUSAK' => 'rusak', 'SERET' => 'seret', 'LAIN LAIN' => 'lain_lain',
    ];

    private const BULAN = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
    private const BULAN_LABEL = [
        'JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE',
        'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DESEMBER',
    ];

    private int $tahun;

    /** @var array<int, array{judul: string, awal: int, akhir: int, warna: string}> */
    private array $blok = [];

    public function __construct(int $tahun)
    {
        $this->tahun = $tahun;
    }

    public function title(): string
    {
        return self::SHEET;
    }

    public function startCell(): string
    {
        return self::START_CELL;
    }

    public function array(): array
    {
        $this->blok = [];
        $data = ToolDefect::where('tahun', $this->tahun)->get();

        // 1. Jenis kerusakan: total per kategori, diurutkan dari terbesar.
        $kategori = [];
        foreach (self::KATEGORI as $label => $kolom) {
            $kategori[] = [$label, (int) $data->sum($kolom)];
        }
        usort($kategori, fn ($a, $b) => $b[1] <=> $a[1]);

        // 2. Frekuensi per bulan: jumlah semua kategori pada bulan itu.
        $bulan = [];
        foreach (self::BULAN as $i => $kode) {
            $total = 0;
            foreach ($data->where('bulan', $kode) as $row) {
                foreach (self::KATEGORI as $kolom) {
                    $total += (int) $row->$kolom;
                }
            }
            $bulan[] = [self::BULAN_LABEL[$i], $total];
        }

        // 3. Kontribusi divisi: total semua kategori per divisi, diurutkan dari terbesar.
        $divisi = [];
        foreach (ToolDefect::DIVISIONS as $nama) {
            $total = 0;
            foreach ($data->where('division', $nama) as $row) {
                foreach (self::KATEGORI as $kolom) {
                    $total += (int) $row->$kolom;
                }
            }
            $divisi[] = [$nama, $total];
        }
        usort($divisi, fn ($a, $b) => $b[1] <=> $a[1]);

        // 4. Nama alat penyumbang NG terbanyak: dari tabel detail rekap, diurutkan dari terbesar.
        $alat = [];
        if (Schema::hasTable('tool_defect_details')) {
            $alat = DB::table('tool_defect_details')
                ->where('tahun', $this->tahun)
                ->select('tool_name', DB::raw('COUNT(*) as total'))
                ->groupBy('tool_name')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($r) => [$r->tool_name, (int) $r->total])
                ->all();
        }

        $rows = [];
        $rows = $this->tambahBlok($rows, 'JENIS KERUSAKAN', '00B050', $kategori);
        $rows = $this->tambahBlok($rows, 'FREKUENSI NG PER BULAN', '4F81BD', $bulan);
        $rows = $this->tambahBlok($rows, 'KONTRIBUSI DIVISI', 'D99694', $divisi);
        $rows = $this->tambahBlok($rows, 'NAMA ALAT PENYUMBANG NG TERBANYAK', 'FFFF00', $alat);

        return $rows;
    }

    /** Dipanggil oleh Laravel Excel. Empat grafik kolom + garis persen (ditambahkan setelah file dibuat). */
    public function charts(): array
    {
        $sheetRef = "'" . self::SHEET . "'";

        // Posisi 2x2 seperti halaman aplikasi: kiri-atas bulan, kanan-atas divisi,
        // kiri-bawah kategori, kanan-bawah nama alat.
        $posisi = [
            0 => ['A22', 'I41', 'JENIS ALAT UKUR NG TAHUN ' . $this->tahun],
            1 => ['A2', 'I20', 'FREKUENSI ALAT UKUR NG PERBULAN TAHUN ' . $this->tahun],
            2 => ['K2', 'S20', 'PRODUKSI PENYUMBANG ALAT UKUR NG TERBANYAK TAHUN ' . $this->tahun],
            3 => ['K22', 'S41', 'JENIS ALAT UKUR NG ALL DEPARTEMENT TAHUN ' . $this->tahun],
        ];

        $grafik = [];
        foreach ($this->blok as $i => $blok) {
            [$kiriAtas, $kananBawah, $judul] = $posisi[$i];
            $grafik[] = $this->buatChart(
                'chart_' . $i,
                $judul,
                $sheetRef,
                $blok['awal'],
                $blok['akhir'],
                $blok['warna'],
                $kiriAtas,
                $kananBawah
            );
        }

        return $grafik;
    }

    /** Data disembunyikan; judul panel biru di baris 1, tanpa garis kisi. */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setShowGridlines(false);
                $sheet->getPageSetup()
                    ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
                    ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)
                    ->setFitToPage(true)
                    ->setFitToWidth(1)
                    ->setFitToHeight(1)
                    ->setPrintArea('A1:S41');
                $sheet->getSheetView()->setView(\PhpOffice\PhpSpreadsheet\Worksheet\SheetView::SHEETVIEW_PAGE_BREAK_PREVIEW);
                $sheet->getSheetView()->setZoomScale(75);
                $sheet->getSheetView()->setZoomScaleNormal(75);
                foreach (['AA', 'AB', 'AC'] as $kolom) {
                    $sheet->getColumnDimension($kolom)->setVisible(false);
                }

                $sheet->mergeCells('A1:S1');
                $sheet->setCellValue('A1', 'GRAFIK NG PERIODE JANUARI - DESEMBER ' . $this->tahun);
                $sheet->getStyle('A1:S1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '000000']],
                    'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '00B0F0']],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(30);
            },
        ];
    }

    /**
     * Menulis satu blok data: judul, header, dan baris data (label, nilai, persen).
     * Baris pemisah berisi [''] agar nomor baris selalu sesuai dengan rentang grafik.
     *
     * @param  array<int, array{0: string, 1: int}>  $data
     */
    private function tambahBlok(array $rows, string $judul, string $warna, array $data): array
    {
        if ($rows !== []) {
            $rows[] = [''];
        }
        $rows[] = [$judul];
        $rows[] = ['LABEL', 'TOTAL NG', 'PERSEN'];
        $awal = count($rows) + 1;
        $akhir = $awal + count($data) - 1;

        foreach ($data as $i => [$label, $nilai]) {
            $nomor = $awal + $i;
            $rows[] = [
                $label,
                $nilai,
                '=IFERROR(' . self::KOLOM_NILAI . $nomor . '/SUM(' . self::KOLOM_NILAI . '$' . $awal . ':' . self::KOLOM_NILAI . '$' . $akhir . '),0)',
            ];
        }

        $this->blok[] = ['judul' => $judul, 'awal' => $awal, 'akhir' => $akhir, 'warna' => $warna];

        return $rows;
    }

    private function buatChart(string $nama, string $judul, string $sheetRef, int $awal, int $akhir, string $warna, string $kiriAtas, string $kananBawah): Chart
    {
        $jumlah = $akhir - $awal + 1;
        $label = $sheetRef . '!$' . self::KOLOM_LABEL . '$' . $awal . ':$' . self::KOLOM_LABEL . '$' . $akhir;
        $nilai = $sheetRef . '!$' . self::KOLOM_NILAI . '$' . $awal . ':$' . self::KOLOM_NILAI . '$' . $akhir;

        $nilaiSeries = [new DataSeriesValues('Number', $nilai, null, $jumlah)];
        $nilaiSeries[0]->setFillColor($warna);
        $lbl = new Layout();
        $lbl->setShowVal(true);
        $nilaiSeries[0]->setLabelLayout($lbl);

        $series = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_CLUSTERED,
            [0],
            [],
            [new DataSeriesValues('String', $label, null, $jumlah)],
            $nilaiSeries,
            DataSeries::DIRECTION_COL
        );

        $chart = new Chart(
            $nama,
            new Title($judul),
            null,
            new PlotArea(null, [$series]),
            false // data di kolom tersembunyi tetap ditampilkan
        );
        $chart->setTopLeftPosition($kiriAtas);
        $chart->setBottomRightPosition($kananBawah);

        return $chart;
    }
}