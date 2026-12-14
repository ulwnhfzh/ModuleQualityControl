<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Verification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Tests\TestCase;

class VerificationNissoAnnualImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_nisso_period_months_and_view_annual_schedule(): void
    {
        /** @var User $admin */
        $admin = User::factory()->createOne(['role' => 'admin']);
        Verification::create([
            'tool_name' => 'OLD NISSO ANNUAL',
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'tipe' => 'bulanan',
        ]);
        Verification::create([
            'tool_name' => 'NISSO DATE SCHEDULE',
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'tipe' => 'harian',
            'tanggal' => '2026-01-15',
        ]);
        Verification::create([
            'tool_name' => 'HAMATETSU ANNUAL',
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tipe' => 'bulanan',
        ]);

        $path = $this->makeWorkbook();

        try {
            $upload = UploadedFile::fake()->createWithContent('nisso-2026.xlsx', file_get_contents($path));

            $this->actingAs($admin)
                ->post(route('verifikasi.import.store'), [
                    'tahun' => 2026,
                    'mode' => 'harian',
                    'company' => 'NISSO GIKEN',
                    'file' => $upload,
                ])
                ->assertRedirect(route('verifikasi.index', [
                    'tahun' => 2026,
                    'mode' => 'bulanan',
                    'company' => 'NISSO GIKEN',
                ]))
                ->assertSessionHas('success', '5 alat NISSO GIKEN berhasil di-import.');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseMissing('verifikasis', ['tool_name' => 'OLD NISSO ANNUAL']);
        $this->assertDatabaseHas('verifikasis', [
            'tool_name' => 'BASE',
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'tipe' => 'bulanan',
            'jan' => 1,
            'jun' => 0,
            'jul' => 1,
            'dec' => 0,
            'total' => 10,
        ]);
        $this->assertDatabaseHas('verifikasis', ['tool_name' => 'NISSO DATE SCHEDULE']);
        $this->assertDatabaseHas('verifikasis', ['tool_name' => 'HAMATETSU ANNUAL']);

        $this->actingAs($admin)
            ->get(route('verifikasi.index', [
                'tahun' => 2026,
                'mode' => 'bulanan',
                'company' => 'NISSO GIKEN',
            ]))
            ->assertOk()
            ->assertSee('BASE')
            ->assertSee('HEIGHT MASTER')
            ->assertSee('Jadwal Tahunan NISSHO GIKEN');

        $this->get(route('verifikasi.index', [
            'tahun' => 2026,
            'mode' => 'harian',
            'company' => 'NISSO GIKEN',
        ]))
            ->assertOk()
            ->assertSee('BASE')
            ->assertDontSee('NISSO DATE SCHEDULE')
            ->assertDontSee('📆 Bulanan');
    }

    private function makeWorkbook(): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('2026');
        $sheet->setCellValue('A5', 'PERIODE : YEAR 2026');
        $sheet->setCellValue('K5', 'TO : PT NISSHO GIKEN');
        $sheet->fromArray(
            ['NO', 'TOOL NAME', 'PERIODE 1', null, null, null, null, null, null, 'PERIODE 2'],
            null,
            'A7',
        );
        $sheet->fromArray(
            [null, null, 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'QTY', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC', 'QTY'],
            null,
            'A8',
        );

        $rows = [
            [1, 'BASE', 1, 1, 1, 1, 1, 0, 5, 1, 1, 1, 1, 1, 0, 5],
            [2, 'HEIGHT MASTER', 1, 1, 2, 1, 1, 1, 7, 1, 1, 2, 1, 1, 1, 7],
            [3, 'MASTER TIMBANGAN', 1, 0, 0, 0, 0, 0, 1, 1, 0, 0, 0, 0, 0, 1],
            [4, 'PLUGE GAUGE', 1, 2, 1, 2, 1, 2, 9, 1, 2, 1, 2, 1, 2, 9],
            [5, 'TAPER ARBOR', 0, 0, 0, 0, 1, 0, 1, 0, 0, 0, 0, 1, 0, 1],
        ];
        $sheet->fromArray($rows, null, 'A9');
        $sheet->setCellValue('A14', 'TOTAL');

        $colorSheet = $spreadsheet->createSheet();
        $colorSheet->setTitle('WARNA VERIF');
        $colorSheet->fromArray([
            ['TOOL NAME', 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'],
            ['NOT FOR WEB', 9, 9, 9, 9, 9, 9, 9, 9, 9, 9, 9, 9],
        ], null, 'A1');

        $temporaryPath = tempnam(sys_get_temp_dir(), 'verification-nisso-annual-');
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
