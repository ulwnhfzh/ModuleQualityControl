<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardService $dashboard)
    {
        $filters = $request->validate(['tahun' => 'nullable|integer|between:2000,2100', 'bulan' => 'nullable|integer|between:1,12']);
        $tahun = (int) ($filters['tahun'] ?? date('Y'));
        $bulan = isset($filters['bulan']) ? (int) $filters['bulan'] : null;
        $isAdmin = Auth::check() && Auth::user()->role === 'admin';

        $data = $dashboard->build($tahun, $bulan);
        $data['aktivitas'] = $isAdmin ? $dashboard->aktivitas() : [];

        return view('dashboard.summary', array_merge($data, [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'isAdmin' => $isAdmin,
            'defaultPareto' => 'belum_selesai',
        ]));
    }
}
