<?php

namespace Tests\Feature;

use App\Models\InternalVerificationSchedule;
use App\Models\Qc2Verification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VerificationAchievementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_dynamic_week_targets_per_tool_and_see_plan_actual_and_before(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin']);
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'shop' => 'QA 1',
            'period1_verification_date' => '2026-01-03',
        ]);
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'shop' => 'P5',
            'period1_verification_date' => '2026-01-10',
        ]);
        InternalVerificationSchedule::create([
            'tahun' => 2025,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'shop' => 'QA 1',
            'period1_verification_date' => '2026-01-12',
        ]);
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'period1_verification_date' => '2026-02-02',
        ]);

        $januaryWeeks = [
            ['from_day' => 1, 'to_day' => 5, 'target_qty' => 3],
            ['from_day' => 6, 'to_day' => 10, 'target_qty' => 4],
            ['from_day' => 11, 'to_day' => 15, 'target_qty' => 0],
            ['from_day' => 16, 'to_day' => 22, 'target_qty' => 0],
            ['from_day' => 23, 'to_day' => 31, 'target_qty' => 0],
        ];
        $this->actingAs($admin)
            ->post(route('verifikasi.achievement.targets.update'), [
                'tahun' => 2026,
                'company' => 'HAMATETSU',
                'tool' => 'CALIPER',
                'bulan' => 1,
                'annual_target' => 20,
                'annual_before' => 13,
                'monthly_target' => 10,
                'weeks' => [
                    $januaryWeeks[0] + ['before_qty' => 6],
                    $januaryWeeks[1] + ['before_qty' => 3],
                    $januaryWeeks[2] + ['before_qty' => 0],
                    $januaryWeeks[3] + ['before_qty' => 0],
                    $januaryWeeks[4] + ['before_qty' => 0],
                ],
            ])
            ->assertRedirect(route('verifikasi.achievement', ['tahun' => 2026, 'company' => 'HAMATETSU', 'tool' => 'CALIPER', 'bulan' => 1]));

        $this->assertDatabaseCount('achievement_week_periods', 5);
        $this->assertDatabaseHas('tool_targets', [
            'tool_name' => 'CALIPER',
            'tahun' => 2026,
            'bulan' => 1,
            'minggu_ke' => 0,
            'target_qty' => 10,
            'created_by' => $admin->getKey(),
        ]);
        $this->assertDatabaseHas('tool_targets', [
            'tool_name' => 'CALIPER',
            'tahun' => 2026,
            'bulan' => 0,
            'minggu_ke' => 0,
            'target_qty' => 20,
            'before_qty' => 13,
        ]);
        $this->assertDatabaseHas('tool_targets', [
            'tool_name' => 'CALIPER',
            'tahun' => 2026,
            'bulan' => 1,
            'minggu_ke' => 1,
            'target_qty' => 3,
            'before_qty' => 6,
        ]);

        $this->post(route('verifikasi.achievement.targets.update'), [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool' => 'CALIPER',
            'bulan' => 2,
            'annual_target' => 20,
            'annual_before' => 13,
            'monthly_target' => 5,
            'weeks' => [
                ['from_day' => 1, 'to_day' => 8, 'target_qty' => 5, 'before_qty' => 0],
                ['from_day' => 9, 'to_day' => 15, 'target_qty' => 0, 'before_qty' => 0],
                ['from_day' => 16, 'to_day' => 22, 'target_qty' => 0, 'before_qty' => 0],
                ['from_day' => 23, 'to_day' => 28, 'target_qty' => 0, 'before_qty' => 0],
            ],
        ])->assertRedirect(route('verifikasi.achievement', ['tahun' => 2026, 'company' => 'HAMATETSU', 'tool' => 'CALIPER', 'bulan' => 2]));

        $this->assertDatabaseCount('tool_targets', 12);

        $response = $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]))
            ->assertOk()
            ->assertSee('Atur rentang minggu dan target bulanan')
            ->assertSee('id="saveAchievementTargets"', false)
            ->assertSee('Kembali ke List Up')
            ->assertSee('name="annual_target"', false)
            ->assertSee('name="annual_before"', false)
            ->assertSee('data-week-field="target_qty"', false)
            ->assertSee('data-week-field="before_qty"', false)
            ->assertSee('name="weeks[0][before_qty]"', false)
            ->assertSeeInOrder([
                'PENCAPAIAN VERIFIKASI TAHUN 2026',
                'name="annual_target"',
                'name="annual_before"',
                '<table class="ach-table ach-qty-table">',
                'Periode 1 (Jan–Jun)',
                'Periode 2 (Jul–Des)',
            ], false)
            ->assertSeeInOrder([
                'data-week-title>PENCAPAIAN VERIFIKASI JAN MINGGU KE 1',
                'data-week-field="target_qty"',
                'data-week-field="before_qty"',
                '<table class="ach-table ach-qty-table">',
            ], false)
            ->assertSeeInOrder([
                'id="weekAchievementChart5"',
                'Atur rentang minggu dan target bulanan',
            ], false)
            ->assertViewHas('month', function (array $month): bool {
                return $month[1]['plan'] === 10
                    && $month[1]['actual'] === 2
                    && $month[1]['before'] === 8
                    && $month[1]['pct'] === 20.0
                    && $month[2]['plan'] === 5
                    && $month[2]['actual'] === 1;
            })
            ->assertViewHas('week', function (array $week): bool {
                return count($week) === 5
                    && $week[1]['plan'] === 3
                    && $week[1]['actual'] === 1
                    && $week[1]['before'] === 6
                    && $week[2]['plan'] === 4
                    && $week[2]['actual'] === 1;
            })
            ->assertViewHas('totalYear', fn (array $total): bool => $total['plan'] === 20
                    && $total['actual'] === 3
                    && $total['before'] === 13
                    && $total['pct'] === 15.0
            )
            ->assertSee('id="periodAchievementChart1"', false)
            ->assertSee('id="periodAchievementChart2"', false)
            ->assertSee('id="yearAchievementChart"', false)
            ->assertSee('id="weekAchievementChart1"', false)
            ->assertSee('id="weekAchievementChart5"', false);

        $this->assertSame(10, $response->viewData('targetGrid')['monthly']);
        $this->assertSame(20, $response->viewData('targetGrid')['annual']);
        $this->assertCount(5, $response->viewData('targetGrid')['weeks']);
    }

    public function test_admin_can_set_an_independent_general_target_for_all_tools(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin']);
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'shop' => 'QA 1',
            'period1_verification_date' => '2026-01-03',
        ]);
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'PIN GAUGE',
            'shop' => 'QA 1',
            'period1_verification_date' => '2026-01-09',
        ]);
        $weeks = [
            ['from_day' => 1, 'to_day' => 5, 'target_qty' => 3],
            ['from_day' => 6, 'to_day' => 10, 'target_qty' => 4],
            ['from_day' => 11, 'to_day' => 15, 'target_qty' => 0],
            ['from_day' => 16, 'to_day' => 22, 'target_qty' => 0],
            ['from_day' => 23, 'to_day' => 31, 'target_qty' => 0],
        ];

        $this->actingAs($admin)
            ->post(route('verifikasi.achievement.targets.update'), [
                'tahun' => 2026,
                'company' => 'HAMATETSU',
                'tool' => 'CALIPER',
                'bulan' => 1,
                'annual_target' => 10,
                'annual_before' => 8,
                'monthly_target' => 10,
                'weeks' => array_map(fn (array $week): array => $week + ['before_qty' => 0], $weeks),
            ])
            ->assertRedirect(route('verifikasi.achievement', ['tahun' => 2026, 'company' => 'HAMATETSU', 'tool' => 'CALIPER', 'bulan' => 1]));

        $weeks[0]['target_qty'] = 5;
        $weeks[1]['target_qty'] = 5;
        $generalWeeks = array_map(fn (array $week): array => $week + ['before_qty' => 0], $weeks);
        $generalWeeks[0]['before_qty'] = 7;
        $generalWeeks[1]['before_qty'] = 8;
        $this->post(route('verifikasi.achievement.targets.update'), [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool' => 'SEMUA',
            'bulan' => 1,
            'annual_target' => 25,
            'annual_before' => 23,
            'monthly_target' => 20,
            'weeks' => $generalWeeks,
        ])->assertRedirect(route('verifikasi.achievement', ['tahun' => 2026, 'company' => 'HAMATETSU', 'tool' => 'SEMUA', 'bulan' => 1]));

        $general = $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'tool' => 'SEMUA',
            'bulan' => 1,
        ]))
            ->assertOk()
            ->assertSee('Target ini berlaku untuk gabungan semua jenis tool')
            ->assertSee('id="monthly-target"', false)
            ->assertSee('name="tool" value="SEMUA"', false)
            ->assertViewHas('month', fn (array $month): bool => $month[1]['plan'] === 20
                    && $month[1]['actual'] === 2
                    && $month[1]['before'] === 18
                    && $month[1]['pct'] === 10.0
            )
            ->assertViewHas('week', fn (array $week): bool => $week[1]['plan'] === 5
                    && $week[1]['actual'] === 1
                    && $week[1]['before'] === 7
                    && $week[2]['plan'] === 5
                    && $week[2]['actual'] === 1
                    && $week[2]['before'] === 8
            )
            ->assertViewHas('totalYear', fn (array $total): bool => $total['plan'] === 25
                    && $total['actual'] === 2
                    && $total['before'] === 23
            );

        $this->assertSame(20, $general->viewData('targetGrid')['monthly']);
        $this->assertDatabaseHas('tool_targets', [
            'tool_name' => 'SEMUA',
            'tahun' => 2026,
            'bulan' => 1,
            'minggu_ke' => 0,
            'target_qty' => 20,
        ]);

        $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]))
            ->assertViewHas('month', fn (array $month): bool => $month[1]['plan'] === 10
                && $month[1]['actual'] === 1
            );
    }

    public function test_week_ranges_must_cover_the_month_without_gaps_or_overlaps(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('verifikasi.achievement.targets.update'), [
                'tahun' => 2026,
                'company' => 'HAMATETSU',
                'tool' => 'CALIPER',
                'bulan' => 2,
                'annual_target' => 5,
                'annual_before' => 5,
                'monthly_target' => 5,
                'weeks' => [
                    ['from_day' => 1, 'to_day' => 10, 'target_qty' => 2, 'before_qty' => 0],
                    ['from_day' => 12, 'to_day' => 28, 'target_qty' => 3, 'before_qty' => 0],
                ],
            ])
            ->assertSessionHasErrors('weeks.1.from_day');

        $this->assertDatabaseCount('achievement_week_periods', 0);
        $this->assertDatabaseCount('tool_targets', 0);
    }

    public function test_company_achievement_data_and_week_targets_are_kept_separate_from_qc2(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin']);
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'period1_verification_date' => '2026-01-03',
        ]);
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'tool_name' => 'MASTER TIMBANGAN',
            'period1_verification_date' => '2026-01-04',
        ]);
        Qc2Verification::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'verification_date' => '2026-01-05',
        ]);

        $nissoDefault = $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'bulan' => 1,
        ]))
            ->assertOk()
            ->assertViewHas('tools', ['MASTER TIMBANGAN'])
        ->assertSee('name="jenis" value="verifikasi"', false)
        ->assertDontSee('value="verifikasi_qc2"', false)
            ->assertViewHas('weeks', fn (array $weeks): bool => count($weeks) === 5
                && $weeks[1] === ['from_day' => 1, 'to_day' => 5]
                && $weeks[5] === ['from_day' => 27, 'to_day' => 31])
            ->assertViewHas('totalYear', fn (array $total): bool => $total['actual'] === 1);
        $this->assertSame('NISSO GIKEN', $nissoDefault->viewData('company'));

        $this->actingAs($admin)->post(route('verifikasi.achievement.targets.update'), [
            'company' => 'HAMATETSU',
            'tahun' => 2026,
            'tool' => 'CALIPER',
            'bulan' => 1,
            'annual_target' => 20,
            'annual_before' => 19,
            'monthly_target' => 10,
            'weeks' => [
                ['from_day' => 1, 'to_day' => 8, 'target_qty' => 3, 'before_qty' => 2],
                ['from_day' => 9, 'to_day' => 15, 'target_qty' => 3, 'before_qty' => 3],
                ['from_day' => 16, 'to_day' => 22, 'target_qty' => 2, 'before_qty' => 2],
                ['from_day' => 23, 'to_day' => 31, 'target_qty' => 2, 'before_qty' => 2],
            ],
        ])->assertRedirect(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]));

        $this->post(route('verifikasi.achievement.targets.update'), [
            'company' => 'NISSO GIKEN',
            'tahun' => 2026,
            'tool' => 'MASTER TIMBANGAN',
            'bulan' => 1,
            'annual_target' => 12,
            'annual_before' => 11,
            'monthly_target' => 6,
            'weeks' => [
                ['from_day' => 1, 'to_day' => 5, 'target_qty' => 2, 'before_qty' => 1],
                ['from_day' => 6, 'to_day' => 12, 'target_qty' => 1, 'before_qty' => 1],
                ['from_day' => 13, 'to_day' => 19, 'target_qty' => 1, 'before_qty' => 1],
                ['from_day' => 20, 'to_day' => 26, 'target_qty' => 1, 'before_qty' => 1],
                ['from_day' => 27, 'to_day' => 31, 'target_qty' => 1, 'before_qty' => 1],
            ],
        ])->assertRedirect(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'tool' => 'MASTER TIMBANGAN',
            'bulan' => 1,
        ]));

        $this->assertDatabaseHas('tool_targets', [
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'tahun' => 2026,
            'bulan' => 0,
            'target_qty' => 20,
        ]);
        $this->assertDatabaseHas('tool_targets', [
            'company' => 'NISSO GIKEN',
            'tool_name' => 'MASTER TIMBANGAN',
            'tahun' => 2026,
            'bulan' => 0,
            'target_qty' => 12,
        ]);
        $this->assertDatabaseHas('achievement_week_periods', [
            'company' => 'HAMATETSU',
            'tahun' => 2026,
            'bulan' => 1,
            'minggu_ke' => 1,
            'from_day' => 1,
            'to_day' => 8,
        ]);
        $this->assertDatabaseHas('achievement_week_periods', [
            'company' => 'NISSO GIKEN',
            'tahun' => 2026,
            'bulan' => 1,
            'minggu_ke' => 1,
            'from_day' => 1,
            'to_day' => 5,
        ]);

        $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]))
            ->assertViewHas('totalYear', fn (array $total): bool => $total['plan'] === 20
                && $total['actual'] === 1
                && $total['before'] === 19)
            ->assertViewHas('weeks', fn (array $weeks): bool => count($weeks) === 4
                && $weeks[1] === ['from_day' => 1, 'to_day' => 8]);

        $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'NISSO GIKEN',
            'tool' => 'MASTER TIMBANGAN',
            'bulan' => 1,
        ]))
            ->assertViewHas('totalYear', fn (array $total): bool => $total['plan'] === 12
                && $total['actual'] === 1
                && $total['before'] === 11);
    }

    public function test_hamatetsu_internal_and_qc2_achievement_targets_and_actuals_are_separate(): void
    {
        $admin = User::factory()->createOne(['role' => 'admin']);
        $this->addQc2PeriodColumns();
        InternalVerificationSchedule::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'period1_verification_date' => '2026-01-03',
        ]);
        Qc2Verification::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'period1_verification_date' => '2026-01-03',
        ]);
        Qc2Verification::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'period1_verification_date' => '2026-01-10',
        ]);
        Qc2Verification::create([
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool_name' => 'CALIPER',
            'period1_verification_date' => '2026-07-10',
        ]);

        $this->actingAs($admin)->post(route('verifikasi.achievement.targets.update'), [
            'company' => 'HAMATETSU',
            'jenis' => 'verifikasi',
            'tahun' => 2026,
            'tool' => 'CALIPER',
            'bulan' => 1,
            'annual_target' => 20,
            'annual_before' => 19,
            'monthly_target' => 10,
            'weeks' => [
                ['from_day' => 1, 'to_day' => 8, 'target_qty' => 10, 'before_qty' => 9],
                ['from_day' => 9, 'to_day' => 15, 'target_qty' => 0, 'before_qty' => 0],
                ['from_day' => 16, 'to_day' => 22, 'target_qty' => 0, 'before_qty' => 0],
                ['from_day' => 23, 'to_day' => 31, 'target_qty' => 0, 'before_qty' => 0],
            ],
        ])->assertRedirect(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]));

        $this->post(route('verifikasi.achievement.targets.update'), [
            'company' => 'HAMATETSU',
            'jenis' => 'verifikasi_qc2',
            'tahun' => 2026,
            'tool' => 'CALIPER',
            'bulan' => 1,
            'annual_target' => 8,
            'annual_before' => 6,
            'monthly_target' => 5,
            'weeks' => [
                ['from_day' => 1, 'to_day' => 5, 'target_qty' => 3, 'before_qty' => 2],
                ['from_day' => 6, 'to_day' => 12, 'target_qty' => 2, 'before_qty' => 1],
                ['from_day' => 13, 'to_day' => 19, 'target_qty' => 0, 'before_qty' => 0],
                ['from_day' => 20, 'to_day' => 26, 'target_qty' => 0, 'before_qty' => 0],
                ['from_day' => 27, 'to_day' => 31, 'target_qty' => 0, 'before_qty' => 0],
            ],
        ])->assertRedirect(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'jenis' => 'verifikasi_qc2',
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]));

        $this->assertDatabaseHas('tool_targets', [
            'company' => 'HAMATETSU',
            'jenis' => 'verifikasi',
            'tool_name' => 'CALIPER',
            'tahun' => 2026,
            'bulan' => 0,
            'target_qty' => 20,
        ]);
        $this->assertDatabaseHas('tool_targets', [
            'company' => 'HAMATETSU',
            'jenis' => 'verifikasi_qc2',
            'tool_name' => 'CALIPER',
            'tahun' => 2026,
            'bulan' => 0,
            'target_qty' => 8,
        ]);

        $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]))
            ->assertViewHas('totalYear', fn (array $total): bool => $total['plan'] === 20
                && $total['actual'] === 1)
            ->assertViewHas('weeks', fn (array $weeks): bool => count($weeks) === 4
                && $weeks[1] === ['from_day' => 1, 'to_day' => 8]);

        $this->get(route('verifikasi.achievement', [
            'tahun' => 2026,
            'company' => 'HAMATETSU',
            'jenis' => 'verifikasi_qc2',
            'tool' => 'CALIPER',
            'bulan' => 1,
        ]))
            ->assertViewHas('jenis', 'verifikasi_qc2')
            ->assertSee('name="jenis"', false)
            ->assertSee('Verification Internal QC2')
            ->assertViewHas('totalYear', fn (array $total): bool => $total['plan'] === 8
                && $total['actual'] === 3
                && $total['before'] === 6)
            ->assertViewHas('month', fn (array $month): bool => $month[1]['actual'] === 2
                && $month[7]['actual'] === 1)
            ->assertViewHas('weeks', fn (array $weeks): bool => count($weeks) === 5
                && $weeks[1] === ['from_day' => 1, 'to_day' => 5]
                && $weeks[2] === ['from_day' => 6, 'to_day' => 12]);
    }

    private function addQc2PeriodColumns(): void
    {
        Schema::table('verifikasi_qc2', function (Blueprint $table): void {
            $table->date('period1_verification_date')->nullable();
            $table->date('period1_next_verification_date')->nullable();
            $table->string('period1_jgm', 30)->nullable();
            $table->date('period2_verification_date')->nullable();
            $table->date('period2_next_verification_date')->nullable();
            $table->string('period2_jgm', 30)->nullable();
        });
    }

    public function test_non_admin_cannot_change_achievement_targets(): void
    {
        $user = User::factory()->createOne(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('verifikasi.achievement.targets.update'), [])
            ->assertForbidden();
    }
}
