<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Kedatangan;
use App\Services\DataInventoryAlatUkur\KedatanganNgSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
        $request->validate([
            'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remove_scan' => 'nullable|boolean',
        ]);

        $kedatangan = Kedatangan::findOrFail($id);
        $data = $request->validate($this->rules($id));
        $kedatangan->update($data);
        $disk = Storage::disk('public');
        if ($request->boolean('remove_scan') && $kedatangan->distribution_scan_path) {
            $disk->delete($kedatangan->distribution_scan_path);
            $kedatangan->update(['distribution_scan_path' => null]);
        }
        if ($request->hasFile('scan')) {
            if ($kedatangan->distribution_scan_path) {
                $disk->delete($kedatangan->distribution_scan_path);
            }
            $kedatangan->update(['distribution_scan_path' => $request->file('scan')->store('kedatangan-scans', 'public')]);
        }
        $this->syncNgToReturn($kedatangan);

        return redirect()->route($this->indexRoute())->with('success', 'Data berhasil diperbarui.');
    }

    public function scan(int $id)
    {
        $kedatangan = Kedatangan::findOrFail($id);
        $disk = Storage::disk('public');
        abort_unless($kedatangan->distribution_scan_path && $disk->exists($kedatangan->distribution_scan_path), 404);

        return response()->file($disk->path($kedatangan->distribution_scan_path));
    }

    private function syncNgToReturn(Kedatangan $kedatangan): void
    {
        if (strtoupper(trim((string) $kedatangan->status_ng_ok)) === 'NG') {
            app(KedatanganNgSyncService::class)->sync($kedatangan);
        }
    }
}
