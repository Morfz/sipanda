<?php

namespace App\Console\Commands;

use App\Services\DatabaseCleanupService;
use Illuminate\Console\Command;

class CleanDemoDataCommand extends Command
{
    /**
     * Signature perintah konsol artisan.
     *
     * @var string
     */
    protected $signature = 'sipanda:clean-demo-data 
                            {--force : Jalankan pembersihan tanpa konfirmasi interaktif}
                            {--wipe-users : Hapus juga akun pengguna demo selain super_admin}
                            {--keep-users : Pertahankan akun pengguna}';

    /**
     * Alias perintah konsol artisan.
     *
     * @var array<string>
     */
    protected $aliases = ['spion:clean-demo-data', 'sipanda:purge-demo-data'];

    /**
     * Deskripsi perintah konsol artisan.
     *
     * @var string
     */
    protected $description = 'Bersihkan seluruh data demo/seeder (pegawai, ponsel, riwayat scan) agar website 100% bersih untuk data riil Lapas';

    /**
     * Eksekusi perintah konsol artisan.
     */
    public function handle(DatabaseCleanupService $cleanupService): int
    {
        $this->info('===========================================================');
        $this->info('       PEMBERSIHAN DATA DEMO / SEEDER SIPANDA              ');
        $this->info('===========================================================');

        $summary = $cleanupService->getSummary();
        $this->line("Data saat ini dalam basis data:");
        $this->line("  • Pegawai Terdaftar : {$summary['employees']}");
        $this->line("  • Perangkat HP      : {$summary['phones']}");
        $this->line("  • Log Pemindaian    : {$summary['logs']}");
        $this->line("  • Validasi Harian   : {$summary['validations']}");
        $this->line("  • Kasus Anomali     : {$summary['violations']}");
        $this->line("  • Akun Pengguna     : {$summary['users']}");
        $this->newLine();

        $wipeUsers = (bool) $this->option('wipe-users');

        if (! $this->option('force')) {
            $confirm = $this->confirm(
                'Apakah Anda yakin ingin MENGHAPUS PERMANEN seluruh data di atas agar website bersih?',
                false
            );

            if (! $confirm) {
                $this->warn('Pembersihan dibatalkan oleh pengguna.');
                return Command::SUCCESS;
            }

            if (! $wipeUsers && ! $this->option('keep-users')) {
                $wipeUsers = $this->confirm(
                    'Hapus juga akun pengguna demo (admin, p2u, validator, pimpinan, pegawai) dan hanya sisakan akun Super Admin?',
                    false
                );
            }
        }

        $this->line('Sedang membersihkan basis data...');
        $result = $cleanupService->cleanDemoData($wipeUsers);

        $this->info('✓ Pembersihan data demo berhasil diselesaikan:');
        $this->line("  • {$result['deleted_employees']} pegawai dihapus");
        $this->line("  • {$result['deleted_phones']} data HP dihapus");
        $this->line("  • {$result['deleted_logs']} riwayat scan dihapus");
        $this->line("  • {$result['deleted_validations']} validasi harian dihapus");
        $this->line("  • {$result['deleted_violations']} catatan anomali dihapus");
        if ($result['deleted_users'] > 0) {
            $this->line("  • {$result['deleted_users']} akun demo dihapus (akun Super Admin dipertahankan)");
        }

        $this->newLine();
        $this->info('Basis data kini 100% BERSIH tanpa data demo dummy dan siap dioperasikan.');

        return Command::SUCCESS;
    }
}
