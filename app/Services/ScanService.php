<?php

namespace App\Services;

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\ValidationStatus;
use App\Models\DailyValidation;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ScanService
{
    /**
     * Jalankan alur pemindaian barcode Pos P2U sesuai aturan bisnis Bagian 5 BRIEF.
     */
    public function processScan(
        string $rawToken,
        ?int $officerUserId = null,
        ?string $notes = null,
        bool $isFlagged = false
    ): ScanResult {
        // Sanitasi karakter kontrol non-printable dan batasi panjang token maksimal 100 karakter
        $cleanToken = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $rawToken));
        $cleanToken = Str::limit($cleanToken, 100, '');

        if (empty($cleanToken)) {
            return new ScanResult(
                success: false,
                status: 'FAILED',
                message: 'Kode token barcode kosong.',
                color: 'red'
            );
        }

        // Cek apakah data log pemindaian hari ini telah divalidasi dan dikunci oleh Kasubsi Keamanan
        $isDateLocked = DailyValidation::whereDate('date', now()->toDateString())
            ->where('status', ValidationStatus::VALIDATED)
            ->exists();

        if ($isDateLocked) {
            return new ScanResult(
                success: false,
                status: 'FAILED',
                message: 'Log pemindaian hari ini telah divalidasi dan dikunci oleh Kasubsi Keamanan.',
                color: 'red'
            );
        }

        // 1. Cari phones.qr_token secara case-insensitive agar Caps Lock pada PC Pos P2U tidak menggagalkan scan
        $phone = Phone::with('employee')
            ->whereRaw('UPPER(qr_token) = ?', [mb_strtoupper($cleanToken)])
            ->first();

        // KASUS 1: Token tidak ditemukan dalam sistem -> Anomali UNKNOWN_QR
        if (! $phone) {
            return DB::transaction(function () use ($cleanToken, $officerUserId, $notes) {
                $log = $this->createLog([
                    'raw_token' => $cleanToken,
                    'scanned_by' => $officerUserId,
                    'inspection_result' => InspectionResult::FLAGGED,
                    'notes' => $notes ?: 'QR Code tidak dikenal / tidak terdaftar dalam sistem SIPANDA',
                    'anomaly_type' => AnomalyType::UNKNOWN_QR,
                ]);

                $safeDisplayToken = Str::limit($cleanToken, 60);
                $violation = $this->createViolation(
                    $log,
                    AnomalyType::UNKNOWN_QR,
                    "Pemindaian QR Code tidak terdaftar di Pos P2U dengan kode token: '{$safeDisplayToken}'"
                );

                return new ScanResult(
                    success: false,
                    status: 'FAILED',
                    message: 'QR Code Tidak Dikenal!',
                    color: 'red',
                    anomalyType: AnomalyType::UNKNOWN_QR,
                    log: $log,
                    violation: $violation
                );
            });
        }

        $employee = $phone->employee;

        // KASUS 2: Status perangkat tidak APPROVED atau pegawai pemilik nonaktif -> Anomali INACTIVE_PHONE
        if (! $phone->isApproved() || ! $employee || ! $employee->is_active || $employee->trashed()) {
            return DB::transaction(function () use ($phone, $employee, $cleanToken, $officerUserId, $notes) {
                $statusLabel = $phone->status->label();
                $reasonNote = ! $phone->isApproved()
                    ? "Status HP: {$statusLabel} (Akses ditolak di Pos P2U)"
                    : "Status pegawai pemilik nonaktif (Akses ditolak di Pos P2U)";

                $log = $this->createLog([
                    'phone_id' => $phone->id,
                    'employee_id' => $phone->employee_id,
                    'raw_token' => $cleanToken,
                    'scanned_by' => $officerUserId,
                    'inspection_result' => InspectionResult::FLAGGED,
                    'notes' => $notes ?: $reasonNote,
                    'anomaly_type' => AnomalyType::INACTIVE_PHONE,
                ]);

                $violation = $this->createViolation(
                    $log,
                    AnomalyType::INACTIVE_PHONE,
                    "Upaya pemindaian HP berstatus '{$statusLabel}' milik '{$employee?->full_name}' ({$employee?->nip})"
                );

                return new ScanResult(
                    success: false,
                    status: 'FAILED',
                    message: 'HP Belum Disetujui / Izin Dicabut!',
                    color: 'red',
                    anomalyType: AnomalyType::INACTIVE_PHONE,
                    phone: $phone,
                    employee: $employee,
                    log: $log,
                    violation: $violation
                );
            });
        }

        // KASUS 3: HP Ditemukan & APPROVED — kunci per pegawai + transaksi agar scan cepat/paralel bebas race condition
        $scanResult = Cache::lock('scan-emp-' . $phone->employee_id, 5)->block(3, function () use (
            $phone,
            $employee,
            $cleanToken,
            $officerUserId,
            $notes,
            $isFlagged
        ) {
            return DB::transaction(function () use (
                $phone,
                $employee,
                $cleanToken,
                $officerUserId,
                $notes,
                $isFlagged
            ) {
                $isDateLocked = DailyValidation::whereDate('date', now()->toDateString())
                    ->where('status', ValidationStatus::VALIDATED)
                    ->exists();

                if ($isDateLocked) {
                    return new ScanResult(
                        success: false,
                        status: 'FAILED',
                        message: 'Log pemindaian hari ini telah divalidasi dan dikunci oleh Kasubsi Keamanan.',
                        color: 'red'
                    );
                }

                $phone->refresh();

                // 3a. Deteksi Scan Ganda (< 10 detik pada token yang sama) -> Anomali DOUBLE_SCAN
                $lastLog = PhoneLog::where('phone_id', $phone->id)
                    ->orderByDesc('scanned_at')
                    ->orderByDesc('id')
                    ->first();

                if ($lastLog && abs(now()->diffInSeconds($lastLog->scanned_at)) < 10) {
                    $log = $this->createLog([
                        'phone_id' => $phone->id,
                        'employee_id' => $phone->employee_id,
                        'raw_token' => $cleanToken,
                        'scanned_by' => $officerUserId,
                        'inspection_result' => InspectionResult::FLAGGED,
                        'notes' => 'Scan ganda terdeteksi dalam selang waktu < 10 detik',
                        'anomaly_type' => AnomalyType::DOUBLE_SCAN,
                    ]);

                    return new ScanResult(
                        success: false,
                        status: 'DOUBLE_SCAN',
                        message: 'Scan Ganda Terdeteksi (< 10 detik)!',
                        color: 'red',
                        anomalyType: AnomalyType::DOUBLE_SCAN,
                        phone: $phone,
                        employee: $employee,
                        log: $log
                    );
                }

                // 3b. Tentukan arah otomatis: outside -> IN ; inside -> OUT
                $direction = ($phone->current_location === 'inside') ? Direction::OUT : Direction::IN;

                // 3c. Deteksi anomali OVER_LIMIT jika pegawai membawa masuk melebihi batas maksimal HP di dalam
                $isOverLimit = false;
                $maxAllowed = Setting::maxPhonesPerEmployee();
                $totalPhonesInsideAfterScan = 0;

                if ($direction === Direction::IN) {
                    $otherPhonesInside = Phone::where('employee_id', $phone->employee_id)
                        ->where('id', '!=', $phone->id)
                        ->where('current_location', 'inside')
                        ->count();

                    $totalPhonesInsideAfterScan = $otherPhonesInside + 1;

                    if ($totalPhonesInsideAfterScan > $maxAllowed) {
                        $isOverLimit = true;
                    }
                }

                // 3d. Tentukan hasil inspeksi dan tipe anomali
                $anomalyType = null;
                $inspectionResult = InspectionResult::OK;

                if ($isFlagged) {
                    $inspectionResult = InspectionResult::FLAGGED;
                    $anomalyType = AnomalyType::MANUAL_FLAG;
                } elseif ($isOverLimit) {
                    $inspectionResult = InspectionResult::FLAGGED;
                    $anomalyType = AnomalyType::OVER_LIMIT;
                }

                // 3e. Simpan log dan perbarui current_location dalam transaksi
                $log = $this->createLog([
                    'phone_id' => $phone->id,
                    'employee_id' => $phone->employee_id,
                    'raw_token' => $cleanToken,
                    'direction' => $direction,
                    'scanned_by' => $officerUserId,
                    'inspection_result' => $inspectionResult,
                    'notes' => $notes ?: ($isOverLimit ? "Pegawai terdeteksi membawa masuk HP ke-{$totalPhonesInsideAfterScan} (melebihi batas maksimal {$maxAllowed} HP)" : null),
                    'anomaly_type' => $anomalyType,
                ]);

                $violation = null;
                if ($isFlagged) {
                    $violation = $this->createViolation(
                        $log,
                        AnomalyType::MANUAL_FLAG,
                        "Petugas P2U menandai fisik HP bermasalah: '{$phone->device_name}' milik '{$employee->full_name}'. Catatan: " . ($notes ?: 'Tanpa catatan tambahan')
                    );
                } elseif ($isOverLimit) {
                    $violation = $this->createViolation(
                        $log,
                        AnomalyType::OVER_LIMIT,
                        "Pegawai '{$employee->full_name}' ({$employee->nip}) membawa masuk HP ke-{$totalPhonesInsideAfterScan} ('{$phone->device_name}') melebihi batas maksimal {$maxAllowed} HP di dalam Lapas."
                    );
                }

                $phone->update(['current_location' => ($direction === Direction::IN) ? 'inside' : 'outside']);

                $dirLabel = ($direction === Direction::IN) ? 'MASUK' : 'KELUAR';
                $msg = $isFlagged
                    ? "Pemindaian Tercatat ({$dirLabel}) — Ditandai Bermasalah!"
                    : ($isOverLimit
                        ? "Pemindaian Berhasil ({$dirLabel}) — Peringatan: Melebihi Batas HP di Dalam!"
                        : "Pemindaian Berhasil: {$dirLabel}");

                return new ScanResult(
                    success: true,
                    status: $isFlagged ? 'FLAGGED' : 'SUCCESS',
                    message: $msg,
                    color: $isFlagged ? 'red' : ($isOverLimit ? 'yellow' : 'green'),
                    direction: $direction,
                    anomalyType: $anomalyType,
                    phone: $phone,
                    employee: $employee,
                    log: $log,
                    violation: $violation
                );
            });
        });

        // Kirim notifikasi WhatsApp hanya bila scan benar-benar sukses (hindari notif tambahan untuk DOUBLE_SCAN/FAILED)
        if ($scanResult->success) {
            $this->dispatchWhatsappNotification($scanResult, $officerUserId);
        }

        return $scanResult;
    }

    private function createLog(array $attributes): PhoneLog
    {
        return PhoneLog::create($attributes + [
            'phone_id' => null,
            'employee_id' => null,
            'direction' => null,
            'scanned_at' => now(),
            'post' => 'P2U',
        ]);
    }

    private function createViolation(PhoneLog $log, AnomalyType $type, string $description): Violation
    {
        return Violation::create([
            'phone_log_id' => $log->id,
            'employee_id' => $log->employee_id,
            'phone_id' => $log->phone_id,
            'type' => $type->value,
            'description' => $description,
            'status' => 'open',
        ]);
    }

    /**
     * Kirim notifikasi WhatsApp setelah scan — dikerjakan setelah transaksi selesai.
     * Gagal kirim WA tidak mempengaruhi alur scan.
     */
    private function dispatchWhatsappNotification(ScanResult $result, ?int $officerUserId): void
    {
        if (! WhatsappService::isEnabled()) {
            return;
        }

        // Tentukan apakah harus dikirim berdasarkan pengaturan
        $isScanNotif    = $result->success && Setting::whatsappNotifyScan();
        $isAnomalyNotif = $result->hasAnomaly() && Setting::whatsappNotifyAnomaly();

        if (! $isScanNotif && ! $isAnomalyNotif) {
            return;
        }

        $officerName = '—';
        if ($officerUserId) {
            $officerUser = User::find($officerUserId);
            $officerName = $officerUser?->name ?? '—';
        }

        try {
            (new WhatsappService())->sendScanNotification($result, $officerName);
        } catch (\Throwable) {
            // Abaikan galat WA — tidak boleh mempengaruhi alur scan
        }
    }

    /**
     * Dapatkan 10 riwayat pemindaian terakhir untuk tabel pemantauan layar scan P2U.
     * Hanya memuat scan nyata oleh petugas; anomali otomatis sistem (seperti STILL_INSIDE) tidak disertakan.
     */
    public function getRecentScans(int $limit = 10)
    {
        return PhoneLog::with(['employee', 'phone'])
            ->whereNotNull('scanned_by')
            ->where(function ($query) {
                $query->whereNull('anomaly_type')
                    ->orWhere('anomaly_type', '!=', AnomalyType::STILL_INSIDE);
            })
            ->latest('scanned_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
