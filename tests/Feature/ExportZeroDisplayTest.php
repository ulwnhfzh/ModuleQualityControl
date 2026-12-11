<?php

namespace Tests\Feature;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportZeroDisplayTest extends TestCase
{
    public function test_excel_exports_preserve_numeric_zero_values(): void
    {
        $export = new class implements FromArray {
            public function array(): array
            {
                return [[1, 0, '=1+1']];
            }
        };
        $path = tempnam(sys_get_temp_dir(), 'excel-zero-');

        try {
            file_put_contents($path, Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));
            $spreadsheet = IOFactory::load($path);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertEquals(0, $sheet->getCell('B1')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('B1')->getDataType());
            $this->assertSame('=1+1', $sheet->getCell('C1')->getValue());
        } finally {
            if (isset($spreadsheet)) {
                $spreadsheet->disconnectWorksheets();
            }
            unlink($path);
        }
    }
}
