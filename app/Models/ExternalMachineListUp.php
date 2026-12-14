<?php

namespace App\Models;

use App\Casts\ValidDate;
use Illuminate\Database\Eloquent\Model;

class ExternalMachineListUp extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'calibration_date' => ValidDate::class,
        'next_calibration_date' => ValidDate::class,
    ];
}