<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_targets', function (Blueprint $table) {
            $table->string('jenis', 32)->default('verifikasi')->after('company');
            $table->dropUnique('uq_tool_targets_company');
            $table->unique(
                ['company', 'jenis', 'tool_name', 'tahun', 'bulan', 'minggu_ke'],
                'uq_tool_targets_company_type',
            );
        });

        Schema::table('achievement_week_periods', function (Blueprint $table) {
            $table->string('jenis', 32)->default('verifikasi')->after('company');
            $table->dropUnique('uq_achievement_week_periods_company');
            $table->unique(
                ['company', 'jenis', 'tahun', 'bulan', 'minggu_ke'],
                'uq_achievement_week_periods_company_type',
            );
        });
    }

    public function down(): void
    {
        Schema::table('achievement_week_periods', function (Blueprint $table) {
            $table->dropUnique('uq_achievement_week_periods_company_type');
            $table->dropColumn('jenis');
            $table->unique(
                ['company', 'tahun', 'bulan', 'minggu_ke'],
                'uq_achievement_week_periods_company',
            );
        });

        Schema::table('tool_targets', function (Blueprint $table) {
            $table->dropUnique('uq_tool_targets_company_type');
            $table->dropColumn('jenis');
            $table->unique(
                ['company', 'tool_name', 'tahun', 'bulan', 'minggu_ke'],
                'uq_tool_targets_company',
            );
        });
    }
};
