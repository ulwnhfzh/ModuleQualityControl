<?php

namespace App\Models\DataInventoryAlatUkur;

use Illuminate\Database\Eloquent\Model;

class ReturnPleaseUpdate extends Model
{
    protected $table = 'return_please_update';

    protected $fillable = [
        'no', 'tool_name', 'type', 'size', 'number_seri', 'number_reg', 'part_name',
        'part_number', 'process_name', 'status_order', 'maker', 'received_date_1st',
        'date_claim', 'shop', 'source_key', 'jgm', 'note_ng', 'action', 'pic',
        'received_date_2nd', 'jgm_2', 'note_ng_2', 'received_date_3rd', 'jgm_3', 'note_ng_3',
    ];

    protected function casts(): array
    {
        return [
            'received_date_1st' => 'date',
            'date_claim' => 'date',
            'received_date_2nd' => 'date',
            'received_date_3rd' => 'date',
        ];
    }
}
