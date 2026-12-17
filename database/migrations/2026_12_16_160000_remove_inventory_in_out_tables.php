<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('in_out_summaries');
        Schema::dropIfExists('in_out_items');
    }

    public function down(): void
    {
        // These tables are feature specific; restore them by re-running the inventory schema migration if needed.
    }
};
