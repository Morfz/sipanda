<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Cache;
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
        Gate::define('manage-employees', fn (User $user) => $user->hasAnyRole(\App\Enums\UserRole::adminRoles()));
        Gate::define('manage-phones', fn (User $user) => $user->hasAnyRole(\App\Enums\UserRole::adminRoles()));
        Gate::define('perform-scan', fn (User $user) => $user->hasAnyRole(['admin_spion', 'petugas_p2u']));
        Gate::define('validate-daily', fn (User $user) => $user->hasAnyRole(['admin_spion', 'validator']));
        Gate::define('view-logs', fn (User $user) => $user->hasAnyRole(['admin_spion', 'validator', 'petugas_p2u']));
        Gate::define('view-reports', fn (User $user) => $user->hasAnyRole(['admin_spion', 'validator']));
        Gate::define('manage-system', fn (User $user) => $user->hasAnyRole(\App\Enums\UserRole::adminRoles()));
        Gate::define('manage-system-settings', fn (User $user) => $user->hasAnyRole(\App\Enums\UserRole::adminRoles()));
        Gate::define('view-audit-log', fn (User $user) => $user->hasAnyRole(\App\Enums\UserRole::adminRoles()));
        Gate::define('manage-users', fn (User $user) => $user->hasAnyRole(\App\Enums\UserRole::adminRoles()));
        Gate::define('handle-anomaly', fn (User $user) => (bool) ($user->is_active && $user->hasAnyRole(['admin_spion', 'validator'])));
        Gate::define('reopen-anomaly', fn (User $user) => (bool) ($user->is_active && $user->hasAnyRole(['admin_spion', 'validator'])));

        try {
            $tz = Cache::remember('sipanda.app_timezone', 300, function () {
                if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                    return \App\Models\Setting::get('app_timezone', config('app.timezone', 'Asia/Makassar'));
                }

                return config('app.timezone', 'Asia/Makassar');
            });
            if ($tz) {
                config(['app.timezone' => $tz]);
                date_default_timezone_set($tz);
            }
        } catch (\Throwable $e) {
            // Abaikan bila database belum siap
        }
    }
}
