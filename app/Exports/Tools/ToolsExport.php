<?php

namespace App\Exports\Tools;

use App\Exports\Shared\DocumentBlockLayout;
use App\Models\Tool;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ToolsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithEvents, WithTitle
{
    /** Jumlah data per blok sebelum dibuat blok baru di bawahnya. */
    private const ROWS_PER_BLOCK = 40;

    /** Indeks kolom angka pertama (0-based): kolom 0 = No, 1 = Tool Name, 2 = QA 1. */
    private const FIRST_NUMERIC_INDEX = 2;

    protected string $tahun;
    protected string $kategori;
    protected $tools;
    private int $mapNo = 0;

    public function __construct(string $tahun, string $kategori)
    {
        $this->tahun = $tahun;
        $this->kategori = $kategori;
    }

    public function title(): string
    {
        return $this->kategori;
    }

    public function collection()
    {
        $this->tools = Tool::where('tahun', $this->tahun)
            ->where('category', $this->kategori)
            ->orderBy('tool_name', 'asc')
            ->get();

        return $this->tools;
    }

    public function headings(): array
    {
        return [
            'No', 'Tool Name',
            'QA 1', 'QA 1.2', 'QA 2', 'QA INC', 'QA INSP',
            'PPIC 1', 'PPIC 2', 'LINE SCC',
            'P1', 'P2', 'P3', 'P5', 'P6', 'P7', 'P8', 'ENG',
            'Total'
        ];
    }

    public function map($tool): array
    {
        return $this->rowValues($tool, ++$this->mapNo);
    }

    /** Nilai satu baris data, dipakai oleh map() dan oleh penulisan blok. */
    private function rowValues($tool, int $no): array
    {
        return [
            $no,
            strtoupper($tool->tool_name),
            (int) ($tool->qa_1 ?? 0),
            (int) ($tool->qa_1_2 ?? 0),
            (int) ($tool->qa_2 ?? 0),
            (int) ($tool->qa_inc ?? 0),
            (int) ($tool->qa_insp ?? 0),
            (int) ($tool->ppic_1 ?? 0),
            (int) ($tool->ppic_2 ?? 0),
            (int) ($tool->line_scc ?? 0),
            (int) ($tool->p1 ?? 0),
            (int) ($tool->p2 ?? 0),
            (int) ($tool->p3 ?? 0),
            (int) ($tool->p5 ?? 0),
            (int) ($tool->p6 ?? 0),
            (int) ($tool->p7 ?? 0),
            (int) ($tool->p8 ?? 0),
            (int) ($tool->eng ?? 0),
            (int) ($tool->total ?? 0),
        ];
    }

    /**
     * Styling ditangani sepenuhnya di registerEvents() oleh DocumentBlockLayout,
     * supaya tampilannya sama dengan contoh Excel.
     */
    public function styles(Worksheet $sheet)
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $rows = [];
                $no = 0;
                foreach ($this->tools as $tool) {
                    $rows[] = $this->rowValues($tool, ++$no);
                }

                DocumentBlockLayout::render(
                    $sheet,
                    $this->headings(),
                    $rows,
                    'DAFTAR INDUK ALAT UKUR',
                    $this->tahun,
                    $this->kategori,
                    self::ROWS_PER_BLOCK,
                    self::FIRST_NUMERIC_INDEX
                );
            },
        ];
    }
}
