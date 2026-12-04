<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verifikasi_internal_schedules', function (Blueprint $table) {
            // NULL untuk data lama; MySQL mengizinkan banyak NULL pada kolom unique
            $table->string('import_key', 255)->nullable()->unique('uq_verif_import_key');
        });
    }

    public function down(): void
    {
        Schema::table('verifikasi_internal_schedules', function (Blueprint $table) {
            $table->dropUnique('uq_verif_import_key');
            $table->dropColumn('import_key');
        });
    }
};