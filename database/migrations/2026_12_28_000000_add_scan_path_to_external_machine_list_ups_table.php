<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('external_machine_list_ups', 'scan_path')) {
            Schema::table('external_machine_list_ups', function (Blueprint $table) {
                $table->string('scan_path')->nullable()->after('certificate_number');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('external_machine_list_ups', 'scan_path')) {
            Schema::table('external_machine_list_ups', fn (Blueprint $table) => $table->dropColumn('scan_path'));
        }
    }
};
