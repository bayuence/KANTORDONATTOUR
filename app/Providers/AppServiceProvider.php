<?php

namespace App\Providers;

use App\Database\KantorBridgeConnection;
use App\Database\PresensiBridgeConnection;
use App\Models\Admin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        DB::extend('presensi_bridge', function (array $config, string $name) {
            return new PresensiBridgeConnection(
                fn () => null,
                $config['database'] ?? 'donattou_hadir',
                $config['prefix'] ?? '',
                $config
            );
        });

        DB::extend('kantor_bridge', function (array $config, string $name) {
            return new KantorBridgeConnection(
                fn () => null,
                $config['database'] ?? 'donattou_kantor',
                $config['prefix'] ?? '',
                $config
            );
        });
    }

    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone', 'Asia/Jakarta'));
        \Carbon\Carbon::setLocale('id');
        setlocale(LC_TIME, 'id_ID.UTF-8', 'id_ID', 'id');
        View::composer('layouts.app', function ($view) {
            $activeAdmins = collect();

            try {
                if (config('session.driver') === 'database') {
                    $cutoff = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
                    $activeUserIds = DB::table(config('session.table', 'sessions'))
                        ->whereNotNull('user_id')
                        ->where('last_activity', '>=', $cutoff)
                        ->pluck('user_id')
                        ->unique()
                        ->values();

                    if ($activeUserIds->isNotEmpty()) {
                        $activeAdmins = Admin::whereIn('id', $activeUserIds)
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->get(['id', 'name', 'division_name', 'photo_url', 'last_login_at']);
                    }
                }
            } catch (\Throwable) {
                // Fallback to current authenticated user below
            }

            if (Auth::check() && !$activeAdmins->contains('id', Auth::id())) {
                $activeAdmins->prepend(Auth::user());
            }

            $view->with('activeAdmins', $activeAdmins->values());
        });
    }
}
