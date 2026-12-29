<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Http\Controllers\Controller;
use App\Models\DataInventoryAlatUkur\Kedatangan;
use App\Models\DataInventoryAlatUkur\Spp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryChartController extends Controller
{
    public function show(Request $request, string $jenis): View
    {
        abort_unless(in_array($jenis, ['spp', 'kedatangan'], true), 404);
        $year = $request->integer('tahun') ?: (int) date('Y');
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $sppStatuses = ['OPEN', 'CANCEL', 'CLOSED', 'RE-SPP'];

        if ($jenis === 'spp') {
            $romanMonths = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12];
            $monthly = array_fill_keys(range(1, 12), array_fill_keys($sppStatuses, 0));
            $records = Spp::query()->where('year', $year)->get(['status_spp', 'progress_sign_issued', 'spp_number']);
            $statusTotals = array_fill_keys($sppStatuses, 0);
            foreach ($records as $record) {
                $status = strtoupper(trim((string) $record->status_spp));
                if (isset($statusTotals[$status])) $statusTotals[$status]++;
                if (!in_array($status, $sppStatuses, true)) continue;
                $month = $record->progress_sign_issued?->month;
                if (!$month && preg_match('/^[^\/]+\/[^\/]+\/([IVX]+)\/' . preg_quote((string) $year, '/') . '\//i', (string) $record->spp_number, $match)) $month = $romanMonths[strtoupper($match[1])] ?? null;
                if ($month) $monthly[$month][$status]++;
            }
            $values = collect(range(1, 12))->map(fn ($month) => array_merge(['label' => $months[$month - 1]], $monthly[$month]));
            $yearlyRows = Spp::query()->select('year', 'status_spp', DB::raw('COUNT(*) as total'))->whereBetween('year', [$year - 2, $year])->groupBy('year', 'status_spp')->get();
            $yearly = collect(range($year - 2, $year))->map(function ($yr) use ($yearlyRows, $sppStatuses) {
                $row = ['year' => $yr];
                foreach ($sppStatuses as $status) $row[$status] = (int) $yearlyRows->filter(fn ($r) => (int) $r->year === $yr && strtoupper(trim((string) $r->status_spp)) === $status)->sum('total');
                $row['total'] = array_sum(array_intersect_key($row, array_flip($sppStatuses)));
                return $row;
            });
            $sppSummary = ['total' => $records->count(), 'statuses' => $statusTotals, 'yearly' => $yearly];
            $arrivalStatus = collect();
            $toolCounts = collect();
        } else {
            $counts = Kedatangan::query()->whereYear('received_date', $year)->selectRaw("MONTH(received_date) as month, COUNT(DISTINCT NULLIF(TRIM(number_reg), '')) as total")->groupByRaw('MONTH(received_date)')->pluck('total', 'month');
            $values = collect(range(1, 12))->map(fn ($month) => ['label' => $months[$month - 1], 'total' => (int) ($counts[$month] ?? 0)]);
            $arrivalStatus = Kedatangan::query()->whereYear('received_date', $year)->selectRaw("UPPER(TRIM(COALESCE(status_ng_ok, ''))) as status, COUNT(DISTINCT NULLIF(TRIM(number_reg), '')) as total")->groupBy('status_ng_ok')->get();
            $toolCounts = Kedatangan::query()->whereYear('received_date', $year)->selectRaw("COALESCE(NULLIF(TRIM(tool_name), ''), 'Belum diisi') as label, COUNT(DISTINCT NULLIF(TRIM(number_reg), '')) as total")->groupBy('tool_name')->orderByDesc('total')->limit(20)->get();
            $yearly = Kedatangan::query()->selectRaw('YEAR(received_date) as year, COUNT(DISTINCT NULLIF(TRIM(number_reg), \'\')) as total')->whereYear('received_date', '>=', $year - 3)->whereYear('received_date', '<=', $year)->groupByRaw('YEAR(received_date)')->orderBy('year')->get();
            $sppSummary = ['total' => 0, 'statuses' => [], 'yearly' => collect()];
        }

        return view('DataInventoryAlatUkur.Chart', compact('jenis', 'year', 'values', 'sppSummary', 'arrivalStatus', 'toolCounts', 'yearly'));
    }
}



