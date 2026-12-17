<?php

namespace App\Models\DataInventoryAlatUkur;

use Illuminate\Database\Eloquent\Model;

class RekapAlatUkur extends Model
{
    protected $table = 'rekap_alat_ukur';

    protected $fillable = [
        'kode_alat_ukur', 'nama_alat_ukur', 'kategori', 'type', 'size',
        'number_seri', 'number_reg', 'number_order', 'stock_awal', 'source_key',
    ];

    public function masuk()
    {
        return $this->hasMany(Masuk::class, 'kode_alat_ukur', 'kode_alat_ukur');
    }

    public function keluar()
    {
        return $this->hasMany(Keluar::class, 'kode_alat_ukur', 'kode_alat_ukur');
    }
}
