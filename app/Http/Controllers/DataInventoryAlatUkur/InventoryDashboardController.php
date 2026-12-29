<?php

namespace App\Http\Controllers\DataInventoryAlatUkur;

use App\Http\Controllers\Controller;
use App\Models\DataInventoryAlatUkur\Kedatangan;
use App\Models\DataInventoryAlatUkur\RekapAlatUkur;
use App\Models\DataInventoryAlatUkur\Spp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class InventoryDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('tahun') ?: (int) now()->year;
        if (!Schema::hasTable('spp') || !Schema::hasTable('kedatangan') || !Schema::hasTable('rekap_alat_ukur')) {
            return view('DataInventoryAlatUkur.Dashboard', [
                'year' => $year,
                'years' => collect([$year]),
                'spp' => collect(),
                'arrivals' => collect(range(1, 12))->map(fn (int $month) => [
                    'month' => $month,
                    'label' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][$month - 1],
                    'total' => 0,
                ]),
                'totalCount' => 0,
                'toolCount' => 0,
                'sppCount' => 0,
                'arrivalCount' => 0,
                'requiresMigration' => true,
            ]);
        }

        $years = collect(Spp::query()->select('year')->distinct()->pluck('year'))
            ->merge(Kedatangan::query()->selectRaw('YEAR(received_date) as year')->distinct()->pluck('year'))
            ->push($year)
            ->unique()->sortDesc()->values();

        $spp = Spp::query()->where('year', $year)
            ->select('status_spp', DB::raw('COUNT(*) as total'))
            ->groupBy('status_spp')->orderBy('status_spp')->get();

        $arrivals = Kedatangan::query()->whereYear('received_date', $year)
            ->selectRaw("MONTH(received_date) as month, COUNT(DISTINCT NULLIF(TRIM(number_reg), '')) as total")
            ->groupByRaw('MONTH(received_date)')->pluck('total', 'month');

        return view('DataInventoryAlatUkur.Dashboard', [
            'year' => $year,
            'years' => $years,
            'spp' => $spp,
            'arrivals' => collect(range(1, 12))->map(fn (int $month) => [
                'month' => $month,
                'label' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][$month - 1],
                'total' => (int) ($arrivals[$month] ?? 0),
            ]),
            'totalCount' => Spp::count(),
            'toolCount' => RekapAlatUkur::count(),
            'sppCount' => Spp::where('year', $year)->count(),
            'arrivalCount' => Kedatangan::whereYear('received_date', $year)->count(),
            'requiresMigration' => false,
        ]);
    }
}
