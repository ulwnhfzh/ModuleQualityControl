<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Keluar;
use App\Models\DataInventoryAlatUkur\Masuk;
use App\Models\DataInventoryAlatUkur\RekapAlatUkur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

    public function update(Request $request, int $id)
    {
        $request->validate([
            'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remove_scan' => 'nullable|boolean',
        ]);

        $response = parent::update($request, $id);
        $keluar = Keluar::findOrFail($id);
        $disk = Storage::disk('public');

        if ($request->boolean('remove_scan') && $keluar->scan_path) {
            $disk->delete($keluar->scan_path);
            $keluar->update(['scan_path' => null]);
        }
        if ($request->hasFile('scan')) {
            if ($keluar->scan_path) {
                $disk->delete($keluar->scan_path);
            }
            $keluar->update(['scan_path' => $request->file('scan')->store('keluar-scans', 'public')]);
        }

        return $response;
    }

    public function scan(int $id)
    {
        $keluar = Keluar::findOrFail($id);
        $disk = Storage::disk('public');
        abort_unless($keluar->scan_path && $disk->exists($keluar->scan_path), 404);

        return response()->file($disk->path($keluar->scan_path));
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
