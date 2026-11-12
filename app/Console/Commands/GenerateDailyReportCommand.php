<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Exception;
use Illuminate\Console\Command;

class GenerateDailyReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipanda:generate-daily-report {--date= : Tanggal laporan yang ingin dihasilkan (format: Y-m-d)}';

    protected $aliases = ['spion:generate-daily-report'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hasilkan berkas PDF laporan harian SIPANDA secara otomatis tiap pukul 23:55 WIB';

    /**
     * Execute the console command.
     */
    public function handle(ReportService $reportService): int
    {
        $targetDate = $this->option('date') ?: now()->format('Y-m-d');
        $this->info("Menghasilkan laporan harian SIPANDA otomatis untuk tanggal: {$targetDate}...");

        try {
            $filePath = $reportService->saveDailyPdfReport($targetDate);
            $this->info("✓ Laporan harian berhasil disimpan: {$filePath}");

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("✗ Gagal menghasilkan laporan harian: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
