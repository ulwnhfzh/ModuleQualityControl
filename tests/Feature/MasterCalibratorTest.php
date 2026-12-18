<?php

namespace Tests\Feature;

use App\Exports\MasterCalibrator\MasterCalibratorExport;
use App\Models\MasterCalibrator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class MasterCalibratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_master_calibrator_pages_and_export_files(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        MasterCalibrator::create([
            'tahun' => 2026,
            'tool_name' => 'CALIBRATOR',
            'jan' => 'OK',
        ]);

        $this->actingAs($admin)
            ->withSession(['success' => 'Data berhasil disimpan.'])
            ->get(route('master-calibrator.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSee('data-auto-dismiss')
            ->assertSee('Data berhasil disimpan.');

        $this->get(route('master-calibrator.create', ['tahun' => 2026]))
            ->assertOk();

        $this->get(route('master-calibrator.import.form', ['tahun' => 2026]))
            ->assertOk();

        $this->get(route('master-calibrator.export', ['tahun' => 2026]))
            ->assertOk()
            ->assertDownload('master-kalibrator-2026.xlsx');

        $pdf = $this->get(route('master-calibrator.export.pdf', ['tahun' => 2026]));
        $pdf->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('master-kalibrator-2026.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_machine_and_master_categories_keep_the_external_type_selector_visible(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([
            route('mesin.index', ['tahun' => 2026]),
            route('master-calibrator.index', ['tahun' => 2026]),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('id="jenis-kalibrasi"', false)
                ->assertSee('<option value="eksternal" selected>Kalibrasi Eksternal</option>', false)
                ->assertSee('KATEGORI');
        }
    }

    public function test_admin_can_create_update_and_delete_master_calibrator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post(route('master-calibrator.store'), [
            'tahun' => 2026,
            'tool_name' => 'calibrator one',
            'type' => 'Digital',
            'jan' => 'OK',
        ])->assertRedirect(route('master-calibrator.index', ['tahun' => 2026]));

        $item = MasterCalibrator::query()->firstOrFail();
        $this->assertSame('CALIBRATOR ONE', $item->tool_name);

        $this->get(route('master-calibrator.edit', $item))->assertOk();

        $this->put(route('master-calibrator.update', $item), [
            'tahun' => 2026,
            'tool_name' => 'calibrator updated',
            'type' => 'Analog',
            'jan' => 'NG',
        ])->assertRedirect(route('master-calibrator.index', ['tahun' => 2026]));

        $this->assertDatabaseHas('master_calibrators', [
            'id' => $item->id,
            'tool_name' => 'CALIBRATOR UPDATED',
            'jan' => 'NG',
        ]);

        $this->delete(route('master-calibrator.destroy', $item))
            ->assertRedirect(route('master-calibrator.index', ['tahun' => 2026]));

        $this->assertDatabaseMissing('master_calibrators', ['id' => $item->id]);
    }

    public function test_admin_can_import_master_calibrator_workbook(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $workbook = new Spreadsheet;
        $otherSheet = $workbook->getActiveSheet();
        $otherSheet->setTitle('Machine');
        $otherSheet->fromArray([['TOOL NAME', 'MACHINE MODEL', 'NEXT DATE'], ['PRESS', 'MODEL A', '2026-10-10']]);

        $masterSheet = $workbook->createSheet();
        $masterSheet->setTitle('Master Kalibrator');
        $masterSheet->fromArray([
            ['MASTER KALIBRATOR'],
            [],
            ['NO', 'TOOL NAME', 'TYPE', 'SIZE', 'NUMBER SERI', 'NUMBER REG', 'PART NAME', 'PART NUMBER', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC', 'NOTE'],
            [1, 'CALIBRATOR A', 'DIGITAL', '10MM', 'SER-1', 'REG-1', 'PART A', 'PART-1', 'OK', null, null, null, null, null, null, null, null, null, null, null, 'CHECKED'],
        ]);
        $secondMasterSheet = $workbook->createSheet();
        $secondMasterSheet->setTitle('Master Kalibrator 2');
        $secondMasterSheet->fromArray([
            [],
            [],
            ['NO', 'TOOL NAME', 'TYPE', 'SIZE', 'NUMBER SERI', 'NUMBER REG', 'PART NAME', 'PART NUMBER', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC', 'NOTE'],
            [1, 'CALIBRATOR B', 'ANALOG', '20MM', 'SER-2', 'REG-2', 'PART B', 'PART-2', 'NG', null, null, null, null, null, null, null, null, null, null, null, 'REPAIR'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'master-calibrator-');
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        try {
            $upload = UploadedFile::fake()->createWithContent('master.xlsx', file_get_contents($path));
            $this->actingAs($admin)
                ->post(route('master-calibrator.import'), [
                    'tahun' => 2026,
                    'file' => $upload,
                ])
                ->assertRedirect(route('master-calibrator.index', ['tahun' => 2026]))
                ->assertSessionHas('success');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('master_calibrators', [
            'tahun' => 2026,
            'tool_name' => 'CALIBRATOR A',
            'number_reg' => 'REG-1',
            'jan' => 'OK',
            'note' => 'CHECKED',
        ]);
        $this->assertDatabaseHas('master_calibrators', [
            'tahun' => 2026,
            'tool_name' => 'CALIBRATOR B',
            'number_reg' => 'REG-2',
            'jan' => 'NG',
            'note' => 'REPAIR',
        ]);
        $this->assertDatabaseMissing('master_calibrators', ['tool_name' => 'PRESS']);
    }

    public function test_import_matches_calibration_schedule_workbook_and_ignores_total_row(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->fromArray([
            [],
            [],
            [],
            ['PERIODE : YEAR 2026'],
            [],
            ['NO', 'TOOL NAME', "RETENTION \n CALIBRATION", 'START  CALIBRATION', 'NEXT  CALIBRATION', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC', 'QTY              (set)'],
            [1, 'CALIPER CHECKER', 3, 2023, 2026, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 0, '=SUM(F7:Q7)'],
            [2, 'DIAL GAUGE TESTER', 3, 2023, 2026, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1],
            [3, 'MICRO CHECKER', 3, 2023, 2026, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 1],
            [4, 'HEIGHT GAUGE CHECKER', 5, 2026, 2026, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 1],
            [5, '3-WIRE UNITS', 2, 2023, 2027, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 1],
            [6, 'BLOCK GAUGE                          (GRADE 0)', 5, 2023, 2028, 0, 0, 0, 0, 0, 1, 1, 0, 0, 0, 0, 0, 2],
            [7, 'MASTER TIMBANGAN', 5, 2023, 2028, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 0, 2],
            ['TOTAL', null, null, null, null, 0, 0, 0, 1, 1, 1, 1, 1, 1, 1, 1, 1, 9],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'master-calibrator-schedule-');
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        try {
            $upload = UploadedFile::fake()->createWithContent('schedule.xlsx', file_get_contents($path));
            $this->actingAs($admin)
                ->post(route('master-calibrator.import'), [
                    'tahun' => 2026,
                    'file' => $upload,
                ])
                ->assertRedirect(route('master-calibrator.index', ['tahun' => 2026]))
                ->assertSessionHas('success');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseCount('master_calibrators', 7);
        $this->assertDatabaseHas('master_calibrators', [
            'tahun' => 2026,
            'tool_name' => 'BLOCK GAUGE                          (GRADE 0)',
            'retention_calibration' => 5,
            'start_calibration' => '2023',
            'next_calibration' => '2028',
            'jun' => 1,
            'jul' => 1,
            'sort_order' => 6,
        ]);
        $this->assertDatabaseMissing('master_calibrators', ['tool_name' => 'TOTAL']);
        $this->assertFalse(Schema::hasColumn('master_calibrators', 'qty_set'));

        $this->get(route('master-calibrator.index', ['tahun' => 2026]))
            ->assertOk()
            ->assertSeeInOrder(['CALIPER CHECKER', 'DIAL GAUGE TESTER', 'MICRO CHECKER', 'HEIGHT GAUGE CHECKER', '3-WIRE UNITS', 'BLOCK GAUGE                          (GRADE 0)', 'MASTER TIMBANGAN'])
            ->assertSee('Retention Calibration')
            ->assertDontSee('QTY (set)')
            ->assertSee('TOTAL')
            ->assertSee('Dec');

        $this->get(route('master-calibrator.export', ['tahun' => 2026]))
            ->assertOk()
            ->assertDownload('master-kalibrator-2026.xlsx');
        $exportPath = tempnam(sys_get_temp_dir(), 'master-calibrator-export-');

        try {
            file_put_contents($exportPath, Excel::raw(new MasterCalibratorExport(2026), \Maatwebsite\Excel\Excel::XLSX));
            $exportedWorkbook = IOFactory::createReader('Xlsx')->load($exportPath);
            $exportedSheet = $exportedWorkbook->getActiveSheet();
            $this->assertSame('JADWAL KALIBRASI EKSTERNAL', $exportedSheet->getCell('C1')->getValue());
            $this->assertSame('Halaman', $exportedSheet->getCell('N1')->getValue());
            $this->assertSame('RETENTION CALIBRATION', $exportedSheet->getCell('C7')->getValue());
            $this->assertSame('DEC', $exportedSheet->getCell('Q7')->getValue());
            $this->assertSame('TOTAL', $exportedSheet->getCell('A15')->getValue());
            $this->assertSame('=SUM(Q8:Q14)', $exportedSheet->getCell('Q15')->getValue());
            $this->assertSame('R', $exportedSheet->getHighestColumn());
        } finally {
            @unlink($exportPath);
        }
    }

    public function test_import_maps_common_excel_header_aliases_to_existing_fields(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $workbook = new Spreadsheet;
        $workbook->getActiveSheet()->fromArray([
            ['NO', 'TOOL NAME', 'TOOL TYPE', 'SPECIFICATION', 'SERIAL NUMBER', 'REGISTRATION NUMBER', 'PART NAME', 'PART NO', 'JAN'],
            [1, 'CALIBRATOR A', 'DIGITAL', '10MM', 'SER-1', 'REG-1', 'PART A', 'PART-1', 'OK'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'master-calibrator-aliases-');
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        try {
            $upload = UploadedFile::fake()->createWithContent('aliases.xlsx', file_get_contents($path));
            $this->actingAs($admin)
                ->post(route('master-calibrator.import'), [
                    'tahun' => 2026,
                    'file' => $upload,
                ])
                ->assertRedirect(route('master-calibrator.index', ['tahun' => 2026]))
                ->assertSessionHas('success');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('master_calibrators', [
            'tahun' => 2026,
            'tool_name' => 'CALIBRATOR A',
            'type' => 'DIGITAL',
            'size' => '10MM',
            'number_seri' => 'SER-1',
            'number_reg' => 'REG-1',
            'part_name' => 'PART A',
            'part_number' => 'PART-1',
            'jan' => 'OK',
        ]);
    }

    public function test_import_rejects_fractional_schedule_counts_instead_of_truncating_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $workbook = new Spreadsheet;
        $workbook->getActiveSheet()->fromArray([
            ['NO', 'TOOL NAME', 'RETENTION CALIBRATION', 'START CALIBRATION', 'NEXT CALIBRATION', 'JAN'],
            [1, 'CALIBRATOR A', 3, 2023, 2026, 0.5],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'master-calibrator-invalid-');
        (new Xlsx($workbook))->save($path);
        $workbook->disconnectWorksheets();

        try {
            $upload = UploadedFile::fake()->createWithContent('invalid-schedule.xlsx', file_get_contents($path));
            $this->actingAs($admin)
                ->post(route('master-calibrator.import'), [
                    'tahun' => 2026,
                    'file' => $upload,
                ])
                ->assertSessionHas('error', 'Import gagal: Nilai JAN untuk CALIBRATOR A harus berupa bilangan bulat.');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseCount('master_calibrators', 0);
    }
}
