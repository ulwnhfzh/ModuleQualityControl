<?php

namespace App\Models\DataInventoryAlatUkur;

use Illuminate\Database\Eloquent\Model;

class Kedatangan extends Model
{
    protected $table = 'kedatangan';

    protected $fillable = [
        'no', 'received_date', 'spp_number', 'tool_name', 'type', 'size', 'number_seri',
        'number_reg', 'part_name', 'part_number', 'process_name', 'status_order', 'maker', 'source_key',
        'dept', 'distribution_date', 'note', 'klasifikasi', 'schedule_type',
        'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
    ];

    protected function casts(): array
    {
        return ['received_date' => 'date', 'distribution_date' => 'date'];
    }
}
