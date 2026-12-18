<?php

namespace Tests\Feature;

use App\Imports\Verification\VerificationSixMonthImport;
use App\Imports\Verification\VerificationWorkbookRouter;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Tests\TestCase;

class VerificationSixMonthImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_both_periods_from_one_six_month_workbook(): void
    {
        Verification::create([
            'tool_name' => 'OLD PERIOD 1',
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tipe' => 'harian',
            'periode' => 1,
        ]);
        Verification::create([
            'tool_name' => 'OLD PERIOD 2',
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tipe' => 'harian',
            'periode' => 2,
        ]);
        $path = $this->makeWorkbook();

        try {
            $route = VerificationWorkbookRouter::route($path);
            $this->assertSame('VERIF. 6 MONT rev.04', $route['six_month']['title']);

            $counts = VerificationSixMonthImport::run($path, 2026, $route['six_month']['index']);
        } finally {
            @unlink($path);
        }

        $this->assertSame([1 => 1, 2 => 1], $counts);
        $this->assertDatabaseMissing('verifikasis', ['tool_name' => 'OLD PERIOD 1']);
        $this->assertDatabaseMissing('verifikasis', ['tool_name' => 'OLD PERIOD 2']);
        $this->assertDatabaseHas('verifikasis', [
            'tool_name' => 'PRESSURE GAUGE',
            'tahun' => 2026,
            'periode' => 1,
            'qa_1' => 2,
            'qa_1_2' => 1,
            'total' => 3,
        ]);
        $this->assertDatabaseHas('verifikasis', [
            'tool_name' => 'TORQUE WRENCH',
            'tahun' => 2026,
            'periode' => 2,
            'qa_1' => 4,
            'qa_1_2' => 3,
            'total' => 7,
        ]);
    }

    public function test_incomplete_workbook_does_not_replace_existing_period_data(): void
    {
        Verification::create([
            'tool_name' => 'KEEP EXISTING',
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tipe' => 'harian',
            'periode' => 1,
        ]);
        $path = $this->makeWorkbook(false);

        try {
            VerificationSixMonthImport::run($path, 2026, 0);
            $this->fail('Workbook yang tidak memiliki Periode 2 seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Sheet 6 bulan harus berisi', $exception->getMessage());
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('verifikasis', [
            'tool_name' => 'KEEP EXISTING',
            'tahun' => 2026,
            'periode' => 1,
        ]);
    }

    public function test_admin_can_upload_both_periods_once_from_the_monthly_import_page(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $path = $this->makeWorkbook();

        try {
            $upload = UploadedFile::fake()->createWithContent('verification.xlsx', file_get_contents($path));
            $this->actingAs($admin)
                ->post(route('verifikasi.import.store'), [
                    'tahun' => 2026,
                    'mode' => 'harian',
                    'company' => 'HAMATETSU',
                    'file' => $upload,
                ])
                ->assertRedirect(route('verifikasi.index', [
                    'tahun' => 2026,
                    'mode' => 'harian',
                    'company' => 'HAMATETSU',
                ]))
                ->assertSessionHas('success', 'Periode 1: 1 alat, Periode 2: 1 alat berhasil di-import.');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseCount('verifikasis', 2);
        $this->get(route('verifikasi.index', [
            'tahun' => 2026,
            'mode' => 'harian',
            'company' => 'HAMATETSU',
            'periode' => 1,
        ]))
            ->assertOk()
            ->assertSee('PRESSURE GAUGE')
            ->assertSee('Periode 1');
        $this->get(route('verifikasi.index', [
            'tahun' => 2026,
            'mode' => 'harian',
            'company' => 'HAMATETSU',
            'periode' => 2,
        ]))
            ->assertOk()
            ->assertSee('TORQUE WRENCH')
            ->assertSee('Periode 2');
    }

    private function makeWorkbook(bool $includeSecondPeriod = true): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('VERIF. 6 MONT rev.04');
        $rows = [
            ['PERIODE 1 : YEAR 2026'],
            ['NO', 'TOOL NAME', 'QA 1', 'QA 1.2'],
            [1, 'PRESSURE GAUGE', 2, 1],
            ['TOTAL'],
        ];

        if ($includeSecondPeriod) {
            $rows[] = [];
            $rows[] = ['PERIODE 2 : YEAR 2026'];
            $rows[] = ['NO', 'TOOL NAME', 'QA 1', 'QA 1.2'];
            $rows[] = [1, 'TORQUE WRENCH', 4, 3];
            $rows[] = ['TOTAL'];
        }

        $sheet->fromArray($rows, null, 'A1');
        $temporaryPath = tempnam(sys_get_temp_dir(), 'verification-six-month-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Tidak dapat membuat file workbook sementara.');
        }

        $path = $temporaryPath . '.xlsx';
        unlink($temporaryPath);
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
