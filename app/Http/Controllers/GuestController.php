<?php

namespace App\Http\Controllers;

use App\Models\Tool;
use App\Models\Verification;
use App\Models\Internal;
use App\Models\External;
use App\Models\ExternalMachine;
use App\Models\ProductionData;
use App\Models\ToolDefect;
use App\Models\ChartTitle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GuestController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'tab' => 'nullable|in:semua,induk,verifikasi,internal,eksternal,mesin,produksi,ng',
            'search' => 'nullable|string|max:255',
            'tahun' => 'nullable|integer|between:2000,2100',
        ]);
        $tab = $filters['tab'] ?? 'semua';
        $search = trim($filters['search'] ?? '');
        $tahun = $filters['tahun'] ?? date('Y');

        $data = [];

        // Helper search
        $applySearch = function ($query, $columns) use ($search) {
            if ($search === '') return $query;
            return $query->where(function ($q) use ($search, $columns) {
                foreach ($columns as $col) {
                    $q->orWhere($col, 'LIKE', "%{$search}%");
                }
            });
        };

        // ==== Tab: Induk ====
        if ($tab === 'semua' || $tab === 'induk') {
            $q = Tool::where('tahun', $tahun);
            $q = $applySearch($q, ['tool_name', 'category', 'machine_model', 'maker', 'serial_number']);
            $induk = $q->orderBy('tool_name')->get();

            $data['induk'] = $induk;
            $data['induk_total'] = [
                'qa_1' => $induk->sum('qa_1'),
                'qa_1_2' => $induk->sum('qa_1_2'),
                'qa_2' => $induk->sum('qa_2'),
                'qa_inc' => $induk->sum('qa_inc'),
                'qa_insp' => $induk->sum('qa_insp'),
                'ppic_1' => $induk->sum('ppic_1'),
                'ppic_2' => $induk->sum('ppic_2'),
                'line_scc' => $induk->sum('line_scc'),
                'p1' => $induk->sum('p1'),
                'p2' => $induk->sum('p2'),
                'p3' => $induk->sum('p3'),
                'p5' => $induk->sum('p5'),
                'p6' => $induk->sum('p6'),
                'p7' => $induk->sum('p7'),
                'p8' => $induk->sum('p8'),
                'eng' => $induk->sum('eng'),
                'total' => $induk->sum('total'),
            ];
        }

        // ==== Tab: Verification ====
        if ($tab === 'semua' || $tab === 'verifikasi') {
            $q = Verification::where('tahun', $tahun);
            $q = $applySearch($q, ['tool_name', 'tipe', 'tanggal']);
            $verif = $q->orderBy('tool_name')->get();

            $data['verifikasi'] = $verif;
            $data['verifikasi_total'] = [
                'total' => $verif->sum('total'),
            ];
        }

        // ==== Tab: Internal ====
        if ($tab === 'semua' || $tab === 'internal') {
            $q = Internal::where('tahun', $tahun);
            $q = $applySearch($q, ['tool_name']);
            $internal = $q->orderBy('tool_name')->get();

            $data['internal'] = $internal;
            $data['internal_total'] = [
                'jan' => $internal->sum('jan'),
                'feb' => $internal->sum('feb'),
                'mar' => $internal->sum('mar'),
                'apr' => $internal->sum('apr'),
                'may' => $internal->sum('may'),
                'jun' => $internal->sum('jun'),
                'jul' => $internal->sum('jul'),
                'aug' => $internal->sum('aug'),
                'sep' => $internal->sum('sep'),
                'oct' => $internal->sum('oct'),
                'nov' => $internal->sum('nov'),
                'dec' => $internal->sum('dec'),
                'qty' => $internal->sum('qty'),
            ];
        }

        // ==== Tab: External Small ====
        if ($tab === 'semua' || $tab === 'eksternal') {
            $q = External::where('tahun', $tahun);
            $q = $applySearch($q, ['tool_name']);
            $eksternal = $q->orderBy('tool_name')->get();

            $data['eksternal'] = $eksternal;
            $data['eksternal_total'] = [
                'jan' => $eksternal->sum('jan'),
                'feb' => $eksternal->sum('feb'),
                'mar' => $eksternal->sum('mar'),
                'apr' => $eksternal->sum('apr'),
                'may' => $eksternal->sum('may'),
                'jun' => $eksternal->sum('jun'),
                'jul' => $eksternal->sum('jul'),
                'aug' => $eksternal->sum('aug'),
                'sep' => $eksternal->sum('sep'),
                'oct' => $eksternal->sum('oct'),
                'nov' => $eksternal->sum('nov'),
                'dec' => $eksternal->sum('dec'),
                'qty_set' => $eksternal->sum('qty_set'),
            ];
        }

        // ==== Tab: Machine ====
        if ($tab === 'semua' || $tab === 'mesin') {
            $q = ExternalMachine::where('tahun', $tahun);
            $q = $applySearch($q, ['tool_name', 'machine_model', 'maker', 'serial_number', 'code_number']);
            $mesin = $q->orderBy('tool_name')->get();

            $data['mesin'] = $mesin;
            $data['mesin_total'] = [
                'jan' => $mesin->sum('jan'),
                'feb' => $mesin->sum('feb'),
                'mar' => $mesin->sum('mar'),
                'apr' => $mesin->sum('apr'),
                'may' => $mesin->sum('may'),
                'jun' => $mesin->sum('jun'),
                'jul' => $mesin->sum('jul'),
                'aug' => $mesin->sum('aug'),
                'sep' => $mesin->sum('sep'),
                'oct' => $mesin->sum('oct'),
                'nov' => $mesin->sum('nov'),
                'dec' => $mesin->sum('dec'),
                'qty_set' => $mesin->sum('qty_set'),
            ];
        }

        if ($tab === 'produksi') {
            $productionQuery = ProductionData::query()
                ->where('year', $tahun)
                ->where('is_year_template', false);

            if ($search !== '') {
                $productionQuery->where(function ($query) use ($search): void {
                    foreach (['division', 'category', 'tool_name', 'type', 'size', 'number_seri', 'number_reg', 'part_name', 'part_number', 'adjustment'] as $column) {
                        $query->orWhere($column, 'like', '%' . $search . '%');
                    }
                });
            }

            $data['produksi'] = $productionQuery
                ->orderBy('division')
                ->orderBy('tool_name')
                ->orderBy('id')
                ->paginate(100)
                ->withQueryString();
        }

        if ($tab === 'ng') {
            $months = ToolDefect::MONTHS;
            $monthlyTotals = array_fill_keys($months, 0);
            $defectTotals = array_fill_keys(ToolDefect::COUNT_FIELDS, 0);
            $divisionTotals = [];
            $yearRows = ToolDefect::where('tahun', $tahun)->get();

            foreach ($yearRows as $row) {
                $month = strtoupper((string) $row->bulan);
                foreach (ToolDefect::COUNT_FIELDS as $field) {
                    $count = (int) ($row->{$field} ?? 0);
                    if (isset($monthlyTotals[$month])) {
                        $monthlyTotals[$month] += $count;
                    }
                    $defectTotals[$field] += $count;
                    $divisionTotals[$row->division] = ($divisionTotals[$row->division] ?? 0) + $count;
                }
            }

            arsort($defectTotals);
            arsort($divisionTotals);

            $listUpTools = [];
            if (Schema::hasTable('tool_defect_details')) {
                $listUpTools = DB::table('tool_defect_details')
                    ->where('tahun', $tahun)
                    ->select('tool_name as label', DB::raw('COUNT(*) as total'))
                    ->groupBy('tool_name')->orderByDesc('total')->get()
                    ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->total])->all();
            }

            $data['ng'] = [
                'monthly' => $monthlyTotals,
                'defects' => $defectTotals,
                'divisions' => $divisionTotals,
                'list_up_tools' => $listUpTools,
                'total' => array_sum($monthlyTotals),
                'has_year_data' => $yearRows->isNotEmpty(),
                'chart_titles' => ChartTitle::titles(),
            ];
        }

        return view('guest.index', compact('tab', 'search', 'tahun', 'data'));
    }
}
