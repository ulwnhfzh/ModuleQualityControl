<?php

namespace App\Http\Controllers;

use App\Models\ExternalMachine;
use App\Models\NotificationStatus;
use App\Models\Setting;
use App\Services\ScheduleExpiryNotifier;
use App\Services\ReminderService;
use App\Traits\LogsActivity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    use LogsActivity;

    public function index()
    {
        $warningCepat = Setting::warningCepat();
        $warningStandar = Setting::warningStandar();

        $hariIni = Carbon::today()->startOfDay();
        $batasCepat = $hariIni->copy()->addDays($warningCepat)->startOfDay();
        $batasStandar = $hariIni->copy()->addDays($warningStandar)->startOfDay();

        $tahunIni = Carbon::now()->year;

        // Ambil semua alat yang butuh perhatian. Mesin yang sudah diverifikasi
        // untuk periodenya dikeluarkan, sama seperti di email
        $mesinSelesai = app(ReminderService::class)->doneMachineIds($hariIni);
        $semuaAlat = ExternalMachine::whereNotNull('next_date')
            ->where('next_date', '<=', $batasStandar)
            ->get()
            ->filter(fn ($item) => ! $mesinSelesai->contains($item->id));

        // Status notifikasi
        $statusMap = NotificationStatus::whereIn('alat_id', $semuaAlat->pluck('id'))
            ->orderBy('updated_at', 'desc')
            ->get()
            ->groupBy('alat_id')
            ->map(function ($items) {
                return $items->first();
            });

        // Alat TERLAMBAT
        $alatTerlambat = $semuaAlat->filter(function ($item) use ($hariIni) {
            return Carbon::parse($item->next_date)->startOfDay() < $hariIni;
        })->map(function ($item) use ($hariIni, $statusMap) {
            $item->sisa_hari = (int) $hariIni->diffInDays(Carbon::parse($item->next_date)->startOfDay(), false);
            $item->status_notifikasi = $statusMap->get($item->id);
            return $item;
        })->values();

        // Alat jatuh tempo ≤ warningCepat
        $alatJatuhTempo7 = $semuaAlat->filter(function ($item) use ($hariIni, $batasCepat) {
            $nextDate = Carbon::parse($item->next_date)->startOfDay();
            return $nextDate >= $hariIni && $nextDate <= $batasCepat;
        })->map(function ($item) use ($hariIni, $statusMap) {
            $item->sisa_hari = (int) $hariIni->diffInDays(Carbon::parse($item->next_date)->startOfDay(), false);
            $item->status_notifikasi = $statusMap->get($item->id);
            return $item;
        })->values();

        // Alat jatuh tempo antara warningCepat & warningStandar
        $alatJatuhTempo30 = $semuaAlat->filter(function ($item) use ($batasCepat, $batasStandar) {
            $nextDate = Carbon::parse($item->next_date)->startOfDay();
            return $nextDate > $batasCepat && $nextDate <= $batasStandar;
        })->map(function ($item) use ($hariIni, $statusMap) {
            $item->sisa_hari = (int) $hariIni->diffInDays(Carbon::parse($item->next_date)->startOfDay(), false);
            $item->status_notifikasi = $statusMap->get($item->id);
            return $item;
        })->values();

        // jadwal yang belum diisi, sama seperti di email
        $jadwalExpiredH5 = app(ReminderService::class)->activeScheduleItems($hariIni);

        $filterKategori = (string) request()->query('kategori', 'semua');
        $filterStatus = (string) request()->query('status', 'semua');
        $kategoriValid = ['semua', 'kalibrasi-eksternal', 'verifikasi-internal', 'kalibrasi-internal', 'qc2'];
        $statusValid = ['semua', 'terlambat', 'jatuh-tempo', 'masih-lama'];
        if (!in_array($filterKategori, $kategoriValid, true)) $filterKategori = 'semua';
        if (!in_array($filterStatus, $statusValid, true)) $filterStatus = 'semua';

        // Dropdown kategori mengikuti semua data aktif, tidak terpengaruh pilihan filter.
        // Kategori hilang otomatis saat semua jadwal di dalamnya sudah ditindaklanjuti.
        $kategoriNotifikasi = $jadwalExpiredH5->map(function ($item) {
            return str_starts_with($item->unique_key, 'kal_eks:') ? 'kalibrasi-eksternal'
                : (str_starts_with($item->unique_key, 'kal_int:') ? 'kalibrasi-internal'
                : (str_starts_with($item->unique_key, 'verif_qc2:') ? 'qc2' : 'verifikasi-internal'));
        })->unique()->values();

        $jadwalExpiredH5 = $jadwalExpiredH5->filter(function ($item) use ($filterKategori, $filterStatus) {
            $kategori = str_starts_with($item->unique_key, 'kal_eks:') ? 'kalibrasi-eksternal'
                : (str_starts_with($item->unique_key, 'kal_int:') ? 'kalibrasi-internal'
                : (str_starts_with($item->unique_key, 'verif_qc2:') ? 'qc2' : 'verifikasi-internal'));
            $status = $item->sisa_hari < 0 ? 'terlambat' : ($item->sisa_hari <= 5 ? 'jatuh-tempo' : 'masih-lama');
            return ($filterKategori === 'semua' || $kategori === $filterKategori)
                && ($filterStatus === 'semua' || $status === $filterStatus);
        })->values();

        return view('notifications.index', compact(
            'alatTerlambat',
            'alatJatuhTempo7',
            'alatJatuhTempo30',
            'jadwalExpiredH5',
            'hariIni',
            'warningCepat',
            'warningStandar'
        ) + ['filterKategori' => $filterKategori, 'filterStatus' => $filterStatus, 'kategoriNotifikasi' => $kategoriNotifikasi]);
    }

    public function tandaiDiproses(Request $request, $alatId)
    {
        $request->validate([
            'catatan' => 'nullable|string|max:255',
        ]);

        $alat = ExternalMachine::findOrFail($alatId);

        $existing = NotificationStatus::where('alat_id', $alatId)
            ->where('status', 'diproses')
            ->first();

        if ($existing) {
            return back()->with('error', 'Alat ini sudah ditandai sedang disiapkan.');
        }

        $status = NotificationStatus::create([
            'alat_id' => $alat->id,
            'alat_nama' => $alat->tool_name,
            'next_date' => $alat->next_date,
            'status' => 'diproses',
            'catatan' => $request->catatan,
            'user_id' => Auth::id(),
            'user_name' => Auth::user()->name ?? 'Guest',
            'diproses_at' => now(),
        ]);

        $this->logActivity(
            'UPDATE',
            'notifikasi',
            $status->id,
            'Tandai diproses: ' . $alat->tool_name . ' - Catatan: ' . ($request->catatan ?? '-'),
            null,
            $status->toArray()
        );

        return back()->with('success', 'Alat berhasil ditandai sedang disiapkan.');
    }

    public function tandaiSelesai(Request $request, $alatId)
    {
        $request->validate([
            'catatan' => 'nullable|string|max:255',
        ]);

        $alat = ExternalMachine::findOrFail($alatId);

        $status = NotificationStatus::where('alat_id', $alatId)
            ->where('status', 'diproses')
            ->first();

        if (!$status) {
            return back()->with('error', 'Alat ini belum ditandai diproses.');
        }

        $status->update([
            'status' => 'selesai',
            'catatan' => $request->catatan ?? $status->catatan,
            'selesai_at' => now(),
        ]);

        $this->logActivity(
            'UPDATE',
            'notifikasi',
            $status->id,
            'Selesai: ' . $alat->tool_name . ' - Catatan: ' . ($request->catatan ?? '-'),
            null,
            $status->fresh()->toArray()
        );

        return back()->with('success', 'Alat berhasil ditandai selesai.');
    }

    public function batal(Request $request, $alatId)
    {
        $request->validate([
            'catatan' => 'required|string|max:255',
        ]);

        $alat = ExternalMachine::findOrFail($alatId);

        $status = NotificationStatus::where('alat_id', $alatId)
            ->where('status', 'diproses')
            ->first();

        if (!$status) {
            return back()->with('error', 'Alat ini belum ditandai diproses.');
        }

        $status->update([
            'status' => 'dibatalkan',
            'catatan' => $request->catatan,
        ]);

        $this->logActivity(
            'UPDATE',
            'notifikasi',
            $status->id,
            'Dibatalkan: ' . $alat->tool_name . ' - Alasan: ' . $request->catatan,
            null,
            $status->fresh()->toArray()
        );

        return back()->with('success', 'Status notifikasi berhasil dibatalkan.');
    }
}
