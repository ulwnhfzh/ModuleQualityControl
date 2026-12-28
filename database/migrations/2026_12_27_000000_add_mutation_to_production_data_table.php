<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_all_produksis', function (Blueprint $table) {
            $table->string('marking', 30)->nullable();
            $table->string('mutation_to')->nullable();
            $table->string('mutation_from')->nullable();
            $table->unsignedBigInteger('mutation_source_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('data_all_produksis', function (Blueprint $table) {
            $table->dropColumn(['marking', 'mutation_to', 'mutation_from', 'mutation_source_id']);
        });
    }
};