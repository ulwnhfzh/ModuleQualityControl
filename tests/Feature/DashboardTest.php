<?php

namespace Tests\Feature;

use App\Models\ExternalCalibrationListUp;
use App\Models\ExternalMachine;
use App\Models\ExternalMachineListUp;
use App\Models\ExternalMasterCalibratorListUp;
use App\Models\InternalVerificationSchedule;
use App\Models\MasterCalibrator;
use App\Models\Tool;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_operational_summary_instead_of_quick_links(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        /** @var User $admin */
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Perlu tindakan hari ini')
            ->assertSee('Penyumbang terbesar')
            ->assertSee('Aktivitas data terakhir')
            ->assertSee('Master Kalibrator Melewati Batas Waktu')
            ->assertSee('Machine Alat Ukur Eksternal Melewati Batas Waktu')
            ->assertSee('Small Tool Eksternal Melewati Batas Waktu')
            ->assertSee('Kalibrasi Internal')
            ->assertSee('Verifikasi reguler')
            ->assertSee('Verifikasi reguler')
            ->assertSee('Hasil pemeriksaan')
            ->assertDontSee('Pengingat & status tindak lanjut')
            ->assertDontSee('Order NG belum ditutup')
            ->assertDontSee('Akses Cepat');
    }

    public function test_dashboard_counts_expired_master_calibrators_machines_and_small_tools(): void
    {
        $today = Carbon::today();
        $year = $today->year;

        ExternalMasterCalibratorListUp::create([
            'tahun' => $year,
            'tool_name' => 'Expired calibrator',
            'next_calibration_date' => $today->copy()->subDay()->toDateString(),
        ]);
        ExternalMasterCalibratorListUp::create([
            'tahun' => $year,
            'tool_name' => 'Calibrator due day',
            'next_calibration_date' => $today->toDateString(),
        ]);

        ExternalMachineListUp::create([
            'tahun' => $year,
            'tool_name' => 'Expired machine',
            'next_calibration_date' => $today->copy()->subDay()->toDateString(),
        ]);
        ExternalMachineListUp::create([
            'tahun' => $year,
            'tool_name' => 'Machine due today',
            'next_calibration_date' => $today->toDateString(),
        ]);

        ExternalCalibrationListUp::create([
            'tahun' => $year,
            'tool_name' => 'Expired small tool',
            'next_calibration_date' => $today->copy()->subDay()->toDateString(),
        ]);
        ExternalCalibrationListUp::create([
            'tahun' => $year,
            'tool_name' => 'Small tool due today',
            'next_calibration_date' => $today->toDateString(),
        ]);

        $expired = app(DashboardService::class)->build($year)['expired'];

        $this->assertSame([
            'eksternal_small_tool' => 1,
            'eksternal_mesin' => 1,
            'eksternal_master' => 1,
            'kalibrasi_internal_hamatetsu' => 0,
            'kalibrasi_internal_nissho' => 0,
        ], $expired);
    }

    public function test_dashboard_achievement_includes_internal_verification_periods(): void
    {
        $year = Carbon::today()->year;
        $tool = Tool::create([
            'tool_name' => 'Internal verification tool',
            'category' => 'Small Tool',
            'tahun' => $year,
        ]);

        InternalVerificationSchedule::create([
            'tool_id' => $tool->id,
            'tahun' => $year,
            'company' => 'HAMATETSU',
            'tool_name' => $tool->tool_name,
            'period1_jgm' => 'OK',
            'period2_jgm' => 'NG',
        ]);

        $achievement = app(DashboardService::class)->build($year)['ringkasan']['pencapaian']['verifikasi_internal']['rekap'];

        $this->assertSame(1, $achievement['ok']);
        $this->assertSame(1, $achievement['ng']);
    }

    public function test_user_dashboard_shows_operational_summary_instead_of_shortcuts(): void
    {
        /** @var User $user */
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Perlu tindakan hari ini')
            ->assertSee('Penyumbang terbesar')
            ->assertDontSee('Aktivitas data terakhir')
            ->assertDontSee('Shortcut (Lihat Data)');
    }
}