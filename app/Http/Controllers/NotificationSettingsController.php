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
            'reminder_emails'      => Setting::get('reminder_emails', ''),
        ];

        return view('settings.notifications', compact('pengaturan'));
    }

    public function updateNotification(Request $request)
    {
        $request->validate([
            'warning_days_cepat'   => 'required|integer|min:1|max:365',
            'warning_days_standar' => 'required|integer|min:1|max:365',
            'notif_dashboard'      => 'nullable|in:1',
            'notif_header'         => 'nullable|in:1',
            'reminder_emails'      => ['nullable', 'string', 'max:2000', function ($attribute, $value, $fail) {
                $emails = preg_split('/[\\s,;]+/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
                foreach ($emails as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail('Setiap alamat email harus valid. Pisahkan beberapa email dengan koma.');
                        return;
                    }
                }
            }],
        ]);

        $dataLama = [
            'warning_days_cepat'   => Setting::get('warning_days_cepat'),
            'warning_days_standar' => Setting::get('warning_days_standar'),
            'notif_dashboard'      => Setting::get('notif_dashboard'),
            'notif_header'         => Setting::get('notif_header'),
            'reminder_emails'      => Setting::get('reminder_emails', ''),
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
        $reminderEmails = collect(preg_split('/[\\s,;]+/', trim((string) $request->input('reminder_emails', '')), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($email) => mb_strtolower($email))->unique()->implode(',');
        Setting::set('reminder_emails', $reminderEmails);

        $dataBaru = [
            'warning_days_cepat'   => $request->warning_days_cepat,
            'warning_days_standar' => $request->warning_days_standar,
            'notif_dashboard'      => $request->has('notif_dashboard') ? '1' : '0',
            'notif_header'         => $request->has('notif_header') ? '1' : '0',
            'reminder_emails'      => $reminderEmails,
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
