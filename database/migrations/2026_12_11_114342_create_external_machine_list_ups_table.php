<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('external_machine_list_ups', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->index();
            foreach (['tool_name', 'machine_model', 'code_number', 'serial_number', 'machine_number', 'shop', 'jgm', 'certificate_number', 'scan_path'] as $column) {
                $table->string($column)->nullable();
            }
            $table->date('calibration_date')->nullable();
            $table->date('next_calibration_date')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_machine_list_ups');
    }
};
