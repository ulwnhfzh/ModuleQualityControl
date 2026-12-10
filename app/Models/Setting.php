<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'pengaturan';

    protected $fillable = [
        'key',
        'value',
        'keterangan',
    ];

    /**
     * Ambil nilai pengaturan berdasarkan key
     */
    public static function get(string $key, $default = null)
    {
        $pengaturan = self::where('key', $key)->first();
        return $pengaturan ? $pengaturan->value : $default;
    }

    /**
     * Set nilai pengaturan
     */
    public static function set(string $key, $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Ambil warning days cepat (default 7)
     */
    public static function warningCepat(): int
    {
        return (int) self::get('warning_days_cepat', 7);
    }

    /**
     * Ambil warning days standar (default 30)
     */
    public static function warningStandar(): int
    {
        return (int) self::get('warning_days_standar', 30);
    }

    /** Urutan warna bawaan: oranye, hijau, hitam, kuning, berputar tiap semester. */
    public const WARNA_VERIFIKASI_PALET = ['#F79646', '#00B050', '#000000', '#FFFF00'];

    /** Warna satu periode 6 bulan. $semester: 1 = Jan-Jun, 2 = Jul-Des. */
    public static function warnaPeriode(int $tahun, int $semester): string
    {
        $default = self::WARNA_VERIFIKASI_PALET[($tahun * 2 + $semester - 1) % 4];
        $nilai = (string) self::get("warna_verif_{$tahun}_{$semester}", $default);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $nilai) ? $nilai : $default;
    }


}