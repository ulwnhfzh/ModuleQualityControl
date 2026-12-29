<?php

namespace App\Http\Controllers;

use App\Exports\ExternalCalibration\ExternalMachineExport;
use App\Imports\Shared\SpreadsheetInput;
use App\Models\ExternalMachineListUp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExternalMachineListUpController extends Controller
{
    use \App\Http\Controllers\Concerns\HandlesCalibrationScan;

    public function uploadScan(Request $request, ExternalMachineListUp $item)
    {
        return $this->saveScan($request, $item, 'certificate_number');
    }

    public function scan(ExternalMachineListUp $item)
    {
        return $this->showScanFile($item);
    }

    public function edit(ExternalMachineListUp $item)
    {
        return view('external-calibration-list-up.machine-edit', compact('item'));
    }

    public function update(Request $request, ExternalMachineListUp $item)
    {
        $data = $request->validate([
            'jgm' => 'nullable|string|max:255',
            'certificate_number' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:5000',
            'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remove_scan' => 'nullable|boolean',
        ]);
        $item->update(collect($data)->except(['scan', 'remove_scan'])->all());
        $this->saveScan($request, $item, 'certificate_number');

        return redirect()->route('external-list-up.machine', ['tahun' => $item->tahun])->with('success', 'Data berhasil diperbarui.');
    }

    public function index(Request $request)
    {
        $year = (int) $request->input('tahun', date('Y'));
        $shop = $request->input('shop');
        $toolName = $request->input('tool_name');

        $base = ExternalMachineListUp::where('tahun', $year);
        $shops = (clone $base)->whereNotNull('shop')->distinct()->orderBy('shop')->pluck('shop');
        $toolNames = (clone $base)->whereNotNull('tool_name')->distinct()->orderBy('tool_name')->pluck('tool_name');

        $items = $base
            ->when($shop, fn ($query) => $query->where('shop', $shop))
            ->when($toolName, fn ($query) => $query->where('tool_name', $toolName))
            ->orderBy('id')
            ->get();

        return view('external-calibration-list-up.machine', compact('year', 'items', 'shop', 'toolName', 'shops', 'toolNames'));
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'tahun' => 'required|integer|between:2000,2100',
            'file' => 'required|file|mimes:xls,xlsx|max:10240',
        ]);

        try {
            $path = $request->file('file')->getRealPath();
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($path)->getSheetByName('MESIN ALAT UKUR');
            if (!$sheet) {
                return back()->with('error', 'Sheet "MESIN ALAT UKUR" tidak ditemukan.');
            }

            $rows = $sheet->toArray(null, false, false, false);

            DB::transaction(function () use ($rows, $data) {
                foreach ($rows as $row) {
                    $cell = fn (int $i) => in_array($v = trim((string) ($row[$i] ?? '')), ['', '-'], true) ? null : $v;
                    if (!is_numeric($cell(0)) || !$cell(1)) continue;

                    $date = SpreadsheetInput::date($cell(7), $cell(1) . ' / calibration date');

                    ExternalMachineListUp::updateOrCreate([
                        'tahun' => $data['tahun'],
                        'tool_name' => $cell(1),
                        'serial_number' => $cell(4),
                        'machine_number' => $cell(5),
                    ], [
                        'machine_model' => $cell(2),
                        'code_number' => $cell(3),
                        'shop' => $cell(6),
                        'calibration_date' => $date,
                        // sama dengan rumus Excel: EDATE(tanggal, 12) - 1
                        'next_calibration_date' => $date ? Carbon::parse($date)->addMonthsNoOverflow(12)->subDay() : null,
                        'jgm' => $cell(9),
                        'certificate_number' => $cell(10),
                        'note' => $cell(11),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Import gagal: ' . $e->getMessage());
        }

        return redirect()->route('external-list-up.machine', ['tahun' => $data['tahun']])->with('success', 'Import berhasil.');
    }

    public function destroy(ExternalMachineListUp $item)
    {
        $item->delete();

        return back()->with('success', 'Data dihapus.');
    }

    public function importForm(Request $request)
    {
        $tahun = (int) $request->input('tahun', date('Y'));

        return view('external-calibration-list-up.machine-import', compact('tahun'));
    }

    public function export(Request $request)
    {
        $filters = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100',
            'shop' => 'nullable|string|max:100',
            'tool_name' => 'nullable|string|max:150',
        ]);
        $year = (int) ($filters['tahun'] ?? date('Y'));

        return Excel::download(
            new ExternalMachineExport($year, $filters['shop'] ?? null, $filters['tool_name'] ?? null),
            "list-up-machine-{$year}.xlsx"
        );
    }
}
