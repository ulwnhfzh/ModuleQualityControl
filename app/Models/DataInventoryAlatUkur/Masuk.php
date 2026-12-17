<?php

namespace App\Models\DataInventoryAlatUkur;

use Illuminate\Database\Eloquent\Model;

class Masuk extends Model
{
    protected $table = 'masuk';

    protected $fillable = ['tanggal', 'kode_alat_ukur', 'jumlah_masuk', 'source_key'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function rekap()
    {
        return $this->belongsTo(RekapAlatUkur::class, 'kode_alat_ukur', 'kode_alat_ukur');
    }
}
