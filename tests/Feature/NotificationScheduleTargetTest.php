<?php

namespace Tests\Feature;

use App\Models\Qc2Verification;
use App\Services\ScheduleExpiryNotifier;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationScheduleTargetTest extends TestCase
{
    use RefreshDatabase;

    public function test_qc2_expiry_notification_opens_and_targets_the_matching_schedule_row(): void
    {
        $schedule = Qc2Verification::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'shop' => 'QA 1',
            'tool_name' => 'QC2 TARGET TOOL',
            'next_verification_date' => '2026-01-04',
        ]);

        $item = app(ScheduleExpiryNotifier::class)
            ->dueItems(Carbon::parse('2026-01-01'))
            ->firstWhere('unique_key', "verif_qc2:{$schedule->id}");

        $this->assertNotNull($item);
        $this->assertStringEndsWith("#schedule-{$schedule->id}", $item->route_url);

        $this->get($item->route_url)
            ->assertOk()
            ->assertSee('id="schedule-' . $schedule->id . '"', false);
    }
}
