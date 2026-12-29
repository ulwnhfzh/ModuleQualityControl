<?php

namespace App\Http\Controllers;

use App\Exports\ExternalCalibration\ExternalListUpSheet;
use App\Imports\Shared\SpreadsheetInput;
use App\Models\ExternalMasterCalibratorListUp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExternalMasterCalibratorListUpController extends Controller
{
    use \App\Http\Controllers\Concerns\HandlesCalibrationScan;

    public function uploadScan(Request $request, ExternalMasterCalibratorListUp $item)
    {
        return $this->saveScan($request, $item, 'calibration_number');
    }

    public function scan(ExternalMasterCalibratorListUp $item)
    {
        return $this->showScanFile($item);
    }

    public function edit(ExternalMasterCalibratorListUp $item)
    {
        $toolNameList = ExternalMasterCalibratorListUp::where('tahun', $item->tahun)
            ->orderBy('tool_name')->distinct()->pluck('tool_name');
        $year = $item->tahun;

        return view('external-calibration-list-up.master-edit', compact('item', 'toolNameList', 'year'));
    }

    public function update(Request $request, ExternalMasterCalibratorListUp $item)
    {
        $data = $request->validate([
            'calibration_date' => 'nullable|date',
            'next_calibration_date' => 'nullable|date|after_or_equal:calibration_date',
            'jgm' => 'nullable|string|max:30',
            'calibration_number' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:5000',
            'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'remove_scan' => 'nullable|boolean',
        ]);
        $item->update(collect($data)->except(['scan', 'remove_scan'])->all());
        $this->saveScan($request, $item, 'calibration_number');

        return redirect()->route('external-list-up.master', ['tahun' => $item->tahun])->with('success', 'Data berhasil diperbarui.');
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'tahun' => 'nullable|integer|between:2000,2100',
            'tool_name' => 'nullable|string|max:255',
            'shop' => 'nullable|string|max:100',
        ]);
        $year = (int) ($filters['tahun'] ?? date('Y'));
        $toolName = trim($filters['tool_name'] ?? '');
        $shop = $filters['shop'] ?? '';

        $query = ExternalMasterCalibratorListUp::where('tahun', $year);
        $shops = (clone $query)->whereNotNull('shop')->where('shop', '<>', '')
            ->distinct()->orderBy('shop')->pluck('shop');
        $toolNameList = (clone $query)
            ->when($shop !== '', fn ($q) => $q->where('shop', $shop))
            ->distinct()->orderBy('tool_name')->pluck('tool_name');
        if ($toolName !== '' && !$toolNameList->contains($toolName)) {
            $toolName = '';
        }

        if ($toolName !== '') $query->where('tool_name', $toolName);
        if ($shop !== '') $query->where('shop', $shop);

        $schedules = $query->orderBy('sort_order')->orderBy('id')
            ->simplePaginate(100)->withQueryString();

        return view('external-calibration-list-up.master', compact('year', 'schedules', 'shops', 'toolNameList', 'toolName', 'shop'));
    }

    public function importForm(Request $request)
    {
        $tahun = (int) $request->input('tahun', date('Y'));

        return view('external-calibration-list-up.master-import', compact('tahun'));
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
            $book = $reader->load($path);
            $year = (int) $data['tahun'];

            $records = [];

            // 1) Format file asli: sheet "MASTER CALIBRATOR"
            if ($sheet = $this->findMasterSheet($book)) {
                $records = $this->parseRows($sheet->toArray(null, true, false, false), $year);
            }

            // 2) Format tabel biasa (misalnya hasil Export): cari header "TOOL NAME" di semua sheet
            if (!$records) {
                foreach ($book->getWorksheetIterator() as $worksheet) {
                    $records = $this->parseFlatRows($worksheet->toArray(null, true, false, false), $year);
                    if ($records) {
                        break;
                    }
                }
            }

            if (!$records) {
                return back()->with('error', 'Tidak ada baris data yang bisa dibaca. Pastikan file punya sheet "MASTER CALIBRATOR" atau tabel dengan header TOOL NAME.');
            }

            DB::transaction(function () use ($records, $data) {
                // import = ganti seluruh data tahun tersebut dengan isi file
                ExternalMasterCalibratorListUp::where('tahun', $data['tahun'])->delete();
                foreach (array_chunk($records, 100) as $chunk) {
                    ExternalMasterCalibratorListUp::insert($chunk);
                }
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Import gagal: ' . $e->getMessage());
        }

        return redirect()->route('external-list-up.master', ['tahun' => $data['tahun']])
            ->with('success', 'Import berhasil: ' . count($records) . ' baris.');
    }

    public function destroy(ExternalMasterCalibratorListUp $item)
    {
        $item->delete();

        return back()->with('success', 'Data dihapus.');
    }

    public function export(Request $request)
    {
        $year = (int) ($request->validate(['tahun' => 'nullable|integer|between:2000,2100'])['tahun'] ?? date('Y'));
        $items = ExternalMasterCalibratorListUp::where('tahun', $year)->orderBy('sort_order')->orderBy('id')->get();

        return Excel::download(ExternalListUpSheet::master($year, $items), "list-up-master-kalibrator-{$year}.xlsx");
    }

    /** Cari sheet "MASTER CALIBRATOR" tanpa peduli huruf besar/kecil, spasi, atau ejaan Calibrator/Kalibrator. */
    private function findMasterSheet(Spreadsheet $book): ?Worksheet
    {
        foreach ($book->getWorksheetIterator() as $worksheet) {
            $name = strtoupper(preg_replace('/[^A-Za-z]/', '', $worksheet->getTitle()));
            if (in_array($name, ['MASTERCALIBRATOR', 'MASTERKALIBRATOR'], true)) {
                return $worksheet;
            }
        }

        return null;
    }

    /** Baca tabel biasa dengan satu baris header (format yang sama dengan hasil Export). */
    private function parseFlatRows(array $rows, int $year): array
    {
        $text = fn ($v) => in_array($t = trim((string) ($v ?? '')), ['', '-'], true) ? null : $t;
        $aliases = [
            'tool_name' => ['TOOL NAME'],
            'specification' => ['SPECIFICATION', 'SPESIFIKASI'],
            'serial_number' => ['NUMBER SERI', 'SERIAL NUMBER', 'NOMOR SERI'],
            'registration_number' => ['NUMBER REGISTRATION', 'REGISTRATION NUMBER', 'NUMBER REG'],
            'shop' => ['SHOP'],
            'calibration_date' => ['CALIBRATION DATE', 'TANGGAL KALIBRASI'],
            'next_calibration_date' => ['NEXT CALIBRATION DATE'],
            'jgm' => ['JGM'],
            'calibration_number' => ['NUMBER KALIBRASI', 'NUMBER SERTIFIKAT'],
            'note' => ['NOTE', 'CATATAN'],
        ];

        $map = [];
        $headerFound = false;
        $subHeaderChecked = false;
        $records = [];
        $order = 0;
        $now = now();

        // petakan label pada satu baris ke kolom; hanya mengisi field yang belum terpetakan
        $mapLabels = function (array $row) use (&$map, $aliases): int {
            $cells = array_map(fn ($v) => strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($v ?? '')))), $row);
            $added = 0;
            foreach ($aliases as $field => $names) {
                if (isset($map[$field])) {
                    continue;
                }
                foreach ($cells as $i => $label) {
                    if (in_array($label, $names, true)) {
                        $map[$field] = $i;
                        $added++;
                        break;
                    }
                }
            }

            return $added;
        };

        foreach ($rows as $row) {
            // 1) cari baris header (yang berisi "TOOL NAME")
            if (!$headerFound) {
                $cells = array_map(fn ($v) => strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($v ?? '')))), $row);
                if (in_array('TOOL NAME', $cells, true)) {
                    $mapLabels($row);
                    $headerFound = true;
                }
                continue;
            }

            // 2) header dua baris: baris berikutnya (CALIBRATION DATE, JGM, dst.) ikut dipetakan
            if (!$subHeaderChecked) {
                $subHeaderChecked = true;
                if ($mapLabels($row) > 0) {
                    continue;
                }
            }

            $get = fn (string $field) => isset($map[$field]) ? ($row[$map[$field]] ?? null) : null;
            $toolName = $text($get('tool_name'));
            if (!$toolName) {
                continue;
            }

            [$cal] = $this->dateOrText($get('calibration_date'));
            [$next] = $this->dateOrText($get('next_calibration_date'));

            $records[] = [
                'tahun' => $year,
                'sort_order' => ++$order,
                'tool_name' => $toolName,
                'specification' => $text($get('specification')),
                'serial_number' => $text($get('serial_number')),
                'registration_number' => $text($get('registration_number')),
                'shop' => $text($get('shop')),
                'calibration_date' => $cal,
                'next_calibration_date' => $next,
                'jgm' => $text($get('jgm')),
                'calibration_count' => null,
                'scan_path' => null,
                'calibration_number' => $text($get('calibration_number')),
                'note' => $text($get('note')),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $records;
    }

    private function parseRows(array $rows, int $year): array
    {
        $text = fn ($v) => in_array($t = trim((string) ($v ?? '')), ['', '-'], true) ? null : $t;
        $ctx = ['retention' => null, 'grade' => null];
        $records = [];
        $order = 0;
        $now = now();

        foreach ($rows as $row) {
            $first = strtoupper(trim((string) ($row[0] ?? '')));

            if (str_starts_with($first, 'LIST UP SCHEDULE')) {
                $ctx = ['retention' => null, 'grade' => null];
                continue;
            }
            // "IN RETENTION : EVERY 5 YEAR" (+ "GRADE : 0" di kolom D)
            if (preg_match('/EVERY\s+(\d+)\s+YEAR/', $first, $m)) {
                $ctx['retention'] = (int) $m[1];
                $ctx['grade'] = preg_match('/GRADE\s*:\s*(.+)/i', (string) ($row[3] ?? ''), $g) ? trim($g[1]) : null;
                continue;
            }
            if ($first === 'NO' || !is_numeric($first) || !$text($row[1] ?? null)) {
                continue;
            }

            $toolName = $text($row[1]) . ($ctx['grade'] !== null ? ' (GRADE ' . $ctx['grade'] . ')' : '');

            // ambil periode TERBARU yang punya tanggal kalibrasi (4 periode, tiap periode 4 kolom mulai kolom F)
            $base = 5;
            $cal = null;
            for ($p = 4; $p >= 1; $p--) {
                $b = 5 + ($p - 1) * 4;
                [$date] = $this->dateOrText($row[$b] ?? null);
                if ($date) {
                    $base = $b;
                    $cal = $date;
                    break;
                }
            }

            [$next] = $this->dateOrText($row[$base + 1] ?? null);
            if ($cal && !$next && $ctx['retention']) {
                // sama dengan rumus Excel: EDATE(tanggal, 12 x retensi) - 1 hari
                $next = Carbon::parse($cal)->addMonthsNoOverflow(12 * $ctx['retention'])->subDay()->toDateString();
            }

            $records[] = [
                'tahun' => $year,
                'sort_order' => ++$order,
                'tool_name' => $toolName,
                'specification' => $text($row[2] ?? null),
                'serial_number' => $text($row[3] ?? null),
                'registration_number' => $text($row[4] ?? null),
                'shop' => null,
                'calibration_date' => $cal,
                'next_calibration_date' => $next,
                'jgm' => $text($row[$base + 3] ?? null),
                'calibration_count' => null,
                'scan_path' => null,
                'calibration_number' => $text($row[$base + 2] ?? null),
                'note' => $text($row[21] ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $records;
    }

    /** @return array{0: ?string, 1: ?string} [tanggal Y-m-d, teks jika sel bukan tanggal] */
    private function dateOrText(mixed $value): array
    {
        $v = is_string($value) ? trim($value) : $value;
        if ($v === null || $v === '' || $v === '-') {
            return [null, null];
        }

        try {
            return [SpreadsheetInput::date($v, 'tanggal'), null];
        } catch (\Throwable) {
            return [null, (string) $v];
        }
    }
}
