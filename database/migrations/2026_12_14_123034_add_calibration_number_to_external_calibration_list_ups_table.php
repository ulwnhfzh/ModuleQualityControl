<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_calibration_list_ups', function (Blueprint $table) {
            $table->string('calibration_number', 100)->nullable()->after('scan_path');
        });
    }

    public function down(): void
    {
        Schema::table('external_calibration_list_ups', function (Blueprint $table) {
            $table->dropColumn('calibration_number');
        });
    }
};