<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Kedatangan;
use App\Services\DataInventoryAlatUkur\KedatanganNgSyncService;
use Illuminate\Http\Request;

class KedatanganController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'kedatangan';
    }

    protected function modelClass(): string
    {
        return Kedatangan::class;
    }

    protected function baseQuery()
    {
        return Kedatangan::query();
    }

    protected function applyFilters($query, Request $request)
    {
        $query = parent::applyFilters($query, $request);

        if ($request->filled('tool_name')) {
            $query->where('tool_name', 'like', '%' . trim($request->input('tool_name')) . '%');
        }

        return $query;
    }

    protected function extraIndexData(Request $request): array
    {
        return ['toolName' => $request->input('tool_name')];
    }

    protected function defaults(): array
    {
        return [
            'no' => ((int) Kedatangan::max('no')) + 1,
            'received_date' => now()->format('Y-m-d'),
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['no'] = ((int) Kedatangan::max('no')) + 1;

        $kedatangan = Kedatangan::create($data);
        $this->syncNgToReturn($kedatangan);

        return redirect()->route($this->indexRoute())->with('success', 'Data berhasil disimpan.');
    }

    public function update(Request $request, int $id)
    {
        $kedatangan = Kedatangan::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $kedatangan->update($data);
        $this->syncNgToReturn($kedatangan);

        return redirect()->route($this->indexRoute())->with('success', 'Data berhasil diperbarui.');
    }

    private function syncNgToReturn(Kedatangan $kedatangan): void
    {
        if (strtoupper(trim((string) $kedatangan->status_ng_ok)) === 'NG') {
            app(KedatanganNgSyncService::class)->sync($kedatangan);
        }
    }
}
