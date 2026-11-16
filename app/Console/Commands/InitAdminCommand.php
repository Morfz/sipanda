<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class InitAdminCommand extends Command
{
    /**
     * Nama dan signature perintah konsol artisan.
     *
     * @var string
     */
    protected $signature = 'sipanda:init-admin 
                            {--password= : Kata sandi untuk super_admin}
                            {--password-file= : Berkas sementara yang memuat kata sandi super_admin}
                            {--institution= : Nama instansi Lapas}
                            {--email=admin@sipanda.local : Email login super_admin}';

    protected $aliases = ['spion:init-admin'];

    /**
     * Deskripsi perintah konsol artisan.
     *
     * @var string
     */
    protected $description = 'Inisialisasi basis data SIPANDA, migrasi tabel, dan pembuatan akun super_admin awal';

    /**
     * Jalankan perintah konsol artisan.
     */
    public function handle(): int
    {
        $this->info('==> Memulai inisialisasi basis data SIPANDA...');

        // 1. Pastikan berkas SQLite ada jika menggunakan driver sqlite
        if (config('database.default') === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            if ($dbPath && $dbPath !== ':memory:') {
                $dir = dirname($dbPath);
                if (!File::isDirectory($dir)) {
                    File::makeDirectory($dir, 0755, true);
                    $this->info("Folder basis data dibuat: {$dir}");
                }
                if (!File::exists($dbPath)) {
                    File::put($dbPath, '');
                    $this->info("Berkas basis data dibuat: {$dbPath}");
                }
            }
        }

        // 2. Jalankan migrasi
        $this->info('==> Menjalankan migrasi database...');
        Artisan::call('migrate', ['--force' => true], $this->output);

        // 3. Jalankan ProductionSeeder untuk menginisialisasi 6 peran dan pengaturan instansi default
        $this->info('==> Menyiapkan peran dan pengaturan sistem...');
        Artisan::call('db:seed', ['--class' => \Database\Seeders\ProductionSeeder::class, '--force' => true], $this->output);

        $role = Role::firstOrCreate(
            ['name' => 'super_admin', 'guard_name' => 'web']
        );

        // 4. Buat / perbarui pengguna super_admin
        $email = $this->option('email') ?: 'admin@sipanda.local';
        $password = null;

        if ($passFile = $this->option('password-file')) {
            try {
                if (File::exists($passFile)) {
                    $raw = File::get($passFile);
                    $password = trim(preg_replace('/^\xEF\xBB\xBF/', '', $raw));
                }
            } finally {
                // Hapus berkas kata sandi sementara pada seluruh jalur (sukses maupun gagal)
                if (File::exists($passFile)) {
                    File::delete($passFile);
                }
            }
        }

        if (empty($password)) {
            $rawPass = $this->option('password') ?: 'AdminSIPANDA2026!';
            $password = trim(preg_replace('/^\xEF\xBB\xBF/', '', $rawPass));
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Administrator',
                'username' => 'admin',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_active' => true,
                'must_change_password' => false,
            ]
        );

        if (!$user->hasRole('super_admin')) {
            $user->assignRole($role);
        }

        // 5. Perbarui nama instansi di .env bila disediakan
        if ($institution = $this->option('institution')) {
            $envPath = base_path('.env');
            if (File::exists($envPath)) {
                $envContent = File::get($envPath);
                if (preg_match('/^SIPANDA_INSTITUTION_NAME=.*$/m', $envContent)) {
                    $envContent = preg_replace('/^SIPANDA_INSTITUTION_NAME=.*$/m', 'SIPANDA_INSTITUTION_NAME="' . addcslashes($institution, '"\\') . '"', $envContent);
                } elseif (preg_match('/^SPION_INSTITUTION_NAME=.*$/m', $envContent)) {
                    $envContent = preg_replace('/^SPION_INSTITUTION_NAME=.*$/m', 'SIPANDA_INSTITUTION_NAME="' . addcslashes($institution, '"\\') . '"', $envContent);
                } else {
                    $envContent .= PHP_EOL . 'SIPANDA_INSTITUTION_NAME="' . addcslashes($institution, '"\\') . '"';
                }
                File::put($envPath, $envContent);
            }
        }

        $this->info("==> Akun Super Administrator berhasil dibuat/diperbarui:");
        $this->line("    Email : {$email}");
        $this->line("    Role  : super_admin");
        if ($institution) {
            $this->line("    Lapas : {$institution}");
        }

        return Command::SUCCESS;
    }
}
