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
        'monthly_legend_bar' => 'Frekuensi NG',
        'monthly_legend_line' => '% dari Total NG Tahunan',
        'defect_legend_bar' => 'Frekuensi',
        'defect_legend_line' => '% dari Total NG',
        'division_legend_bar' => 'Frekuensi',
        'division_legend_line' => '% dari Total NG',
        'tool_legend_bar' => 'Frekuensi',
        'tool_legend_line' => '% dari Total NG',
    ];

    public static function titles(): array
    {
        $saved = static::pluck('title', 'chart_key')->all();

        return array_merge(self::DEFAULTS, array_intersect_key($saved, self::DEFAULTS));
    }
}