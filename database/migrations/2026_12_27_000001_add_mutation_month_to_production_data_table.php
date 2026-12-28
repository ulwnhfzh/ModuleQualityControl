<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_all_produksis', function (Blueprint $table) {
            $table->unsignedTinyInteger('mutation_month')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('data_all_produksis', function (Blueprint $table) {
            $table->dropColumn('mutation_month');
        });
    }
};