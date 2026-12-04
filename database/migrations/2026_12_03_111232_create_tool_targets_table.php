<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_targets', function (Blueprint $table) {
            $table->id();
            $table->string('tool_name', 255);
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedTinyInteger('minggu_ke')->default(0); // 0 = bulanan, 1..5 = mingguan
            $table->integer('target_qty')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tool_name', 'tahun', 'bulan', 'minggu_ke'], 'uq_tool_targets');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_targets');
    }
};