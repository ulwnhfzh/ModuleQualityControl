<?php

namespace App\Models;

use App\Casts\ValidDate;
use Illuminate\Database\Eloquent\Model;

class ExternalMasterCalibratorListUp extends Model
{
    protected $table = 'external_master_calibrator_list_ups';

    protected $fillable = [
        'tahun', 'sort_order', 'tool_name', 'specification', 'serial_number', 'registration_number', 'shop',
        'calibration_date', 'next_calibration_date', 'jgm', 'calibration_count', 'scan_path',
        'calibration_number', 'note',
    ];

    protected $casts = [
        'calibration_date' => ValidDate::class,
        'next_calibration_date' => ValidDate::class,
    ];

    public function getScanUrlAttribute(): ?string
    {
        return $this->scan_path ? route('external-list-up.master.scan', $this) : null;
    }
}
