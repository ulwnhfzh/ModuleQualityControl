<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Http\Controllers\Controller;
use App\Services\DataInventoryAlatUkur\InventoryImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class InventoryImportController extends Controller
{
    public function create(): View
    {
        return view('DataInventoryAlatUkur.Import');
    }

    public function store(Request $request, InventoryImporter $importer): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:51200'],
        ], [
            'file.required' => 'Pilih file workbook terlebih dahulu.',
            'file.mimes' => 'File harus berformat XLSX atau XLS.',
            'file.max' => 'Ukuran file maksimal 50 MB.',
        ]);

        try {
            $result = $importer->import($validated['file']->getRealPath(), $request->boolean('fresh'));
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors([
                'file' => 'Impor gagal. Periksa nama sheet dan struktur workbook, lalu lihat log aplikasi untuk rincian.',
            ]);
        }

        $summary = collect($result['counts'])
            ->map(fn (int $count, string $table) => strtoupper(str_replace('_', ' ', $table)) . ': ' . number_format($count))
            ->implode(' · ');

        return redirect()->route('DataInventoryAlatUkur.spp.index')
            ->with('success', 'Impor selesai. ' . ($summary ?: 'Tidak ada baris data baru.'))
            ->with('importWarnings', $result['warnings']);
    }
}
