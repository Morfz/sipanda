<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Exception;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'spion:backup {--name= : Nama kustom untuk berkas cadangan ZIP}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Jalankan pencadangan otomatis basis data SQLite dan berkas SPION';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $this->info('Memulai proses pencadangan data SPION Lapas Narkotika Cirebon...');

        try {
            $customName = $this->option('name');
            $result = $backupService->createBackup($customName);

            $this->info("✓ Cadangan data berhasil dibuat: {$result['filename']}");
            $this->line("  Lokasi: {$result['path']}");
            $this->line("  Ukuran: {$result['size_formatted']}");
            $this->line("  Waktu : {$result['created_at']} WIB");

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("✗ Gagal melakukan pencadangan data: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
