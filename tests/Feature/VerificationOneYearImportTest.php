<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Tests\TestCase;

class VerificationOneYearImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_uploading_annual_mode_imports_only_the_one_year_sheet(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $path = $this->makeWorkbook();

        try {
            $upload = UploadedFile::fake()->createWithContent('verification.xlsx', file_get_contents($path));

            $this->actingAs($admin)
                ->post(route('verifikasi.import.store'), [
                    'tahun' => 2026,
                    'mode' => 'bulanan',
                    'company' => 'HAMATETSU',
                    'file' => $upload,
                ])
                ->assertRedirect(route('verifikasi.index', [
                    'tahun' => 2026,
                    'mode' => 'bulanan',
                    'company' => 'HAMATETSU',
                ]))
                ->assertSessionHas('success', '1 baris berhasil di-import.');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseCount('verifikasis', 1);
        $this->assertDatabaseHas('verifikasis', [
            'tool_name' => 'ANNUAL TOOL',
            'tahun' => 2026,
            'tipe' => 'bulanan',
            'jan' => 1,
            'dec' => 12,
            'total' => 78,
        ]);
        $this->assertDatabaseMissing('verifikasis', ['tool_name' => 'SIX MONTH TOOL']);
        $this->assertDatabaseMissing('verifikasis', ['tool_name' => 'DUPLICATE TOOL']);
        $this->assertDatabaseMissing('verifikasis', ['tool_name' => 'COLOR SHEET TOOL']);

        $this->actingAs($admin)
            ->get(route('verifikasi.index', [
                'tahun' => 2026,
                'mode' => 'bulanan',
                'company' => 'HAMATETSU',
            ]))
            ->assertOk()
            ->assertSee('ANNUAL TOOL')
            ->assertDontSee('Belum ada data tahunan');
    }

    private function makeWorkbook(): string
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()
            ->setTitle('WARNA VERIF rev.04');
        $spreadsheet->getActiveSheet()->fromArray([
            ['TOOL NAME', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'],
            ['COLOR SHEET TOOL', 99, 99, 99, 99, 99, 99, 99, 99, 99, 99, 99, 99],
        ], null, 'A1');

        $sixMonth = $spreadsheet->createSheet();
        $sixMonth->setTitle('VERIF. 6 MONT rev.04');
        $sixMonth->fromArray([
            ['PERIODE 1 : YEAR 2026'],
            ['NO', 'TOOL NAME', 'QA 1'],
            [1, 'SIX MONTH TOOL', 5],
        ], null, 'A1');

        $annual = $spreadsheet->createSheet();
        $annual->setTitle('VERIF. 1 YEAR rev.04');
        $annual->fromArray($this->annualRows('ANNUAL TOOL'), null, 'A1');

        $duplicate = $spreadsheet->createSheet();
        $duplicate->setTitle('act');
        $duplicate->fromArray($this->annualRows('DUPLICATE TOOL'), null, 'A1');

        $temporaryPath = tempnam(sys_get_temp_dir(), 'verification-one-year-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Tidak dapat membuat file workbook sementara.');
        }

        $path = $temporaryPath . '.xlsx';
        unlink($temporaryPath);
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    private function annualRows(string $toolName): array
    {
        return [
            ['TOOL NAME', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'],
            [$toolName, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
        ];
    }
}
