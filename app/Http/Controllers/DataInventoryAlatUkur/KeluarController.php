<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Keluar;
use App\Models\DataInventoryAlatUkur\Masuk;
use App\Models\DataInventoryAlatUkur\RekapAlatUkur;
use Illuminate\Validation\ValidationException;

class KeluarController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'keluar';
    }

    protected function modelClass(): string
    {
        return Keluar::class;
    }

    protected function baseQuery()
    {
        return Keluar::query()->with('rekap');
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
        $rules['jumlah_keluar'][] = 'min:1';
        return $rules;
    }

    protected function beforeSave(array $data, $model = null): void
    {
        $rekap = RekapAlatUkur::where('kode_alat_ukur', $data['kode_alat_ukur'])->first();
        if (!$rekap) {
            return;
        }

        $masuk = (int) Masuk::where('kode_alat_ukur', $data['kode_alat_ukur'])->sum('jumlah_masuk');
        $keluar = (int) Keluar::where('kode_alat_ukur', $data['kode_alat_ukur'])
            ->when($model, fn ($q) => $q->where('id', '!=', $model->id))
            ->sum('jumlah_keluar');

        $saldo = (int) $rekap->stock_awal + $masuk - $keluar;

        if ((int) $data['jumlah_keluar'] > $saldo) {
            throw ValidationException::withMessages([
                'jumlah_keluar' => "Jumlah keluar melebihi stok tersedia ({$saldo}).",
            ]);
        }
    }
}
