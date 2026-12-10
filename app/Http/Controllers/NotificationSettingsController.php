<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;

class NotificationSettingsController extends Controller
{
    use LogsActivity;

    public function notifikasi()
    {
        $pengaturan = [
            'warning_days_cepat'   => Setting::get('warning_days_cepat', 7),
            'warning_days_standar' => Setting::get('warning_days_standar', 30),
            'notif_dashboard'      => Setting::get('notif_dashboard', 1),
            'notif_header'         => Setting::get('notif_header', 1),
        ];

        $tahunIni = (int) date('Y');
        $periodeWarna = [];
        foreach ([$tahunIni, $tahunIni + 1] as $th) {
            foreach ([1, 2] as $sem) {
                $periodeWarna[] = [
                    'kunci' => "{$th}_{$sem}",
                    'label' => ($sem === 1 ? 'Jan – Jun ' : 'Jul – Des ') . $th,
                    'warna' => Setting::warnaPeriode($th, $sem),
                ];
            }
        }

        return view('settings.notifications', compact('pengaturan', 'periodeWarna'));
    }

    public function updateNotification(Request $request)
    {
        $request->validate([
            'warning_days_cepat'   => 'required|integer|min:1|max:365',
            'warning_days_standar' => 'required|integer|min:1|max:365',
            'notif_dashboard'      => 'nullable|in:1',
            'notif_header'         => 'nullable|in:1',
            'warna'                => 'required|array',
            'warna.*'              => ['regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $dataLama = [
            'warning_days_cepat'   => Setting::get('warning_days_cepat'),
            'warning_days_standar' => Setting::get('warning_days_standar'),
            'notif_dashboard'      => Setting::get('notif_dashboard'),
            'notif_header'         => Setting::get('notif_header'),
        ];

        // Validasi: warning standar harus > warning cepat
        if ($request->warning_days_standar <= $request->warning_days_cepat) {
            return back()->with('error', 'Warning standar harus lebih besar dari warning cepat!');
        }

        // Update
        Setting::set('warning_days_cepat', $request->warning_days_cepat);
        Setting::set('warning_days_standar', $request->warning_days_standar);
        Setting::set('notif_dashboard', $request->has('notif_dashboard') ? '1' : '0');
        Setting::set('notif_header', $request->has('notif_header') ? '1' : '0');

        foreach ($request->input('warna', []) as $kunci => $hex) {
            if (preg_match('/^\d{4}_[12]$/', (string) $kunci)) {
                Setting::set('warna_verif_' . $kunci, strtoupper($hex));
            }
        }

        $dataBaru = [
            'warning_days_cepat'   => $request->warning_days_cepat,
            'warning_days_standar' => $request->warning_days_standar,
            'notif_dashboard'      => $request->has('notif_dashboard') ? '1' : '0',
            'notif_header'         => $request->has('notif_header') ? '1' : '0',
        ];

        // Log
        $this->logActivity(
            'UPDATE',
            'pengaturan',
            null,
            'Update Setting Notification - Cepat: ' . $request->warning_days_cepat . ' hari, Standar: ' . $request->warning_days_standar . ' hari',
            $dataLama,
            $dataBaru
        );

        return back()->with('success', 'Setting notifikasi berhasil diperbarui!');
    }
}