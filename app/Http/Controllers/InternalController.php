<?php

namespace App\Http\Controllers;

use App\Models\Internal;
use App\Models\Tool;
use App\Models\DocumentCounter;
use App\Support\DocumentPdfLayout;
use App\Imports\Calibration\InternalImport;
use App\Imports\Shared\SpreadsheetImportHeaders;
use App\Imports\Shared\SpreadsheetSheetSelector;
use App\Exports\Calibration\InternalExport;
use App\Traits\LogsActivity;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class InternalController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        $filters = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = $filters['tahun'] ?? date('Y');
        $company = $filters['company'] ?? 'HAMATETSU';

        $schedules = Internal::where('tahun', $tahun)
            ->where('company', $company)
            ->orderBy('tool_name', 'asc')
            ->get();

        return view('internal.index', compact('schedules', 'tahun', 'company'));
    }

    public function create(Request $request)
    {
        $tools = Tool::select('tool_name')
            ->distinct()
            ->orderBy('tool_name', 'asc')
            ->get();

        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = (int) ($yearData['tahun'] ?? date('Y'));
        $company = $yearData['company'] ?? 'HAMATETSU';
        return view('internal.create', compact('tools', 'tahun', 'company'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tool_name' => 'required|string|max:255',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
            'tahun' => 'required|integer|between:2000,2100',
            'jan' => 'integer|min:0|max:2147483647', 'feb' => 'integer|min:0|max:2147483647', 'mar' => 'integer|min:0|max:2147483647', 'apr' => 'integer|min:0|max:2147483647',
            'may' => 'integer|min:0|max:2147483647', 'jun' => 'integer|min:0|max:2147483647', 'jul' => 'integer|min:0|max:2147483647', 'aug' => 'integer|min:0|max:2147483647',
            'sep' => 'integer|min:0|max:2147483647', 'oct' => 'integer|min:0|max:2147483647', 'nov' => 'integer|min:0|max:2147483647', 'dec' => 'integer|min:0|max:2147483647',
        ]);

        $data['tool_name'] = strtoupper($data['tool_name']);

        $data['qty'] = array_sum([
            $data['jan'], $data['feb'], $data['mar'], $data['apr'], $data['may'], $data['jun'],
            $data['jul'], $data['aug'], $data['sep'], $data['oct'], $data['nov'], $data['dec']
        ]);

        $internal = Internal::create($data);

        $this->logCreate(
            'internal',
            $internal->id,
            $internal->tool_name . ' - Kalibrasi Internal (' . $internal->tahun . ')',
            $internal->toArray()
        );

        if ($request->input('save_mode') === 'another') {
            return redirect()->route('internal.create', ['tahun' => $data['tahun'], 'company' => $data['company']])
                ->with('success', 'Jadwal berhasil disimpan. Lanjutkan input berikutnya.');
        }

        return redirect()->route('internal.index', ['tahun' => $data['tahun'], 'company' => $data['company']])
            ->with('success', 'Jadwal kalibrasi internal berhasil ditambahkan!');
    }

    public function edit(Internal $internal)
    {
        return view('internal.edit', compact('internal'));
    }

    public function update(Request $request, Internal $internal)
    {
        $dataLama = $internal->toArray();

        $data = $request->validate([
            'tool_name' => 'required|string|max:255',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
            'tahun' => 'required|integer|between:2000,2100',
            'jan' => 'integer|min:0|max:2147483647', 'feb' => 'integer|min:0|max:2147483647', 'mar' => 'integer|min:0|max:2147483647', 'apr' => 'integer|min:0|max:2147483647',
            'may' => 'integer|min:0|max:2147483647', 'jun' => 'integer|min:0|max:2147483647', 'jul' => 'integer|min:0|max:2147483647', 'aug' => 'integer|min:0|max:2147483647',
            'sep' => 'integer|min:0|max:2147483647', 'oct' => 'integer|min:0|max:2147483647', 'nov' => 'integer|min:0|max:2147483647', 'dec' => 'integer|min:0|max:2147483647',
        ]);

        $data['tool_name'] = strtoupper($data['tool_name']);

        $data['qty'] = array_sum([
            $data['jan'], $data['feb'], $data['mar'], $data['apr'], $data['may'], $data['jun'],
            $data['jul'], $data['aug'], $data['sep'], $data['oct'], $data['nov'], $data['dec']
        ]);

        $internal->update($data);

        $this->logUpdate(
            'internal',
            $internal->id,
            $internal->tool_name . ' - Kalibrasi Internal (' . $internal->tahun . ')',
            $dataLama,
            $internal->fresh()->toArray()
        );

        return redirect()->route('internal.index', ['tahun' => $internal->tahun, 'company' => $internal->company])->with('success', 'Jadwal kalibrasi internal berhasil diperbarui!');
    }

    public function destroy(Internal $internal)
    {
        $dataLama = $internal->toArray();
        $internalId = $internal->id;
        $keterangan = $internal->tool_name . ' - Kalibrasi Internal (' . $internal->tahun . ')';

        $internal->delete();

        $this->logDelete('internal', $internalId, $keterangan, $dataLama);

        return redirect()->route('internal.index', ['tahun' => $internal->tahun, 'company' => $internal->company])->with('success', 'Jadwal kalibrasi internal berhasil dihapus!');
    }

    // ===== IMPORT =====
    public function importForm(Request $request)
    {
        $company = $request->validate(['company' => 'nullable|in:HAMATETSU,NISSO GIKEN'])['company'] ?? 'HAMATETSU';
        return view('internal.import', compact('company'));
    }

    public function importStore(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
            'tahun' => 'required|digits:4',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
        ]);

        try {
            $import = SpreadsheetSheetSelector::forHeaders(
                $request->file('file'),
                SpreadsheetImportHeaders::INTERNAL_MONTHLY,
                fn (int $rowHeader) => new InternalImport($request->tahun, $request->company, $rowHeader),
            );
            Excel::import($import, $request->file('file'));

            $this->logActivity(
                'CREATE',
                'internal',
                null,
                'Import Excel Kalibrasi Internal tahun ' . $request->tahun,
                null,
                ['tahun' => $request->tahun, 'file' => $request->file('file')->getClientOriginalName()]
            );

            return redirect()->route('internal.index', ['tahun' => $request->tahun, 'company' => $request->company])
                ->with('success', 'Data berhasil di-import untuk tahun ' . $request->tahun);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    // ===== EXPORT =====
    public function exportExcel(Request $request)
    {
        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = $yearData['tahun'] ?? date('Y');
        $company = $yearData['company'] ?? 'HAMATETSU';
        $filename = 'JADWAL KALIBRASI INTERNAL' . $tahun . '.xlsx';

        $this->logExport('internal', 'Export Excel Kalibrasi Internal tahun ' . $tahun);

        return Excel::download(new InternalExport($tahun, $company), $filename);
    }

    /**
     * Export PDF dengan nomor dokumen otomatis
     */
    public function exportPdf(Request $request)
    {
        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = $yearData['tahun'] ?? date('Y');
        $company = $yearData['company'] ?? 'HAMATETSU';

        $data = Internal::where('tahun', $tahun)
            ->where('company', $company)
            ->orderBy('tool_name', 'asc')
            ->get();

        // ===== GENERATE NOMOR DOKUMEN =====
        $nomorDokumen = DocumentCounter::generateNomor('INT', $tahun, 'QC');

        // ===== LOG ACTIVITY =====
        $this->logExport('internal', 'Export PDF Kalibrasi Internal - Nomor: ' . $nomorDokumen);

        // ===== GENERATE PDF =====
        $pdf = Pdf::loadView('internal.pdf', compact('data', 'tahun', 'company', 'nomorDokumen'))
            ->setPaper('a4', 'landscape');

        DocumentPdfLayout::addPageNumbers($pdf);

        return $pdf->download('kalibrasi-internal-' . $tahun . '.pdf');
    }

    public function downloadTemplate()
    {
        $headers = [
            'tool_name',
            'jan', 'feb', 'mar', 'apr', 'may', 'jun',
            'jul', 'aug', 'sep', 'oct', 'nov', 'dec'
        ];

        $contoh = [
            'CONTOH ALAT',
            1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0
        ];

        $filename = 'template-import-internal.csv';

        $callback = function () use ($headers, $contoh) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, $headers);
            fputcsv($file, $contoh);
            fclose($file);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
