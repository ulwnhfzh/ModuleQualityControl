<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Masuk;
use App\Models\DataInventoryAlatUkur\RekapAlatUkur;

class MasukController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'masuk';
    }

    protected function modelClass(): string
    {
        return Masuk::class;
    }

    protected function baseQuery()
    {
        return Masuk::query()->with('rekap');
    }

    protected function defaults(): array
    {
        return ['tanggal' => now()->format('Y-m-d')];
    }

    protected function formExtra(): array
    {
        return ['kodeList' => RekapAlatUkur::orderBy('kode_alat_ukur')->pluck('kode_alat_ukur')->all()];
    }

    protected function rules(?int $id = null): array
    {
        $rules = parent::rules($id);
        $rules['kode_alat_ukur'][] = 'exists:rekap_alat_ukur,kode_alat_ukur';
        $rules['jumlah_masuk'][] = 'min:1';
        return $rules;
    }
}
