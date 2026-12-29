<?php

namespace App\Providers;

use App\Models\ExternalMachine;
use App\Models\Setting;
use App\Services\ScheduleExpiryNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Avoid PhpSpreadsheet's loose comparison treating numeric zero as null.
        config(['excel.exports.strict_null_comparison' => true]);

        // Optional mail transport settings are managed from the admin settings page.
        try {
            $mailSettings = Setting::query()->whereIn('key', [
                'mail_mailer', 'mail_host', 'mail_port', 'mail_scheme', 'mail_username',
                'mail_password', 'mail_from_address', 'mail_from_name',
            ])->pluck('value', 'key');

            if (in_array($mailSettings->get('mail_mailer'), ['log', 'smtp'], true)) {
                config(['mail.default' => $mailSettings->get('mail_mailer')]);
            }

            if ($mailSettings->get('mail_mailer') === 'smtp') {
                $password = (string) $mailSettings->get('mail_password', config('mail.mailers.smtp.password', ''));
                if (str_starts_with($password, 'enc:')) {
                    $password = Crypt::decryptString(substr($password, 4));
                }

                config([
                    'mail.mailers.smtp.transport' => 'smtp',
                    'mail.mailers.smtp.scheme' => $mailSettings->get('mail_scheme') === 'none' ? null : $mailSettings->get('mail_scheme'),
                    'mail.mailers.smtp.host' => $mailSettings->get('mail_host'),
                    'mail.mailers.smtp.port' => (int) $mailSettings->get('mail_port', 587),
                    'mail.mailers.smtp.username' => $mailSettings->get('mail_username') ?: null,
                    'mail.mailers.smtp.password' => $password !== '' ? $password : null,
                    'mail.from.address' => $mailSettings->get('mail_from_address'),
                    'mail.from.name' => $mailSettings->get('mail_from_name') ?: config('app.name'),
                ]);
            }
        } catch (\Throwable) {
            // Keep the environment mail configuration available during first install/migrations.
        }

        View::composer('layout.app', function ($view) {
            if (!Auth::check()) {
                $view->with('globalNotification', 0);
                return;
            }

            $hariIni = Carbon::today()->startOfDay();
            $batasCepat = $hariIni->copy()
                ->addDays(Setting::warningCepat())
                ->startOfDay();

            $alatPerluTindakLanjut = ExternalMachine::query()
                ->whereNotNull('next_date')
                ->where('next_date', '<=', $batasCepat)
                ->count();

            $jadwalExpiredH5 = \Illuminate\Support\Facades\Cache::remember(
                   'global_notif_jadwal_due_' . $hariIni->toDateString(),
                   60,
                   fn () => app(ScheduleExpiryNotifier::class)->dueItems($hariIni)->count()
            );
            $total = $alatPerluTindakLanjut + $jadwalExpiredH5;

            $view->with('globalNotification', $total);
        });
    }
}
