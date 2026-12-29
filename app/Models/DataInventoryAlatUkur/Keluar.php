<?php

namespace App\Models\DataInventoryAlatUkur;

use Illuminate\Database\Eloquent\Model;

class Keluar extends Model
{
    protected $table = 'keluar';

    protected $fillable = ['tanggal', 'kode_alat_ukur', 'jumlah_keluar', 'dept', 'penerima', 'source_key', 'scan_path'];

    public function getScanUrlAttribute(): ?string
    {
        return $this->scan_path ? route('DataInventoryAlatUkur.keluar.scan', $this) : null;
    }

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function rekap()
    {
        return $this->belongsTo(RekapAlatUkur::class, 'kode_alat_ukur', 'kode_alat_ukur');
    }
}
