<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\ReportService;
use App\Services\WhatsappService;
use Exception;
use Illuminate\Console\Command;

class GenerateDailyReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipanda:generate-daily-report 
                            {--date= : Tanggal laporan yang ingin dihasilkan (format: Y-m-d)}
                            {--to= : Nomor tujuan atau ID grup WhatsApp penerima laporan}';

    protected $aliases = ['spion:generate-daily-report'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hasilkan berkas PDF laporan harian SIPANDA secara otomatis dan kirim ke WhatsApp';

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

            // Kirim rekapitulasi ke WhatsApp jika fitur diaktifkan
            $waReportEnabled = Setting::whatsappReportEnabled() || Setting::whatsappNotifyDailyRecap();
            if ($waReportEnabled && WhatsappService::isEnabled()) {
                try {
                    $reportData = $reportService->getReportData([
                        'type' => 'daily',
                        'date_from' => $targetDate,
                        'date_to' => $targetDate,
                    ]);
                    $waService = app(WhatsappService::class);
                    $pdfBytes = file_exists($filePath) ? file_get_contents($filePath) : null;
                    $targetTo = $this->option('to') ?: (Setting::whatsappReportTarget() ?: null);
                    $waResult = $waService->sendRecap($reportData, $pdfBytes, $targetTo);
                    if ($waResult['success'] ?? false) {
                        $this->info("✓ Rekapitulasi harian beserta berkas PDF berhasil dikirim ke grup WhatsApp.");
                    } else {
                        $this->warn("! Gagal mengirim rekap ke WhatsApp: " . ($waResult['error'] ?? 'Layanan tidak merespons'));
                    }
                } catch (\Throwable $waEx) {
                    $this->warn("! Gagal mengirim rekap ke WhatsApp: {$waEx->getMessage()}");
                }
            }

            return Command::SUCCESS;
        } catch (Exception $e) {
            $this->error("✗ Gagal menghasilkan laporan harian: {$e->getMessage()}");

            return Command::FAILURE;
        }
    }
}
