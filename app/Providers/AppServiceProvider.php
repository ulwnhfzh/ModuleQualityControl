<?php

namespace App\Providers;

use App\Models\ExternalMachine;
use App\Models\Setting;
use App\Services\ScheduleExpiryNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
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