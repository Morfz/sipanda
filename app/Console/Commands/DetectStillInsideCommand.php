<?php

namespace App\Console\Commands;

use App\Enums\AnomalyType;
use App\Enums\InspectionResult;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Violation;
use Illuminate\Console\Command;

class DetectStillInsideCommand extends Command
{
    /**
     * Nama dan signature perintah konsol artisan.
     *
     * @var string
     */
    protected $signature = 'sipanda:detect-still-inside';

    protected $aliases = ['spion:detect-still-inside'];

    /**
     * Deskripsi perintah konsol artisan.
     *
     * @var string
     */
    protected $description = 'Deteksi handphone yang masih berstatus inside pada akhir hari operasional dan catat anomali STILL_INSIDE';

    /**
     * Eksekusi perintah konsol artisan.
     */
    public function handle(): int
    {
        $this->info('Memeriksa handphone yang masih berada di dalam area Lapas...');

        $phonesInside = Phone::with('employee')
            ->approved()
            ->where('current_location', 'inside')
            ->get();

        if ($phonesInside->isEmpty()) {
            $this->info('Nihil. Seluruh handphone telah tercatat keluar dengan tertib.');
            return Command::SUCCESS;
        }

        $count = 0;

        foreach ($phonesInside as $phone) {
            $employee = $phone->employee;
            $employeeName = $employee ? $employee->full_name : 'Pegawai #' . $phone->employee_id;
            $nip = $employee ? $employee->nip : '-';

            // Cek apakah sudah pernah dicatat anomali STILL_INSIDE hari ini untuk phone ini
            $alreadyLoggedToday = PhoneLog::where('phone_id', $phone->id)
                ->where('anomaly_type', AnomalyType::STILL_INSIDE->value)
                ->whereDate('scanned_at', now()->toDateString())
                ->exists();

            if (!$alreadyLoggedToday) {
                $log = PhoneLog::create([
                    'phone_id' => $phone->id,
                    'employee_id' => $phone->employee_id,
                    'raw_token' => $phone->qr_token,
                    'direction' => null,
                    'scanned_at' => now(),
                    'scanned_by' => null,
                    'post' => 'P2U',
                    'inspection_result' => InspectionResult::FLAGGED,
                    'notes' => "HP masih berstatus di dalam saat penutupan operasional harian ({$phone->device_name})",
                    'anomaly_type' => AnomalyType::STILL_INSIDE,
                ]);

                Violation::create([
                    'phone_log_id' => $log->id,
                    'employee_id' => $phone->employee_id,
                    'phone_id' => $phone->id,
                    'type' => AnomalyType::STILL_INSIDE->value,
                    'description' => "Perangkat {$phone->device_name} milik {$employeeName} ({$nip}) tidak tercatat keluar dan tertinggal di dalam area Lapas sampai akhir hari operasional.",
                    'status' => 'open',
                ]);

                $count++;
            }
        }

        $this->warn("Ditemukan {$count} handphone tertinggal di dalam. Anomali STILL_INSIDE telah dicatat untuk ditinjau oleh Ka.KPLP.");

        return Command::SUCCESS;
    }
}
