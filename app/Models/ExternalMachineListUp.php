<?php

namespace App\Models;

use App\Casts\ValidDate;
use Illuminate\Database\Eloquent\Model;

class ExternalMachineListUp extends Model
{
    protected $guarded = ['id'];

    public function getScanUrlAttribute(): ?string
    {
        return $this->scan_path ? route('external-list-up.machine.scan', $this) : null;
    }

    protected $casts = [
        'calibration_date' => ValidDate::class,
        'next_calibration_date' => ValidDate::class,
    ];
}
