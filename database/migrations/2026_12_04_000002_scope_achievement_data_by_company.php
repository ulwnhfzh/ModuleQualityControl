<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_targets', function (Blueprint $table) {
            $table->string('company', 32)->default('HAMATETSU')->after('id');
            $table->dropUnique('uq_tool_targets');
            $table->unique(
                ['company', 'tool_name', 'tahun', 'bulan', 'minggu_ke'],
                'uq_tool_targets_company',
            );
        });

        Schema::table('achievement_week_periods', function (Blueprint $table) {
            $table->string('company', 32)->default('HAMATETSU')->after('id');
            $table->dropUnique('uq_achievement_week_periods');
            $table->unique(
                ['company', 'tahun', 'bulan', 'minggu_ke'],
                'uq_achievement_week_periods_company',
            );
        });
    }

    public function down(): void
    {
        Schema::table('achievement_week_periods', function (Blueprint $table) {
            $table->dropUnique('uq_achievement_week_periods_company');
            $table->dropColumn('company');
            $table->unique(['tahun', 'bulan', 'minggu_ke'], 'uq_achievement_week_periods');
        });

        Schema::table('tool_targets', function (Blueprint $table) {
            $table->dropUnique('uq_tool_targets_company');
            $table->dropColumn('company');
            $table->unique(['tool_name', 'tahun', 'bulan', 'minggu_ke'], 'uq_tool_targets');
        });
    }
};
