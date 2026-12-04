<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tool_targets', function (Blueprint $table) {
            $table->integer('before_qty')->nullable()->after('target_qty');
        });
    }

    public function down(): void
    {
        Schema::table('tool_targets', function (Blueprint $table) {
            $table->dropColumn('before_qty');
        });
    }
};
