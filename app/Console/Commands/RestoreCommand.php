<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RestoreCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipanda:restore {file? : Path atau nama berkas cadangan ZIP} {--force : Lewati konfirmasi interaktif}';

    protected $aliases = ['spion:restore'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pulihkan basis data SQLite dan berkas sistem SIPANDA dari berkas cadangan ZIP';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $this->warn('===========================================================');
        $this->warn(' PERINGATAN: PROSES PEMULIHAN BASIS DATA SIPANDA (RESTORE)');
        $this->warn(' Tindakan ini akan menimpa basis data saat ini dengan salinan');
        $this->warn(' dari berkas cadangan yang dipilih.');
        $this->warn('===========================================================');

        $fileArg = $this->argument('file');

        if (! $fileArg) {
            $backups = $backupService->getBackups();
            if (empty($backups)) {
                $this->error('Tidak ditemukan berkas cadangan di folder storage/app/backups.');
                return Command::FAILURE;
            }

            $options = [];
            foreach ($backups as $index => $b) {
                $options[$b['path']] = "{$b['filename']} ({$b['size_formatted']} - {$b['created_at']})";
            }

            $selectedPath = $this->choice('Pilih berkas cadangan yang ingin dipulihkan:', array_values($options));
            $fileArg = array_search($selectedPath, $options);
        }

        // Tentukan path absolut jika hanya nama file yang diberikan
        $targetPath = $fileArg;
        if (! File::exists($targetPath)) {
            $defaultBackupPath = storage_path('app/backups' . DIRECTORY_SEPARATOR . $fileArg);
            if (File::exists($defaultBackupPath)) {
                $targetPath = $defaultBackupPath;
            } else {
                $this->error("Berkas cadangan tidak ditemukan: {$fileArg}");
                return Command::FAILURE;
            }
        }

        if (! $this->option('force')) {
            $confirmed = $this->confirm("Apakah Anda yakin ingin memulihkan sistem dari berkas [" . basename($targetPath) . "]?", false);
            if (! $confirmed) {
                $this->info('Pemulihan dibatalkan oleh pengguna.');
                return Command::SUCCESS;
            }
        }

        $this->info('Memulai pemulihan data...');

        try {
            $result = $backupService->restoreBackup($targetPath);

            $this->info("✓ {$result['message']}");
            $this->info("✓ Sumber Cadangan: {$result['backup_name']}");
            $this->line('✓ Mode SQLite WAL & Integritas telah dipulihkan dan diaktifkan kembali.');

            return Command::SUCCESS;
        } catch (Exception $e) {
            logger()->error("RestoreCommand error: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            $this->error("✗ Kegagalan saat memulihkan basis data: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
