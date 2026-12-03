<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_calibrators', function (Blueprint $table) {
            $table->unsignedSmallInteger('retention_calibration')->nullable()->after('tool_name');
            $table->string('start_calibration', 20)->nullable()->after('retention_calibration');
            $table->string('next_calibration', 20)->nullable()->after('start_calibration');
            $table->unsignedInteger('qty_set')->default(0)->after('dec');
        });
    }

    public function down(): void
    {
        Schema::table('master_calibrators', function (Blueprint $table) {
            $table->dropColumn(['retention_calibration', 'start_calibration', 'next_calibration', 'qty_set']);
        });
    }
};