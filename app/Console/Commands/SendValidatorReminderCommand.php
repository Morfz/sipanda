<?php

namespace App\Console\Commands;

use App\Enums\Direction;
use App\Enums\ValidationStatus;
use App\Models\DailyValidation;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Services\WhatsappService;
use Carbon\Carbon;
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
    protected $description = 'Kirim pengingat otomatis validasi rekapitulasi harian Pos P2U ke WhatsApp Ka.KPLP / Validator';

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

        // 3. Ambil statistik pemindaian hari tersebut
        $logs = PhoneLog::whereDate('scanned_at', $targetDate)->get();
        $totalScans = $logs->count();
        $totalIn = $logs->where('direction', Direction::IN)->count();
        $totalOut = $logs->where('direction', Direction::OUT)->count();
        $totalAnomalies = $logs->filter(fn ($l) => ! empty($l->anomaly_type))->count();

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

            $this->info("✓ Pengingat validasi harian berhasil dikirim ke WhatsApp Ka.KPLP / Validator.");
            return Command::SUCCESS;
        }

        $errorMsg = $result['error'] ?? 'Galat tidak diketahui';
        $this->error("✗ Gagal mengirim pengingat ke WhatsApp: {$errorMsg}");
        return Command::FAILURE;
    }
}
