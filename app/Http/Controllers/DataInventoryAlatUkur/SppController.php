<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Models\DataInventoryAlatUkur\Spp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SppController extends BaseInventoryController
{
    protected function sheetKey(): string
    {
        return 'spp';
    }

    protected function modelClass(): string
    {
        return Spp::class;
    }

    protected function baseQuery()
    {
        return Spp::query();
    }

    protected function defaults(): array
    {
        return ['year' => (int) date('Y'), 'status_spp' => 'OPEN'];
    }

    protected function extraIndexData(Request $request): array
    {
        return ['statusSpp' => $request->input('status_spp', '')];
    }

    public function update(Request $request, int $id)
    {
        $request->validate([
            'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remove_scan' => 'nullable|boolean',
        ]);

        $response = parent::update($request, $id);
        $spp = Spp::findOrFail($id);
        $disk = Storage::disk('public');

        if ($request->boolean('remove_scan') && $spp->scan_path) {
            $disk->delete($spp->scan_path);
            $spp->update(['scan_path' => null]);
        }

        if ($request->hasFile('scan')) {
            if ($spp->scan_path) $disk->delete($spp->scan_path);
            $spp->update(['scan_path' => $request->file('scan')->store('spp-scans', 'public')]);
        }

        return $response;
    }

    public function scan(int $id)
    {
        $spp = Spp::findOrFail($id);
        $disk = Storage::disk('public');
        abort_unless($spp->scan_path && $disk->exists($spp->scan_path), 404);

        return response()->file($disk->path($spp->scan_path));
    }
}
