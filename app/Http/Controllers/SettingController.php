<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Setting;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class SettingController extends Controller
{
    use LogsActivity;

    public function index()
    {
        $user = Auth::user();
        $configuredEmails = trim((string) Setting::get('reminder_emails', ''));
        $recipientEmails = $configuredEmails !== ''
            ? collect(preg_split('/[\\s,;]+/', $configuredEmails, -1, PREG_SPLIT_NO_EMPTY))->unique()->values()
            : collect([$user->email]);
        $notificationSummary = [
            'recipients' => $recipientEmails,
            'warning_fast' => (int) Setting::get('warning_days_cepat', 7),
            'warning_standard' => (int) Setting::get('warning_days_standar', 30),
            'dashboard' => (bool) Setting::get('notif_dashboard', 1),
            'header' => (bool) Setting::get('notif_header', 1),
            'uses_admin_default' => $configuredEmails === '',
        ];

        return view('settings.index', compact('user', 'notificationSummary'));
    }

    public function createUser()
    {
        return view('settings.create');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['role'] = 'admin';

        $user = User::create($data);
        $verificationSent = $this->sendVerificationLink($user);

        // ===== LOG ACTIVITY =====
        // Jangan log password!
        $dataLog = $user->toArray();
        unset($dataLog['password']);

        $this->logCreate(
            'user',
            $user->id,
            'Tambah User: ' . $user->name . ' (' . $user->email . ') - Role: ' . strtoupper($user->role),
            $dataLog
        );

        $response = redirect()->route('settings.index')->with('success', 'User berhasil ditambahkan!');
        return $verificationSent ? $response : $response->with('warning', 'Akun dibuat, tetapi email verifikasi gagal dikirim. Periksa pengaturan SMTP.');
    }

    public function editUser(User $user)
    {
        return view('settings.edit', compact('user'));
    }

    public function updateUser(Request $request, User $user)
    {
        // Simpan data lama SEBELUM update
        $dataLama = $user->toArray();
        unset($dataLama['password']); // Jangan log password

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $emailBerubah = $user->email !== $data['email'];

        if ($request->filled('password')) {
            $request->validate(['password' => 'string|min:6']);
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        if ($emailBerubah) {
            $user->email_verified_at = null;
            $user->save();
            $verificationSent = $this->sendVerificationLink($user);
        } else {
            $verificationSent = true;
        }

        // ===== LOG ACTIVITY =====
        $dataBaru = $user->fresh()->toArray();
        unset($dataBaru['password']);

        $this->logUpdate(
            'user',
            $user->id,
            'Edit User: ' . $user->name . ' (' . $user->email . ')',
            $dataLama,
            $dataBaru
        );

        $response = redirect()->route('settings.index')->with('success', 'User berhasil diperbarui!');
        return $verificationSent ? $response : $response->with('warning', 'Email berubah, tetapi tautan verifikasi gagal dikirim. Periksa pengaturan SMTP.');
    }

    public function destroyUser(User $user)
    {
        $currentUser = Auth::user();

        if ($currentUser && $currentUser->id === $user->id) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri!');
        }

        // Simpan data SEBELUM hapus
        $dataLama = $user->toArray();
        unset($dataLama['password']);

        $userId = $user->id;
        $keterangan = 'Hapus User: ' . $user->name . ' (' . $user->email . ')';

        $user->delete();

        // ===== LOG ACTIVITY =====
        $this->logDelete('user', $userId, $keterangan, $dataLama);

        return redirect()->route('settings.index')->with('success', 'User berhasil dihapus!');
    }

    public function sendVerification(User $user)
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('success', 'Email akun ini sudah terverifikasi.');
        }

        if (! $this->sendVerificationLink($user)) {
            return back()->with('error', 'Email verifikasi gagal dikirim. Periksa pengaturan SMTP aplikasi.');
        }

        return back()->with('success', 'Link verifikasi dikirim ke ' . $user->email . '.');
    }

    public function sendPasswordReset(User $user)
    {
        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'Email reset password gagal dikirim. Periksa pengaturan SMTP aplikasi.');
        }

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', 'Link reset password dikirim ke ' . $user->email . '.')
            : back()->with('error', 'Link reset password tidak dapat dikirim. Periksa konfigurasi email aplikasi.');
    }

    private function sendVerificationLink(User $user): bool
    {
        try {
            $user->sendEmailVerificationNotification();
            return true;
        } catch (\Throwable $exception) {
            report($exception);
            return false;
        }
    }
}
