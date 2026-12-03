<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('master_calibrators', 'qty_set')) {
            Schema::table('master_calibrators', function (Blueprint $table): void {
                $table->dropColumn('qty_set');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('master_calibrators', 'qty_set')) {
            Schema::table('master_calibrators', function (Blueprint $table): void {
                $table->unsignedInteger('qty_set')->default(0)->after('dec');
            });
        }
    }
};
