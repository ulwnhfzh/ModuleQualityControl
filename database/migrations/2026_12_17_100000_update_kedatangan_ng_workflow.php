<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $scheduleColumns = [
        'klasifikasi', 'schedule_type', 'jan', 'feb', 'mar', 'apr', 'may',
        'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
    ];

    public function up(): void
    {
        $drop = array_values(array_filter(
            $this->scheduleColumns,
            fn (string $column): bool => Schema::hasColumn('kedatangan', $column),
        ));

        Schema::table('kedatangan', function (Blueprint $table) use ($drop): void {
            if (!Schema::hasColumn('kedatangan', 'status_ng_ok')) {
                $table->string('status_ng_ok')->nullable()->after('dept');
            }
            if (!Schema::hasColumn('kedatangan', 'status_ng_at')) {
                $table->timestamp('status_ng_at')->nullable();
            }
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }

    public function down(): void
    {
        Schema::table('kedatangan', function (Blueprint $table): void {
            if (Schema::hasColumn('kedatangan', 'status_ng_ok')) {
                $table->dropColumn('status_ng_ok');
            }
            if (Schema::hasColumn('kedatangan', 'status_ng_at')) {
                $table->dropColumn('status_ng_at');
            }

            foreach ($this->scheduleColumns as $column) {
                if (!Schema::hasColumn('kedatangan', $column)) {
                    $table->string($column)->nullable();
                }
            }
        });
    }
};
