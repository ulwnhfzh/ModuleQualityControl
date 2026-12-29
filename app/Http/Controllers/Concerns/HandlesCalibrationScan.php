<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

trait HandlesCalibrationScan
{
    protected function saveScan(Request $request, $item, string $numberField)
    {
        $data = $request->validate([
            $numberField => 'nullable|string|max:100',
            'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remove_scan' => 'nullable|boolean',
        ]);
        $disk = Storage::disk('public');
        if ($request->boolean('remove_scan') && $item->scan_path) {
            $disk->delete($item->scan_path);
            $item->scan_path = null;
            $item->{$numberField} = null;
        }
        if ($request->hasFile('scan')) {
            if ($item->scan_path) $disk->delete($item->scan_path);
            $item->scan_path = $request->file('scan')->store('external-scans', 'public');
        }
        if (array_key_exists($numberField, $data)) $item->{$numberField} = $data[$numberField];
        $item->save();
        return back()->with('success', 'Nomor sertifikat dan scan berhasil diperbarui.');
    }

    protected function showScanFile($item)
    {
        $disk = Storage::disk('public');
        abort_unless($item->scan_path && $disk->exists($item->scan_path), 404);
        return response()->file($disk->path($item->scan_path));
    }
}
