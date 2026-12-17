<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dokumen_counter')) {
            DB::table('dokumen_counter')->where('jenis', 'LAP')->delete();
        }

        if (Schema::hasTable('activity_logs') && Schema::hasColumn('activity_logs', 'jenis_data')) {
            DB::table('activity_logs')->where('jenis_data', 'laporan')->delete();
        }
    }

    public function down(): void
    {
        // Data khusus laporan harian yang telah dihapus tidak dapat dipulihkan.
    }
};
