<?php

namespace App\Http\Controllers;

use App\Imports\SpreadsheetInput;
use App\Models\ExternalMachineListUp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExternalMachineListUpController extends Controller
{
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
        $data = $this->exportData($request);
        $sheet = new class($data) implements \Maatwebsite\Excel\Concerns\FromView, \Maatwebsite\Excel\Concerns\ShouldAutoSize {
            public function __construct(private array $data) {}

            public function view(): \Illuminate\Contracts\View\View
            {
                return view('external-calibration-list-up.machine-export', $this->data);
            }
        };

        return \Maatwebsite\Excel\Facades\Excel::download($sheet, "list-up-machine-{$data['year']}.xlsx");
    }

    private function exportData(Request $request): array
    {
        $year = (int) $request->input('tahun', date('Y'));

        return ['year' => $year, 'items' => ExternalMachineListUp::where('tahun', $year)->orderBy('id')->get()];
    }
}