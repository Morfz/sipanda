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
     * Daftarkan layanan aplikasi SPION.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap layanan aplikasi SPION.
     * Menegakkan mode SQLite WAL, sinkronisasi normal, dan busy timeout 60 detik (D-014).
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        if (config('database.default') === 'sqlite') {
            try {
                DB::statement('PRAGMA journal_mode = WAL;');
                DB::statement('PRAGMA synchronous = NORMAL;');
                DB::statement('PRAGMA busy_timeout = 60000;');
            } catch (\Throwable $e) {
                // Abaikan bila koneksi belum siap (misal saat inisialisasi awal)
            }
        }
    }
}
