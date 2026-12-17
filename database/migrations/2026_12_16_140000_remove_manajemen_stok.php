<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tool_stock_movements');
        Schema::dropIfExists('tool_stocks');

        $stockColumns = array_values(array_filter(
            ['opening_stock', 'order_number', 'specification'],
            fn (string $column): bool => Schema::hasColumn('tools', $column)
        ));

        if ($stockColumns !== []) {
            Schema::table('tools', function (Blueprint $table) use ($stockColumns) {
                $table->dropColumn($stockColumns);
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('tool_stocks')) {
            Schema::create('tool_stocks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tool_id')->nullable()->unique();
                $table->string('tool_name')->nullable();
                $table->string('type')->nullable();
                $table->string('category')->nullable()->index();
                $table->string('order_number')->nullable();
                $table->string('specification')->nullable();
                $table->unsignedInteger('opening_stock')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tool_stock_movements')) {
            Schema::create('tool_stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('stock_id')->constrained('tool_stocks')->cascadeOnDelete();
                $table->date('movement_date');
                $table->enum('direction', ['in', 'out']);
                $table->unsignedInteger('quantity');
                $table->string('note')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['stock_id', 'movement_date']);
            });
        }

        $missingColumns = array_values(array_filter(
            ['opening_stock', 'order_number', 'specification'],
            fn (string $column): bool => !Schema::hasColumn('tools', $column)
        ));

        if ($missingColumns !== []) {
            Schema::table('tools', function (Blueprint $table) use ($missingColumns) {
                if (in_array('opening_stock', $missingColumns, true)) $table->unsignedInteger('opening_stock')->default(0);
                if (in_array('order_number', $missingColumns, true)) $table->string('order_number')->nullable();
                if (in_array('specification', $missingColumns, true)) $table->string('specification')->nullable();
            });
        }
    }
};
