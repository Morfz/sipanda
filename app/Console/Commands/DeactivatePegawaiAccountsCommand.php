<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

class DeactivatePegawaiAccountsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipanda:deactivate-pegawai-accounts {--dry-run : Jalankan simulasi tanpa mengubah status data di database}';

    protected $aliases = ['spion:deactivate-pegawai-accounts'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nonaktifkan seluruh akun pengguna ber-role pegawai untuk kepatuhan MVP SIPANDA';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');

        $users = User::whereHas('roles', fn ($q) => $q->where('name', UserRole::PEGAWAI->value))->get();
        $totalCount = $users->count();
        $activeUsers = $users->where('is_active', true);
        $activeCount = $activeUsers->count();

        $this->info("Pemeriksaan Akun Ber-Role 'pegawai':");
        $this->line("- Total akun ber-role pegawai ditemukan : {$totalCount}");
        $this->line("- Akun ber-role pegawai yang aktif      : {$activeCount}");

        if ($totalCount === 0) {
            $this->info('Tidak ditemukan akun ber-role pegawai di sistem.');
            return self::SUCCESS;
        }

        if ($isDryRun) {
            $this->warn("\n[MODE SIMULASI / DRY-RUN]");
            $this->warn("Sebanyak {$activeCount} akun pegawai yang aktif AKAN dinonaktifkan (is_active = false) pada eksekusi riil.");
            $this->line("Daftar ID Pengguna yang terdeteksi: " . $users->pluck('id')->implode(', '));
            $this->info("Simulasi selesai. Tidak ada perubahan data atau penulisan log yang dilakukan ke basis data.");
            return self::SUCCESS;
        }

        $deactivatedCount = 0;
        foreach ($activeUsers as $user) {
            $user->is_active = false;
            $user->save();

            activity('users')
                ->performedOn($user)
                ->log("Akun pengguna ber-role pegawai dinonaktifkan otomatis sesuai batasan MVP SIPANDA (ID: {$user->id})");

            $deactivatedCount++;
        }

        $this->info("\n[SELESAI] Berhasil menonaktifkan {$deactivatedCount} akun pengguna ber-role pegawai.");
        $this->line("Seluruh penonaktifan telah dicatat ke dalam Activity Log.");

        return self::SUCCESS;
    }
}
