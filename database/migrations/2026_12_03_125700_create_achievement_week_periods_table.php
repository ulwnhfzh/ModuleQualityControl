<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_week_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedTinyInteger('minggu_ke');
            $table->unsignedTinyInteger('from_day');
            $table->unsignedTinyInteger('to_day');
            $table->timestamps();

            $table->unique(['tahun', 'bulan', 'minggu_ke'], 'uq_achievement_week_periods');
        });

        $configuredMonths = DB::table('tool_targets')
            ->where('minggu_ke', '>', 0)
            ->select('tahun', 'bulan')
            ->distinct()
            ->get();

        foreach ($configuredMonths as $month) {
            $daysInMonth = cal_days_in_month(CAL_GREGORIAN, (int) $month->bulan, (int) $month->tahun);
            foreach (config('verification_tools.default_week_ranges') as $index => [$fromDay, $toDay]) {
                if ($fromDay > $daysInMonth) {
                    break;
                }

                DB::table('achievement_week_periods')->insert([
                    'tahun' => $month->tahun,
                    'bulan' => $month->bulan,
                    'minggu_ke' => $index + 1,
                    'from_day' => $fromDay,
                    'to_day' => min($toDay, $daysInMonth),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_week_periods');
    }
};
