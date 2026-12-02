<?php

namespace App\Console\Commands;

use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigratePhotosCommand extends Command
{
    /**
     * Nama dan signature perintah artisan.
     *
     * @var string
     */
    protected $signature = 'sipanda:migrate-photos {--dry-run : Jalankan simulasi tanpa memindahkan berkas fisik}';

    protected $aliases = ['spion:migrate-photos'];

    /**
     * Deskripsi perintah artisan.
     *
     * @var string
     */
    protected $description = 'Pindahkan foto pegawai dari disk public ke disk private sesuai prinsip privasi data (UU PDP No. 27/2022)';

    /**
     * Eksekusi perintah artisan.
     */
    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');

        $this->info('================================================================================');
        $this->info('      MIGRASI BERKAS FOTO PEGAWAI KE PENYIMPANAN PRIVATE SIPANDA                ');
        $this->info('         Lapas Kelas II Banjarmasin                                                 ');
        $this->info('================================================================================');

        if ($isDryRun) {
            $this->warn('Mode: SIMULASI (DRY-RUN) — Tidak ada berkas yang akan dipindahkan atau dihapus.');
        }

        $employees = Employee::whereNotNull('photo_path')->get();
        $total = $employees->count();

        $this->info("Ditemukan {$total} data pegawai dengan berkas foto terdaftar.");

        $migrated = 0;
        $alreadyPrivate = 0;
        $missing = 0;

        foreach ($employees as $employee) {
            $path = $employee->photo_path;

            // Jika berkas sudah ada di disk private
            if (Storage::disk('private')->exists($path)) {
                if (! $isDryRun && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
                $alreadyPrivate++;
                continue;
            }

            // Jika berkas masih berada di disk public
            if (Storage::disk('public')->exists($path)) {
                if ($isDryRun) {
                    $this->line("[DRY-RUN] Akan memindahkan: {$employee->full_name} ({$path})");
                } else {
                    $content = Storage::disk('public')->get($path);
                    Storage::disk('private')->put($path, $content);
                    Storage::disk('public')->delete($path);
                    $this->line("[SUKSES] Dipindahkan ke private: {$employee->full_name} ({$path})");
                }
                $migrated++;
            } else {
                $this->warn("[PERINGATAN] Berkas tidak ditemukan: {$employee->full_name} ({$path})");
                $missing++;
            }
        }

        $this->info('--------------------------------------------------------------------------------');
        $this->info("Total Pegawai Diperiksa : {$total}");
        $this->info("Foto Dipindahkan       : {$migrated}");
        $this->info("Sudah di Private       : {$alreadyPrivate}");
        $this->info("Berkas Tidak Ditemukan : {$missing}");
        $this->info('================================================================================');

        return Command::SUCCESS;
    }
}
