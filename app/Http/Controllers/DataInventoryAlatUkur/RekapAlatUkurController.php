<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\RekapAlatUkur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RekapAlatUkurController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'rekap_alat_ukur';
    }

    protected function modelClass(): string
    {
        return RekapAlatUkur::class;
    }

    protected function baseQuery()
    {
        return RekapAlatUkur::query()
            ->withSum('masuk as total_masuk', 'jumlah_masuk')
            ->withSum('keluar as total_keluar', 'jumlah_keluar');
    }

    protected function applyFilters($query, Request $request)
    {
        if ($request->filled('search')) {
            $term = '%' . $request->input('search') . '%';
            $query->where(fn ($q) => $q->where('kode_alat_ukur', 'like', $term)
                ->orWhere('nama_alat_ukur', 'like', $term));
        }
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }
        return $query;
    }

    protected function extraIndexData(Request $request): array
    {
        return [
            'search' => $request->input('search'),
            'kategori' => $request->input('kategori'),
            'kategoriOptions' => $this->parseType($this->columns()['KATEGORI'][1])[1],
        ];
    }

    protected function computedValues($model): array
    {
        $masuk = (int) ($model->total_masuk ?? 0);
        $keluar = (int) ($model->total_keluar ?? 0);

        return [
            'masuk' => $masuk,
            'keluar' => $keluar,
            'stock_akhir' => (int) $model->stock_awal + $masuk - $keluar,
        ];
    }

    protected function rules(?int $id = null): array
    {
        $rules = parent::rules($id);
        $rules['kode_alat_ukur'][] = Rule::unique('rekap_alat_ukur', 'kode_alat_ukur')->ignore($id);
        return $rules;
    }

    protected function beforeDelete($model): ?string
    {
        if ($model->masuk()->exists() || $model->keluar()->exists()) {
            return 'Alat ini sudah memiliki transaksi masuk/keluar sehingga tidak bisa dihapus.';
        }
        return null;
    }

    public function lookup(string $kode): JsonResponse
    {
        $item = $this->baseQuery()->where('kode_alat_ukur', $kode)->first();

        if (!$item) {
            return response()->json(['found' => false], 404);
        }

        $computed = $this->computedValues($item);

        return response()->json([
            'found' => true,
            'kode_alat_ukur' => $item->kode_alat_ukur,
            'nama_alat_ukur' => $item->nama_alat_ukur,
            'kategori' => $item->kategori,
            'type' => $item->type,
            'size' => $item->size,
            'number_seri' => $item->number_seri,
            'number_reg' => $item->number_reg,
            'number_order' => $item->number_order,
            'stock_awal' => (int) $item->stock_awal,
            'masuk' => $computed['masuk'],
            'keluar' => $computed['keluar'],
            'stock_akhir' => $computed['stock_akhir'],
        ]);
    }
}