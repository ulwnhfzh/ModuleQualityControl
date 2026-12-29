<?php

namespace App\Models\DataInventoryAlatUkur;

use Illuminate\Database\Eloquent\Model;

class Spp extends Model
{
    protected $table = 'spp';

    protected $fillable = [
        'year', 'status_spp', 'tool_name', 'type', 'size', 'part_name', 'part_number',
        'process_name', 'status_order', 'shop', 'qty_pcs', 'order_no', 'maker', 'spp_number', 'source_key',
        'progress_sign_issued', 'progress_sign_spv', 'progress_sign_asst_man', 'progress_sign_gm',
        'progress_sign_asst_presdir', 'progress_sign_status', 'progress_po_received_spp',
        'progress_po_estimate_make_po', 'progress_po_purch', 'progress_po_presdir', 'progress_po_sign_po',
        'progress_po_status', 'po_qty_pcs', 'eta_hamatetsu', 'date_received', 'received_qty_pcs',
        'note', 'status_order_final', 'scan_path',
    ];

    public function getScanUrlAttribute(): ?string
    {
        return $this->scan_path ? route('DataInventoryAlatUkur.spp.scan', $this) : null;
    }

    protected function casts(): array
    {
        return [
            'progress_sign_issued' => 'date',
            'progress_sign_spv' => 'date',
            'progress_sign_asst_man' => 'date',
            'progress_sign_gm' => 'date',
            'progress_sign_asst_presdir' => 'date',
            'progress_po_received_spp' => 'date',
            'progress_po_estimate_make_po' => 'date',
            'progress_po_purch' => 'date',
            'progress_po_presdir' => 'date',
            'progress_po_sign_po' => 'date',
            'eta_hamatetsu' => 'date',
            'date_received' => 'date',
        ];
    }
}
