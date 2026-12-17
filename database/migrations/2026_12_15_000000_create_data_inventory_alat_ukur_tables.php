<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_alat_ukur', function (Blueprint $table) {
            $table->id();
            $table->string('kode_alat_ukur')->unique();
            $table->string('nama_alat_ukur');
            $table->string('kategori');
            $table->string('type')->nullable();
            $table->string('size')->nullable();
            $table->string('number_seri')->nullable();
            $table->string('number_reg')->nullable();
            $table->string('number_order')->nullable();
            $table->unsignedInteger('stock_awal')->default(0);
            $table->string('source_key')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('masuk', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('kode_alat_ukur');
            $table->unsignedInteger('jumlah_masuk')->default(0);
            $table->string('source_key')->nullable()->unique();
            $table->timestamps();
            $table->foreign('kode_alat_ukur')->references('kode_alat_ukur')->on('rekap_alat_ukur')->cascadeOnUpdate()->restrictOnDelete();
            $table->index('tanggal');
        });

        Schema::create('keluar', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('kode_alat_ukur');
            $table->unsignedInteger('jumlah_keluar')->default(0);
            $table->string('dept')->nullable();
            $table->string('penerima')->nullable();
            $table->string('source_key')->nullable()->unique();
            $table->timestamps();
            $table->foreign('kode_alat_ukur')->references('kode_alat_ukur')->on('rekap_alat_ukur')->cascadeOnUpdate()->restrictOnDelete();
            $table->index('tanggal');
        });

        Schema::create('spp', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('status_spp')->nullable();
            $table->string('tool_name');
            $table->string('type')->nullable();
            $table->string('size')->nullable();
            $table->string('part_name')->nullable();
            $table->string('part_number')->nullable();
            $table->string('process_name')->nullable();
            $table->string('status_order')->nullable();
            $table->string('shop')->nullable();
            $table->unsignedInteger('qty_pcs')->nullable();
            $table->string('order_no')->nullable();
            $table->string('maker')->nullable();
            $table->string('spp_number')->unique();
            $table->string('source_key')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('kedatangan', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no')->nullable();
            $table->date('received_date');
            $table->string('spp_number')->nullable();
            $table->string('tool_name');
            $table->string('type')->nullable();
            $table->string('size')->nullable();
            $table->string('number_seri')->nullable();
            $table->string('number_reg')->nullable();
            $table->string('part_name')->nullable();
            $table->string('part_number')->nullable();
            $table->string('process_name')->nullable();
            $table->string('status_order')->nullable();
            $table->string('maker')->nullable();
            $table->string('source_key')->nullable()->unique();
            $table->timestamps();
            $table->index('received_date');
        });

        Schema::create('return_please_update', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no')->nullable();
            $table->string('tool_name');
            $table->string('type')->nullable();
            $table->string('size')->nullable();
            $table->string('number_seri')->nullable();
            $table->string('number_reg')->nullable();
            $table->string('part_name')->nullable();
            $table->string('part_number')->nullable();
            $table->string('process_name')->nullable();
            $table->string('status_order')->nullable();
            $table->string('maker')->nullable();
            $table->date('received_date_1st')->nullable();
            $table->date('date_claim')->nullable();
            $table->string('shop')->nullable();
            $table->string('source_key')->nullable()->unique();
            $table->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('return_please_update');
        Schema::dropIfExists('kedatangan');
        Schema::dropIfExists('spp');
        Schema::dropIfExists('keluar');
        Schema::dropIfExists('masuk');
        Schema::dropIfExists('rekap_alat_ukur');
    }
};
