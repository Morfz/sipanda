<?php

namespace App\Console\Commands;

use App\Enums\Direction;
use App\Enums\ValidationStatus;
use App\Models\DailyValidation;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Services\WhatsappService;
use Illuminate\Console\Command;

class SendValidatorReminderCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sipanda:send-validator-reminder 
                            {--date= : Tanggal rekapitulasi yang dicek (format: Y-m-d, default: hari ini)} 
                            {--force : Paksa kirim pengingat meskipun sudah divalidasi atau di luar jam}
                            {--to= : Nomor tujuan atau ID grup WhatsApp penerima pengingat}';

    protected $aliases = ['spion:send-validator-reminder'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat otomatis validasi rekapitulasi harian Pos P2U ke WhatsApp Kasubsi Keamanan / Validator';

    /**
     * Execute the console command.
     */
    public function handle(WhatsappService $whatsappService): int
    {
        $targetDate = $this->option('date') ?: now()->format('Y-m-d');
        $force = (bool) $this->option('force');
        $overrideTo = $this->option('to') ?: (Setting::whatsappReminderTarget() ?: null);

        $this->info("Memeriksa status validasi rekapitulasi tanggal: {$targetDate}...");

        // 1. Cek aktivasi fitur WhatsApp & pengingat
        if (! $force && (! Setting::whatsappEnabled() || ! Setting::whatsappReminderEnabled())) {
            $this->warn("! Fitur pengingat WhatsApp validator dinonaktifkan di pengaturan.");
            return Command::SUCCESS;
        }

        // 2. Cek apakah rekapitulasi tanggal tersebut sudah disahkan
        $validation = DailyValidation::whereDate('date', $targetDate)->first();
        if ($validation && $validation->status === ValidationStatus::VALIDATED && ! $force) {
            $this->info("✓ Rekapitulasi tanggal {$targetDate} telah disahkan oleh validator ({$validation->validator?->name}). Pengingat tidak perlu dikirim.");
            return Command::SUCCESS;
        }

        // 3. Ambil statistik pemindaian hari tersebut via agregat SQL
        $agg = PhoneLog::where('scanned_date', $targetDate)
            ->selectRaw('COUNT(*) as total_scans')
            ->selectRaw('SUM(CASE WHEN direction = ? THEN 1 ELSE 0 END) as total_in', [Direction::IN->value])
            ->selectRaw('SUM(CASE WHEN direction = ? THEN 1 ELSE 0 END) as total_out', [Direction::OUT->value])
            ->selectRaw('SUM(CASE WHEN anomaly_type IS NOT NULL THEN 1 ELSE 0 END) as total_anomalies')
            ->first();

        $totalScans = (int) ($agg->total_scans ?? 0);
        $totalIn = (int) ($agg->total_in ?? 0);
        $totalOut = (int) ($agg->total_out ?? 0);
        $totalAnomalies = (int) ($agg->total_anomalies ?? 0);

        $summaryData = [
            'date' => $targetDate,
            'institution_name' => Setting::institutionName(),
            'post_name' => Setting::postName(),
            'kakplp_name' => Setting::kakplpName(),
            'kakplp_title' => Setting::kakplpTitle(),
            'total_scans' => $totalScans,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'total_anomalies' => $totalAnomalies,
        ];

        // 4. Kirim pengingat ke WhatsApp
        $result = $whatsappService->sendValidatorReminder($summaryData, $overrideTo);

        if ($result['success'] ?? false) {
            activity('whatsapp')
                ->withProperties(['date' => $targetDate, 'target' => $overrideTo])
                ->log("Pengingat validasi rekapitulasi tanggal {$targetDate} berhasil dikirim ke WhatsApp validator.");

            $this->info("✓ Pengingat validasi harian berhasil dikirim ke WhatsApp Kasubsi Keamanan / Validator.");
            return Command::SUCCESS;
        }

        $errorMsg = $result['error'] ?? 'Galat tidak diketahui';
        $this->error("✗ Gagal mengirim pengingat ke WhatsApp: {$errorMsg}");
        return Command::FAILURE;
    }
}
