<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChartTitle extends Model
{
    protected $fillable = ['chart_key', 'title'];

    public const DEFAULTS = [
        'monthly' => 'Frekuensi NG per bulan',
        'defect' => 'Jenis kerusakan — semua divisi',
        'division' => 'Kontribusi divisi',
        'tool' => 'Nama alat penyumbang NG terbanyak',
    ];

    public static function titles(): array
    {
        $saved = static::pluck('title', 'chart_key')->all();

        return array_merge(self::DEFAULTS, array_intersect_key($saved, self::DEFAULTS));
    }
}