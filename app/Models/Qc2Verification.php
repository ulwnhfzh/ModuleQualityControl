<?php

namespace App\Models;

use App\Casts\ValidDate;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Qc2Verification extends Model
{
    use HasFactory;

    protected $table = 'verifikasi_qc2';
    
    protected $fillable = [
        'tool_id', 'tool_name', 'tool_type', 'specification', 'serial_number',
        'registration_number', 'tahun', 'company', 'shop',
        'verification_date', 'next_verification_date', 'jgm',
        'period1_verification_date', 'period1_next_verification_date', 'period1_jgm',
        'period2_verification_date', 'period2_next_verification_date', 'period2_jgm',
    ];

    protected $casts = [
        'verification_date' => ValidDate::class,
        'next_verification_date' => ValidDate::class,
        'period1_verification_date' => ValidDate::class,
        'period1_next_verification_date' => ValidDate::class,
        'period2_verification_date' => ValidDate::class,
        'period2_next_verification_date' => ValidDate::class,
    ];
}