<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Exports\DataInventoryAlatUkur\InventorySheetExport;
use App\Http\Controllers\Controller;
use App\Models\DataInventoryAlatUkur\Kedatangan;
use App\Models\DataInventoryAlatUkur\Keluar;
use App\Models\DataInventoryAlatUkur\Masuk;
use App\Models\DataInventoryAlatUkur\RekapAlatUkur;
use App\Models\DataInventoryAlatUkur\ReturnPleaseUpdate;
use App\Models\DataInventoryAlatUkur\Spp;
use App\Services\DataInventoryAlatUkur\InventorySheetImporter;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class InventorySheetController extends Controller
{
    private const MODELS = [
        'spp' => Spp::class,
        'kedatangan' => Kedatangan::class,
        'return_please_update' => ReturnPleaseUpdate::class,
        'rekap_alat_ukur' => RekapAlatUkur::class,
        'masuk' => Masuk::class,
        'keluar' => Keluar::class,
    ];

    public function importForm(string $sheetKey): View
    {
        return view('DataInventoryAlatUkur.ImportSheet', [
            'sheet' => $this->settings($sheetKey),
            'backUrl' => route('DataInventoryAlatUkur.' . $this->settings($sheetKey)['route'] . '.index'),
        ]);
    }

    public function importStore(Request $request, string $sheetKey, InventorySheetImporter $importer): RedirectResponse
    {
        $settings = $this->settings($sheetKey);
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:51200'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'File harus berformat XLSX atau XLS.',
            'file.max' => 'Ukuran file maksimal 50 MB.',
        ]);

        try {
            $result = $importer->import($validated['file']->getRealPath(), $sheetKey);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors([
                'file' => 'Impor gagal. Pastikan baris pertama berisi header tabel yang sesuai dan isi kolom wajib sudah benar.',
            ]);
        }

        $sheetName = $result['sheet_name'] ?? $settings['excel_sheet'];
        $message = "Impor {$sheetName} selesai. " . number_format($result['count']) . ' baris masuk.';
        $redirect = redirect()->route(
            'DataInventoryAlatUkur.' . $settings['route'] . '.index',
            !empty($result['default_year']) ? ['tahun' => $result['default_year']] : [],
        );

        if ($result['count'] === 0) {
            $message = "Belum ada baris yang masuk dari sheet {$sheetName}. Cek catatan impor untuk melihat alasannya.";

            return $redirect->with('error', $message)
                ->with('importWarnings', $result['warnings']);
        }

        return $redirect
            ->with('success', $message)
            ->with('importWarnings', $result['warnings']);
    }

    public function export(Request $request, string $sheetKey): BinaryFileResponse
    {
        $settings = $this->settings($sheetKey);
        $columns = $settings['columns'];
        $headers = array_keys($columns);
        $rows = [];
        $models = $this->filteredQuery($sheetKey, $request)->orderBy('id')->get();

        foreach ($models as $index => $model) {
            $computed = $this->computedValues($sheetKey, $model);
            $row = [];

            foreach ($columns as [$key, $type]) {
                $value = match ($type) {
                    'auto' => $index + 1,
                    'computed' => $computed[$key] ?? null,
                    'from_rekap' => $model->rekap?->{$key},
                    default => $model->{$key} ?? null,
                };

                if ($value instanceof DateTimeInterface) {
                    $value = $value->format('Y-m-d');
                }
                $row[] = $value;
            }

            $rows[] = $row;
        }

        return Excel::download(
            new InventorySheetExport($headers, $rows, $settings['excel_sheet']),
            str_replace(' ', '-', strtolower($settings['route'])) . '.xlsx',
        );
    }

    private function settings(string $sheetKey): array
    {
        abort_unless(isset(self::MODELS[$sheetKey]), 404);
        return config("DataInventoryAlatUkur.sheets.{$sheetKey}");
    }

    private function filteredQuery(string $sheetKey, Request $request): Builder
    {
        $modelClass = self::MODELS[$sheetKey];
        $query = $modelClass::query();

        if ($sheetKey === 'rekap_alat_ukur') {
            $query->withSum('masuk as total_masuk', 'jumlah_masuk')
                ->withSum('keluar as total_keluar', 'jumlah_keluar');
            if ($request->filled('search')) {
                $term = '%' . $request->input('search') . '%';
                $query->where(fn (Builder $builder) => $builder->where('kode_alat_ukur', 'like', $term)
                    ->orWhere('nama_alat_ukur', 'like', $term));
            }
            if ($request->filled('kategori')) {
                $query->where('kategori', $request->input('kategori'));
            }
        }

        if ($sheetKey === 'kedatangan' && $request->filled('tool_name')) {
            $query->where('tool_name', 'like', '%' . trim($request->input('tool_name')) . '%');
        }

        if (in_array($sheetKey, ['masuk', 'keluar'], true)) {
            $query->with('rekap');
        }

        $filterColumn = config("DataInventoryAlatUkur.sheets.{$sheetKey}.filter_column");
        if ($filterColumn === 'year' && $request->integer('tahun')) {
            $query->where('year', $request->integer('tahun'));
        } elseif ($filterColumn && $filterColumn !== 'year') {
            if ($request->integer('tahun')) {
                $query->whereYear($filterColumn, $request->integer('tahun'));
            }
            if ($request->integer('bulan')) {
                $query->whereMonth($filterColumn, $request->integer('bulan'));
            }
        }

        return $query;
    }

    private function computedValues(string $sheetKey, $model): array
    {
        if ($sheetKey !== 'rekap_alat_ukur') {
            return [];
        }

        $masuk = (int) ($model->total_masuk ?? 0);
        $keluar = (int) ($model->total_keluar ?? 0);

        return [
            'masuk' => $masuk,
            'keluar' => $keluar,
            'stock_akhir' => (int) $model->stock_awal + $masuk - $keluar,
        ];
    }
}
