<?php

namespace App\Http\Controllers;

use App\Models\External;
use App\Models\Internal;
use App\Models\ExternalMachine;
use App\Models\Tool;
use App\Models\DocumentCounter;
use App\Support\DocumentPdfLayout;
use App\Imports\Calibration\ExternalImport;
use App\Imports\Shared\SpreadsheetImportHeaders;
use App\Imports\Shared\SpreadsheetSheetSelector;
use App\Exports\Calibration\ExternalExport;
use App\Imports\Calibration\MachineImport;
use App\Exports\Calibration\MachineExport;
use App\Traits\LogsActivity;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CalibrationController extends Controller
{
    use LogsActivity;

    // ==========================================
    // KALIBRASI EKSTERNAL - SMALL TOOL
    // ==========================================
    public function eksternalSmall(Request $request)
    {
        $filters = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100',
            'company' => 'nullable|in:HAMATETSU,NISSO GIKEN',
            'jenis' => 'nullable|in:eksternal,internal',
        ]);

        $tahun = $filters['tahun'] ?? date('Y');
        $company = $filters['company'] ?? 'HAMATETSU';
        $jenis = $filters['jenis'] ?? 'eksternal';

        if ($jenis === 'internal') {
            // Kalibrasi internal: data difilter per perusahaan (HAMATETSU / NISSO GIKEN)
            $schedules = Internal::where('tahun', $tahun)
                ->where('company', $company)
                ->orderBy('tool_name', 'asc')
                ->get();
        } else {
            // Kalibrasi eksternal: tidak difilter per perusahaan (sesuai use case)
            $schedules = External::where('tahun', $tahun)
                ->orderBy('tool_name', 'asc')
                ->get();
        }

        return view('external.small-tools', compact('schedules', 'tahun', 'company', 'jenis'));
    }

    public function eksternalSmallCreate(Request $request)
    {
        $tools = Tool::select('tool_name')
            ->distinct()
            ->orderBy('tool_name', 'asc')
            ->get();

        $yearData = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100', 
            'company' => 'nullable|in:HAMATETSU,NISSO GIKEN'
        ]);
        
        $tahun = (int) ($yearData['tahun'] ?? date('Y'));
        $company = $yearData['company'] ?? 'HAMATETSU';
        return view('external.create', compact('tools', 'tahun', 'company'));
    }

    public function eksternalSmallStore(Request $request)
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
        $data['qty_set'] = array_sum([
            $data['jan'], $data['feb'], $data['mar'], $data['apr'], $data['may'], $data['jun'],
            $data['jul'], $data['aug'], $data['sep'], $data['oct'], $data['nov'], $data['dec']
        ]);

        $eksternal = External::create($data);

        $this->logCreate(
            'eksternal',
            $eksternal->id,
            $eksternal->tool_name . ' - External Small Tool (' . $eksternal->tahun . ')',
            $eksternal->toArray()
        );

        if ($request->input('save_mode') === 'another') {
            return redirect()->route('eksternal.small.create', ['tahun' => $data['tahun'], 'company' => $data['company']])
                ->with('success', 'Jadwal berhasil disimpan. Lanjutkan input berikutnya.');
        }

        return redirect()->route('eksternal.small', ['tahun' => $data['tahun'], 'company' => $data['company']])
            ->with('success', 'Jadwal kalibrasi eksternal berhasil ditambahkan!');
    }

    public function eksternalSmallEdit(External $eksternal)
    {
        return view('external.edit', compact('eksternal'));
    }

    public function eksternalSmallUpdate(Request $request, External $eksternal)
    {
        $dataLama = $eksternal->toArray();

        $data = $request->validate([
            'tool_name' => 'required|string|max:255',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
            'tahun' => 'required|integer|between:2000,2100',
            'jan' => 'integer|min:0|max:2147483647', 'feb' => 'integer|min:0|max:2147483647', 'mar' => 'integer|min:0|max:2147483647', 'apr' => 'integer|min:0|max:2147483647',
            'may' => 'integer|min:0|max:2147483647', 'jun' => 'integer|min:0|max:2147483647', 'jul' => 'integer|min:0|max:2147483647', 'aug' => 'integer|min:0|max:2147483647',
            'sep' => 'integer|min:0|max:2147483647', 'oct' => 'integer|min:0|max:2147483647', 'nov' => 'integer|min:0|max:2147483647', 'dec' => 'integer|min:0|max:2147483647',
        ]);

        $data['tool_name'] = strtoupper($data['tool_name']);
        $data['qty_set'] = array_sum([
            $data['jan'], $data['feb'], $data['mar'], $data['apr'], $data['may'], $data['jun'],
            $data['jul'], $data['aug'], $data['sep'], $data['oct'], $data['nov'], $data['dec']
        ]);

        $eksternal->update($data);

        $this->logUpdate(
            'eksternal',
            $eksternal->id,
            $eksternal->tool_name . ' - External Small Tool (' . $eksternal->tahun . ')',
            $dataLama,
            $eksternal->fresh()->toArray()
        );

        return redirect()->route('eksternal.small', ['tahun' => $eksternal->tahun, 'company' => $eksternal->company])->with('success', 'Jadwal kalibrasi eksternal berhasil diperbarui!');
    }

    public function eksternalSmallDestroy(External $eksternal)
    {
        $dataLama = $eksternal->toArray();
        $eksternalId = $eksternal->id;
        $keterangan = $eksternal->tool_name . ' - External Small Tool (' . $eksternal->tahun . ')';

        $eksternal->delete();

        $this->logDelete('eksternal', $eksternalId, $keterangan, $dataLama);

        return redirect()->route('eksternal.small', ['tahun' => $eksternal->tahun, 'company' => $eksternal->company])->with('success', 'Jadwal kalibrasi eksternal berhasil dihapus!');
    }

    // ===== IMPORT EKSTERNAL SMALL =====
    public function eksternalSmallImportForm(Request $request)
    {
        $company = $request->validate(['company' => 'nullable|in:HAMATETSU,NISSO GIKEN'])['company'] ?? 'HAMATETSU';
        return view('external.import', compact('company'));
    }

    public function eksternalSmallImportStore(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
            'tahun' => 'required|digits:4',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
        ]);

        try {
            $import = SpreadsheetSheetSelector::forHeaders(
                $request->file('file'),
                SpreadsheetImportHeaders::EXTERNAL_SMALL_IMPORT,
                fn (int $rowHeader) => new ExternalImport($request->tahun, $request->company, $rowHeader),
            );
            Excel::import($import, $request->file('file'));

            $this->logActivity(
                'CREATE',
                'eksternal',
                null,
                'Import Excel External Small Tool tahun ' . $request->tahun,
                null,
                ['tahun' => $request->tahun, 'file' => $request->file('file')->getClientOriginalName()]
            );

            return redirect()->route('eksternal.small', ['tahun' => $request->tahun, 'company' => $request->company])
                ->with('success', 'Data berhasil di-import untuk tahun ' . $request->tahun);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    // ===== EXPORT EKSTERNAL SMALL =====
    public function eksternalSmallExportExcel(Request $request)
    {
        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = $yearData['tahun'] ?? date('Y');
        $company = $yearData['company'] ?? 'HAMATETSU';
        $filename = 'kalibrasi-small-tool-' . $tahun . '.xlsx';

        $this->logExport('eksternal', 'Export Excel External Small Tool tahun ' . $tahun);

        return Excel::download(new ExternalExport($tahun, $company), $filename);
    }

    /**
     * Export PDF External Small dengan nomor dokumen otomatis
     */
    public function eksternalSmallExportPdf(Request $request)
    {
        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = $yearData['tahun'] ?? date('Y');
        $company = $yearData['company'] ?? 'HAMATETSU';

        // Kalibrasi eksternal tidak difilter per perusahaan (sesuai use case)
        $data = External::where('tahun', $tahun)
            ->orderBy('tool_name', 'asc')
            ->get();

        // ===== GENERATE NOMOR DOKUMEN =====
        $nomorDokumen = DocumentCounter::generateNomor('EKS', $tahun, 'QC');

        // ===== LOG ACTIVITY =====
        $this->logExport('eksternal', 'Export PDF External Small Tool - Nomor: ' . $nomorDokumen);

        // ===== GENERATE PDF =====
        $pdf = Pdf::loadView('external.pdf', compact('data', 'tahun', 'company', 'nomorDokumen'))
            ->setPaper('a4', 'landscape');

        DocumentPdfLayout::addPageNumbers($pdf);

        return $pdf->download('kalibrasi-small-tool-' . $tahun . '.pdf');
    }

    public function eksternalSmallDownloadTemplate()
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

        $filename = 'template-import-eksternal-small.csv';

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

    // ==========================================
    // KALIBRASI EKSTERNAL - MESIN
    // ==========================================
    public function mesin(Request $request)
    {
        $filters = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100', 
            'company' => 'nullable|in:HAMATETSU,NISSO GIKEN'
        ]);
        
        $tahun = $filters['tahun'] ?? date('Y');
        $company = $filters['company'] ?? 'HAMATETSU';

        // UPDATE: Tambahkan filter ->where('company', $company)
        $machines = ExternalMachine::where('tahun', $tahun)
            ->where('company', $company)
            ->orderBy('tool_name', 'asc')
            ->get();

        return view('machines.index', compact('machines', 'tahun', 'company'));
    }

    public function mesinCreate(Request $request)
    {
        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = (int) ($yearData['tahun'] ?? date('Y'));
        $company = $yearData['company'] ?? 'HAMATETSU';
        return view('machines.create', compact('tahun', 'company'));
    }

    public function mesinStore(Request $request)
    {
        $data = $request->validate([
            'tool_name'      => 'required|string|max:255',
            'company'        => 'required|in:HAMATETSU,NISSO GIKEN',
            'machine_model'  => 'nullable|string|max:255',
            'code_number'    => 'nullable|string|max:255',
            'serial_number'  => 'nullable|string|max:255',
            'maker'          => 'nullable|string|max:255',
            'no_machine'     => 'nullable|string|max:255',
            'retension'      => 'nullable|string|max:255',
            'start_date'     => 'nullable|date',
            'next_date'      => 'nullable|date',
            'tahun'          => 'required|integer|between:2000,2100',
            'jan' => 'integer|min:0|max:2147483647', 'feb' => 'integer|min:0|max:2147483647', 'mar' => 'integer|min:0|max:2147483647', 'apr' => 'integer|min:0|max:2147483647',
            'may' => 'integer|min:0|max:2147483647', 'jun' => 'integer|min:0|max:2147483647', 'jul' => 'integer|min:0|max:2147483647', 'aug' => 'integer|min:0|max:2147483647',
            'sep' => 'integer|min:0|max:2147483647', 'oct' => 'integer|min:0|max:2147483647', 'nov' => 'integer|min:0|max:2147483647', 'dec' => 'integer|min:0|max:2147483647',
        ]);

        $data['tool_name'] = strtoupper($data['tool_name']);
        $data['total'] = array_sum([
            $data['jan'], $data['feb'], $data['mar'], $data['apr'], $data['may'], $data['jun'],
            $data['jul'], $data['aug'], $data['sep'], $data['oct'], $data['nov'], $data['dec']
        ]);

        $mesin = ExternalMachine::create($data);

        $this->logCreate(
            'mesin',
            $mesin->id,
            $mesin->tool_name . ' - Machine Alat Ukur (' . $mesin->tahun . ')',
            $mesin->toArray()
        );

        if ($request->input('save_mode') === 'another') {
            return redirect()->route('mesin.create', ['tahun' => $data['tahun'], 'company' => $data['company']])
                ->with('success', 'Data mesin berhasil disimpan. Lanjutkan input berikutnya.');
        }

        return redirect()->route('mesin.index', ['tahun' => $data['tahun'], 'company' => $data['company']])
            ->with('success', 'Data mesin berhasil ditambahkan!');
    }

    public function mesinEdit(ExternalMachine $mesin)
    {
        return view('machines.edit', compact('mesin'));
    }

    public function mesinUpdate(Request $request, ExternalMachine $mesin)
    {
        $dataLama = $mesin->toArray();

        $data = $request->validate([
            'tool_name'      => 'required|string|max:255',
            'company'        => 'required|in:HAMATETSU,NISSO GIKEN',
            'machine_model'  => 'nullable|string|max:255',
            'code_number'    => 'nullable|string|max:255',
            'serial_number'  => 'nullable|string|max:255',
            'maker'          => 'nullable|string|max:255',
            'no_machine'     => 'nullable|string|max:255',
            'retension'      => 'nullable|string|max:255',
            'start_date'     => 'nullable|date',
            'next_date'      => 'nullable|date',
            'tahun'          => 'required|integer|between:2000,2100',
            'jan' => 'integer|min:0|max:2147483647', 'feb' => 'integer|min:0|max:2147483647', 'mar' => 'integer|min:0|max:2147483647', 'apr' => 'integer|min:0|max:2147483647',
            'may' => 'integer|min:0|max:2147483647', 'jun' => 'integer|min:0|max:2147483647', 'jul' => 'integer|min:0|max:2147483647', 'aug' => 'integer|min:0|max:2147483647',
            'sep' => 'integer|min:0|max:2147483647', 'oct' => 'integer|min:0|max:2147483647', 'nov' => 'integer|min:0|max:2147483647', 'dec' => 'integer|min:0|max:2147483647',
        ]);

        $data['tool_name'] = strtoupper($data['tool_name']);
        $data['total'] = array_sum([
            $data['jan'], $data['feb'], $data['mar'], $data['apr'], $data['may'], $data['jun'],
            $data['jul'], $data['aug'], $data['sep'], $data['oct'], $data['nov'], $data['dec']
        ]);

        $mesin->update($data);

        $this->logUpdate(
            'mesin',
            $mesin->id,
            $mesin->tool_name . ' - Machine Alat Ukur (' . $mesin->tahun . ')',
            $dataLama,
            $mesin->fresh()->toArray()
        );

        return redirect()->route('mesin.index', ['tahun' => $mesin->tahun, 'company' => $mesin->company])
            ->with('success', 'Data mesin berhasil diperbarui!');
    }

    public function mesinDestroy(ExternalMachine $mesin)
    {
        $dataLama = $mesin->toArray();
        $mesinId = $mesin->id;
        $keterangan = $mesin->tool_name . ' - Machine Alat Ukur (' . $mesin->tahun . ')';

        $mesin->delete();

        $this->logDelete('mesin', $mesinId, $keterangan, $dataLama);

        return redirect()->route('mesin.index', ['tahun' => $mesin->tahun, 'company' => $mesin->company])
            ->with('success', 'Data mesin berhasil dihapus!');
    }

    // ===== IMPORT EKSTERNAL MESIN =====
    public function mesinImportForm(Request $request)
    {
        $company = $request->validate(['company' => 'nullable|in:HAMATETSU,NISSO GIKEN'])['company'] ?? 'HAMATETSU';
        return view('machines.import', compact('company'));
    }

    public function mesinImportStore(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
            'tahun' => 'required|digits:4',
            'company' => 'required|in:HAMATETSU,NISSO GIKEN',
        ]);

        try {
            $import = SpreadsheetSheetSelector::forHeaders(
                $request->file('file'),
                [
                    SpreadsheetImportHeaders::TOOL_NAME,
                    ['machine_model', 'model_mesin'],
                    ['serial_number', 'number_seri', 'nomor_seri'],
                    ['next_date', 'tanggal_berikutnya', 'next_calibration'],
                ],
                fn (int $rowHeader) => new MachineImport($request->tahun, $request->company, $rowHeader),
            );
            Excel::import($import, $request->file('file'));

            $this->logActivity(
                'CREATE',
                'mesin',
                null,
                'Import Excel Machine Alat Ukur tahun ' . $request->tahun,
                null,
                ['tahun' => $request->tahun, 'file' => $request->file('file')->getClientOriginalName()]
            );

            return redirect()->route('mesin.index', ['tahun' => $request->tahun, 'company' => $request->company])
                ->with('success', 'Data berhasil di-import untuk tahun ' . $request->tahun);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    // ===== EXPORT EKSTERNAL MESIN =====
    public function mesinExportExcel(Request $request)
    {
        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = $yearData['tahun'] ?? date('Y');
        $company = $yearData['company'] ?? 'HAMATETSU';
        $filename = 'kalibrasi-mesin-' . $tahun . '.xlsx';

        $this->logExport('mesin', 'Export Excel Machine Alat Ukur tahun ' . $tahun);

        return Excel::download(new MachineExport($tahun, $company), $filename);
    }

    /**
     * Export PDF Machine dengan nomor dokumen otomatis
     */
    public function mesinExportPdf(Request $request)
    {
        $yearData = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'company' => 'nullable|in:HAMATETSU,NISSO GIKEN']);
        $tahun = $yearData['tahun'] ?? date('Y');
        $company = $yearData['company'] ?? 'HAMATETSU';

        // UPDATE: Tambahkan filter ->where('company', $company)
        $data = ExternalMachine::where('tahun', $tahun)
            ->where('company', $company)
            ->orderBy('tool_name', 'asc')
            ->get();

        // ===== GENERATE NOMOR DOKUMEN =====
        $nomorDokumen = DocumentCounter::generateNomor('MSN', $tahun, 'QC');

        // ===== LOG ACTIVITY =====
        $this->logExport('mesin', 'Export PDF External Machine - Nomor: ' . $nomorDokumen);

        // ===== GENERATE PDF =====
        $pdf = Pdf::loadView('machines.pdf', compact('data', 'tahun', 'company', 'nomorDokumen'))
            ->setPaper('a4', 'landscape');

        DocumentPdfLayout::addPageNumbers($pdf);

        return $pdf->download('kalibrasi-mesin-' . $tahun . '.pdf');
    }

    public function mesinDownloadTemplate()
    {
        $headers = [
            'tool_name', 'machine_model', 'code_number', 'serial_number',
            'maker', 'no_machine', 'retension', 'start_date', 'next_date',
            'jan', 'feb', 'mar', 'apr', 'may', 'jun',
            'jul', 'aug', 'sep', 'oct', 'nov', 'dec'
        ];

        $contoh = [
            'CONTOH MESIN', 'SJ-210', '178-560-01', '301241402',
            'MITUTOYO', '01-42', '3/YEAR', '2026-01-01', '2027-01-01',
            1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0
        ];

        $filename = 'template-import-eksternal-mesin.csv';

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