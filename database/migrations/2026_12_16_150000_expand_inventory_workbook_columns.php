<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addMissing('spp', [
            'progress_sign_issued' => ['date', true],
            'progress_sign_spv' => ['date', true],
            'progress_sign_asst_man' => ['date', true],
            'progress_sign_gm' => ['date', true],
            'progress_sign_asst_presdir' => ['date', true],
            'progress_sign_status' => ['string', true],
            'progress_po_received_spp' => ['date', true],
            'progress_po_estimate_make_po' => ['date', true],
            'progress_po_purch' => ['date', true],
            'progress_po_presdir' => ['date', true],
            'progress_po_sign_po' => ['date', true],
            'progress_po_status' => ['string', true],
            'po_qty_pcs' => ['unsignedInteger', true],
            'eta_hamatetsu' => ['date', true],
            'date_received' => ['date', true],
            'received_qty_pcs' => ['unsignedInteger', true],
            'note' => ['text', true],
            'status_order_final' => ['string', true],
        ]);

        $columns = ['dept' => ['string', true], 'distribution_date' => ['date', true], 'note' => ['text', true],
            'klasifikasi' => ['string', true], 'schedule_type' => ['string', true]];
        foreach (['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'] as $month) {
            $columns[$month] = ['string', true];
        }
        $this->addMissing('kedatangan', $columns);

        $this->addMissing('return_please_update', [
            'jgm' => ['string', true], 'note_ng' => ['text', true], 'action' => ['text', true], 'pic' => ['string', true],
            'received_date_2nd' => ['date', true], 'jgm_2' => ['string', true], 'note_ng_2' => ['text', true],
            'received_date_3rd' => ['date', true], 'jgm_3' => ['string', true], 'note_ng_3' => ['text', true],
        ]);
    }

    public function down(): void
    {
        foreach ([
            'spp' => ['progress_sign_issued', 'progress_sign_spv', 'progress_sign_asst_man', 'progress_sign_gm', 'progress_sign_asst_presdir', 'progress_sign_status', 'progress_po_received_spp', 'progress_po_estimate_make_po', 'progress_po_purch', 'progress_po_presdir', 'progress_po_sign_po', 'progress_po_status', 'po_qty_pcs', 'eta_hamatetsu', 'date_received', 'received_qty_pcs', 'note', 'status_order_final'],
            'kedatangan' => ['dept', 'distribution_date', 'note', 'klasifikasi', 'schedule_type', 'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'],
            'return_please_update' => ['jgm', 'note_ng', 'action', 'pic', 'received_date_2nd', 'jgm_2', 'note_ng_2', 'received_date_3rd', 'jgm_3', 'note_ng_3'],
        ] as $table => $columns) {
            $present = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn($table, $column)));
            if ($present !== []) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn($present));
            }
        }
    }

    private function addMissing(string $table, array $columns): void
    {
        $missing = array_filter($columns, fn (array $definition, string $column) => !Schema::hasColumn($table, $column), ARRAY_FILTER_USE_BOTH);
        if ($missing === []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($missing): void {
            foreach ($missing as $column => [$type, $nullable]) {
                $blueprint->{$type}($column)->nullable($nullable);
            }
        });
    }
};
