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
        $bulanNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $bulanLabel = $bulan === null ? '' : $bulanNames[$bulan];
        $isAdmin = Auth::check() && Auth::user()->role === 'admin';

        $data = $dashboard->build($tahun, $bulan);
        $data['resultCards'] = [
            ['judul' => 'Kalibrasi internal', 'unit' => 'alat', 'filters' => $data['kelompok_pemeriksaan']['kalibrasi_internal_filters']],
            ['judul' => 'Kalibrasi eksternal', 'unit' => 'alat', 'filters' => $data['kelompok_pemeriksaan']['eksternal']['filters']],
            ['judul' => 'Verifikasi reguler', 'unit' => 'jadwal', 'filters' => $data['kelompok_pemeriksaan']['verifikasi_reguler']['filters']],
            ['judul' => 'Verifikasi stock QA', 'unit' => 'jadwal', 'filters' => $data['kelompok_pemeriksaan']['stock_qa']['filters']],
        ];
        $data['aktivitas'] = $isAdmin ? $dashboard->aktivitas() : [];

        return view('dashboard.summary', array_merge($data, [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'bulanLabel' => $bulanLabel,
            'isAdmin' => $isAdmin,
            'defaultPareto' => 'belum_selesai',
        ]));
    }
}
