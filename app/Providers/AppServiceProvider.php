<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan layanan aplikasi SIPANDA.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap layanan aplikasi SIPANDA.
     * Menegakkan mode SQLite WAL, sinkronisasi normal, dan busy timeout 60 detik (D-014).
     */
    public function boot(): void
    {
        if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || request()->isSecure()) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Gate::policy(User::class, UserPolicy::class);

        // Sumber Kebenaran Otorisasi Tunggal (T-01): Gates untuk Middleware Rute & Aksi Livewire
        Gate::define('manage-employees', fn (User $user) => $user->hasAnyRole(['super_admin', 'admin_spion']));
        Gate::define('manage-phones', fn (User $user) => $user->hasAnyRole(['super_admin', 'admin_spion']));
        Gate::define('perform-scan', fn (User $user) => $user->hasAnyRole(['super_admin', 'admin_spion', 'petugas_p2u']));
        Gate::define('validate-daily', fn (User $user) => $user->hasAnyRole(['super_admin', 'validator']));
        Gate::define('view-logs', fn (User $user) => $user->hasAnyRole(['super_admin', 'admin_spion', 'validator', 'pimpinan', 'petugas_p2u']));
        Gate::define('view-reports', fn (User $user) => $user->hasAnyRole(['super_admin', 'admin_spion', 'validator', 'pimpinan']));
        Gate::define('manage-system', fn (User $user) => $user->hasAnyRole(['super_admin', 'admin_spion']));
        Gate::define('manage-system-settings', fn (User $user) => $user->hasRole('super_admin'));
        Gate::define('view-audit-log', fn (User $user) => $user->hasRole('super_admin'));
        Gate::define('trigger-backup', fn (User $user) => $user->hasRole('super_admin'));
        Gate::define('manage-users', fn (User $user) => $user->hasAnyRole(['super_admin', 'admin_spion']));
        Gate::define('handle-anomaly', fn (User $user) => (bool) ($user->is_active && $user->hasAnyRole(['super_admin', 'admin_spion', 'validator'])));
        Gate::define('reopen-anomaly', fn (User $user) => (bool) ($user->is_active && $user->hasAnyRole(['super_admin', 'validator'])));

        if (config('database.default') === 'sqlite') {
            try {
                DB::statement('PRAGMA journal_mode = WAL;');
                DB::statement('PRAGMA synchronous = NORMAL;');
                DB::statement('PRAGMA busy_timeout = 60000;');
            } catch (\Throwable $e) {
                // Abaikan bila koneksi belum siap (misal saat inisialisasi awal)
            }
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $tz = \App\Models\Setting::get('app_timezone', config('app.timezone', 'Asia/Makassar'));
                if ($tz) {
                    config(['app.timezone' => $tz]);
                    date_default_timezone_set($tz);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan bila database belum siap
        }
    }
}
