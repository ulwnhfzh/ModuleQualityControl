<?php

namespace App\Http\Controllers;

use App\Exports\ExternalCalibration\ExternalCalibrationListUpExport;
use App\Imports\ExternalCalibration\ExternalCalibrationListUpImport;
use App\Imports\Shared\AnnualStatusWorkbookImport;
use App\Imports\Shared\SpreadsheetImportHeaders;
use App\Imports\Shared\SpreadsheetSheetSelector;
use App\Models\ExternalCalibrationListUp;
use App\Models\ProductionData;
use App\Services\ListUpNgStatusSynchronizer;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class ExternalCalibrationListUpController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100',
            'tool_name' => 'nullable|string|max:255',
            'shop' => 'nullable|string|max:100',
        ]);
        $year = (int) ($filters['tahun'] ?? date('Y'));

        if (($filters['category'] ?? null) === 'machine') {
            $machines = \App\Models\ExternalMachine::where('tahun', $year)
            ->where('company', 'HAMATETSU')
            ->orderBy('tool_name')
            ->orderBy('no_machine')
            ->get();

            return view('external-calibration-list-up.machine', compact('year', 'machines'));
        }
        $toolName = trim($filters['tool_name'] ?? '');
        $shop = $filters['shop'] ?? '';
        $query = ExternalCalibrationListUp::where('tahun', $year);
        $shops = (clone $query)->whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $shops = $this->mergeProductionShopOptions($year, $shops);
        $toolNameList = $this->scheduleToolNameOptions($year, $shop);
        if ($toolName !== '' && !$toolNameList->contains($toolName)) {
            $toolName = '';
        }
        if ($toolName !== '') $query->where('tool_name', $toolName);
        if ($shop !== '') $query->where('shop', $shop);
        $schedules = $query->orderBy('tool_name')->orderBy('registration_number')->orderBy('id')
            ->simplePaginate(100)->withQueryString();

        return view('external-calibration-list-up.index', compact('year', 'schedules', 'shops', 'toolNameList', 'toolName', 'shop'));
    }

    private function scheduleToolNameOptions(int $year, string $shop): Collection
    {
        $query = ExternalCalibrationListUp::query()->where('tahun', $year);
        if ($shop !== '') {
            $query->where('shop', $shop);
        }

        return $query->whereNotNull('tool_name')
            ->where('tool_name', '<>', '')
            ->distinct()
            ->orderBy('tool_name')
            ->pluck('tool_name');
    }

    private function productionToolNameOptions(int $year, string $shop): Collection
    {
        $query = ProductionData::query()
            ->where('year', $year)
            ->where('is_year_template', false)
            ->whereNotNull('tool_name')
            ->where('tool_name', '<>', '');

        if ($shop !== '') {
            $divisions = in_array(mb_strtoupper(trim($shop)), ['LSCC', 'L.SCC', 'LINE SCC'], true)
                ? ['LSCC', 'L.SCC', 'LINE SCC']
                : [$shop];
            $query->whereIn('division', $divisions);
        }

        return $query->distinct()->orderBy('tool_name')->pluck('tool_name');
    }

    private function mergeProductionShopOptions(int $year, Collection $scheduleShops): Collection
    {
        return $scheduleShops
            ->merge(ProductionData::query()
                ->where('year', $year)
                ->where('is_year_template', false)
                ->whereNotNull('division')
                ->where('division', '<>', '')
                ->distinct()
                ->orderBy('division')
                ->pluck('division'))
            ->filter(fn ($shop) => trim((string) $shop) !== '')
            ->unique()
            ->sort()
            ->values();
    }

    public function create(Request $request)
    {
        $year = (int) ($request->validate(['tahun' => 'nullable|integer|between:2000,2100'])['tahun'] ?? date('Y'));
        $toolNameList = $this->productionToolNameOptions($year, '');
        return view('external-calibration-list-up.form', compact('year', 'toolNameList') + ['item' => new ExternalCalibrationListUp()]);
    }

    public function store(Request $request)
    {
        $item = ExternalCalibrationListUp::create($this->validated($request));
        $this->applyScan($request, $item);
        app(ListUpNgStatusSynchronizer::class)->syncTarget('external_calibration', $item->id);
        $this->logCreate('external_calibration_list_up', $item->id, $item->tool_name . ' - External Calibration (' . $item->tahun . ')', $item->toArray());
        return redirect()->route('external-list-up.index', ['tahun' => $item->tahun])->with('success', 'List Up External Calibration berhasil ditambahkan.');
    }

    public function edit(ExternalCalibrationListUp $item)
    {
        $year = $item->tahun;
        $toolNameList = $this->productionToolNameOptions($year, '');
        if (!$toolNameList->contains($item->tool_name)) {
            $toolNameList->prepend($item->tool_name);
        }

        return view('external-calibration-list-up.form', compact('year', 'item', 'toolNameList'));
    }

    public function update(Request $request, ExternalCalibrationListUp $item)
    {
        $before = $item->toArray();
        $item->update($this->validated($request));
        $this->applyScan($request, $item);
        app(ListUpNgStatusSynchronizer::class)->syncTarget('external_calibration', $item->id);
        $this->logUpdate('external_calibration_list_up', $item->id, $item->tool_name . ' - External Calibration (' . $item->tahun . ')', $before, $item->fresh()->toArray());
        return redirect()->route('external-list-up.index', ['tahun' => $item->tahun])->with('success', 'List Up External Calibration berhasil diperbarui.');
    }

    public function destroy(ExternalCalibrationListUp $item)
    {
        $year = $item->tahun;
        $this->logDelete('external_calibration_list_up', $item->id, $item->tool_name . ' - External Calibration (' . $year . ')', $item->toArray());
        $item->delete();
        app(ListUpNgStatusSynchronizer::class)->syncTarget('external_calibration', $item->id);
        return redirect()->route('external-list-up.index', ['tahun' => $year])->with('success', 'Data berhasil dihapus.');
    }

    /**
     * Menampilkan halaman form upload file Excel.
     */
    public function importForm(Request $request)
    {
        $tahun = $request->input('tahun', date('Y'));
        return view('external-calibration-list-up.import', compact('tahun'));
    }

    public function import(Request $request)
    {
        // Jenis Machine diteruskan ke controller mesin yang sudah ada
        if ($request->input('jenis') === 'machine') {
            return app(ExternalMachineListUpController::class)->import($request);
        }

        $data = $request->validate(['tahun' => 'required|integer|between:2000,2100', 'file' => 'required|file|mimes:xls,xlsx|max:10240']);
        $annualImport = null;
        try {
            $path = $request->file('file')->getRealPath();
            if (AnnualStatusWorkbookImport::supports($path, 'external_calibration', (int) $data['tahun'])) {
                $annualImport = new AnnualStatusWorkbookImport($path, 'external_calibration', (int) $data['tahun']);
                $annualImport->import($path);
            } else {
                $import = SpreadsheetSheetSelector::forHeaders(
                    $request->file('file'),
                    [
                        SpreadsheetImportHeaders::TOOL_NAME,
                        ['specification', 'spesifikasi'],
                        ['number_seri', 'serial_number', 'nomor_seri'],
                        ['number_registration', 'registration_number', 'number_reg', 'nomor_registrasi'],
                        ['calibration_date', 'tanggal_kalibrasi'],
                        ['next_calibration_date', 'tanggal_kalibrasi_berikutnya'],
                    ],
                    fn (int $headerRow) => new ExternalCalibrationListUpImport((int) $data['tahun'], $headerRow),
                );
                Excel::import($import, $request->file('file'));
            }
            app(ListUpNgStatusSynchronizer::class)->syncYear((int) $data['tahun']);
            $this->logActivity('CREATE', 'external_calibration_list_up', null, 'Import External Calibration tahun ' . $data['tahun'], null, ['file' => $request->file('file')->getClientOriginalName()]);
            $message = 'Workbook List Up External Calibration berhasil diimpor.';
            if ($annualImport !== null) {
                $message .= ' Baris diproses: ' . $annualImport->getImportedCount()
                    . '; dilewati karena konflik status: ' . $annualImport->getSkippedConflictCount()
                    . '; status OK dipertahankan: ' . $annualImport->getProtectedOkCount()
                    . '; dilewati karena tanggal tidak valid: ' . count($annualImport->getSkippedInvalidRows()) . '.';
            }
            return redirect()->route('external-list-up.index', ['tahun' => $data['tahun']])->with('success', $message);
        } catch (\Throwable $exception) {
            return redirect()->route('external-list-up.index', ['tahun' => $data['tahun']])->with('error', 'Import gagal: ' . $exception->getMessage());
        }
    }

    public function export(Request $request)
    {
        $year = (int) ($request->validate(['tahun' => 'nullable|integer|between:2000,2100'])['tahun'] ?? date('Y'));
        $this->logExport('external_calibration_list_up', 'Export List Up External Calibration tahun ' . $year);
        return Excel::download(new ExternalCalibrationListUpExport($year), "list-up-external-calibration-{$year}.xlsx");
    }

    /** Menampilkan file scan hasil kalibrasi di dalam pratinjau. */
    public function scan(ExternalCalibrationListUp $item)
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        abort_unless($item->scan_path && $disk->exists($item->scan_path), 404);

        return response()->file($disk->path($item->scan_path));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tahun' => 'required|integer|between:2000,2100',
            'tool_name' => 'required|string|max:150',
            'specification' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:100',
            'registration_number' => 'nullable|string|max:100',
            'shop' => 'nullable|string|max:100',
            'calibration_date' => 'nullable|date',
            'next_calibration_date' => 'nullable|date|after_or_equal:calibration_date',
            'jgm' => 'nullable|string|max:30',
            'note' => 'nullable|string|max:5000',
            'calibration_number' => 'nullable|string|max:100',
            'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remove_scan' => 'nullable|boolean',
        ]);
        $data['tool_name'] = mb_strtoupper($data['tool_name']);
        unset($data['scan'], $data['remove_scan']); // ditangani terpisah oleh applyScan()
        return $data;
    }

    /** Menyimpan, mengganti, atau menghapus file scan hasil kalibrasi. Menghapus scan juga mengosongkan nomor sertifikat. */
    private function applyScan(Request $request, ExternalCalibrationListUp $item): void
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');

        if ($request->boolean('remove_scan') && $item->scan_path) {
            $disk->delete($item->scan_path);
            $item->update(['scan_path' => null, 'calibration_number' => null]);
        }

        if ($request->hasFile('scan')) {
            if ($item->scan_path) {
                $disk->delete($item->scan_path);
            }
            $path = $request->file('scan')->store('external-scans', 'public');
            $item->update(['scan_path' => $path]);
        }
    }
}