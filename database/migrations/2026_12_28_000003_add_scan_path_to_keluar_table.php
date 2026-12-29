<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('keluar', 'scan_path')) {
            Schema::table('keluar', fn (Blueprint $table) => $table->string('scan_path')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('keluar', 'scan_path')) {
            Schema::table('keluar', fn (Blueprint $table) => $table->dropColumn('scan_path'));
        }
    }
};
