<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Layanan pengirim notifikasi WhatsApp SIPANDA.
 *
 * Berkomunikasi dengan sidecar Node.js (Baileys) melalui HTTP lokal.
 * Konfigurasi disimpan di tabel settings:
 *   - whatsapp_enabled      : '1' | '0'
 *   - whatsapp_node_url     : URL service Node.js (default: http://127.0.0.1:3721)
 *   - whatsapp_api_key      : API key (kosong = tanpa autentikasi, dev-only)
 *   - whatsapp_group_id     : ID grup atau nomor tujuan (mis. "628123456789-1234567890")
 *   - whatsapp_notify_scan  : '1' | '0' — kirim notif setiap scan
 *   - whatsapp_notify_anomaly: '1' | '0' — kirim notif setiap anomali/pelanggaran
 */
class WhatsappService
{
    private string $nodeUrl;
    private string $apiKey;
    private string $groupId;
    private int $timeoutSeconds = 5;

    public function __construct()
    {
        $this->nodeUrl = rtrim(Setting::whatsappNodeUrl(), '/');
        $this->apiKey  = Setting::whatsappApiKey();
        $this->groupId = Setting::whatsappGroupId();
    }

    /**
     * Apakah fitur WhatsApp aktif dan dikonfigurasi?
     */
    public static function isEnabled(): bool
    {
        return Setting::whatsappEnabled()
            && ! empty(Setting::whatsappGroupId())
            && ! empty(Setting::whatsappNodeUrl());
    }

    /**
     * Kirim notifikasi hasil scan ke grup WhatsApp.
     * Dipanggil oleh ScanService::processScan() setelah scan berhasil.
     *
     * @param ScanResult $result
     * @param string     $officerName Nama petugas yang melakukan scan
     */
    public function sendScanNotification(ScanResult $result, string $officerName): void
    {
        if (! static::isEnabled()) {
            return;
        }

        if (! Setting::whatsappNotifyScan()) {
            return;
        }

        if (! $result->success || ! $result->phone || ! $result->employee) {
            return; // Hanya kirim untuk scan yang benar-benar sukses dengan data lengkap
        }

        $statusLabel = match (strtoupper((string) $result->direction?->value)) {
            'IN'  => 'Cek In',
            'OUT' => 'Cek Out',
            default => 'Cek',
        };

        $phone    = $result->phone;
        $employee = $result->employee;

        $nameWithUnit = $employee->full_name;
        if (! empty($employee->unit)) {
            $nameWithUnit .= " ({$employee->unit})";
        }

        $deviceName  = trim(($phone->brand ?? '') . ' ' . ($phone->model ?? ''));
        $deviceColor = mb_strtoupper($phone->color ?? '—');

        $brandLower = strtolower($phone->brand ?? '');
        $modelLower = strtolower($phone->model ?? '');
        $isIos = str_contains($brandLower, 'apple') || str_contains($brandLower, 'iphone') || str_contains($modelLower, 'iphone');
        $osType = $isIos ? 'IOS' : 'ANDROID';

        $scanTime = $result->log?->scanned_at ? $result->log->scanned_at->format('H:i:s') : now()->format('H:i:s');
        $scanDate = $result->log?->scanned_at ? $result->log->scanned_at->format('Y-m-d') : now()->format('Y-m-d');

        // Format pesan persis sesuai standar grup monitoring WhatsApp Lapas Gintung
        $message = "Status : {$statusLabel}, Jam : {$scanTime}, Nama : {$nameWithUnit}, NIP:{$employee->nip}, HP : {$deviceName}, Jenis : {$osType}, Warna {$deviceColor}, Di Cek Oleh : {$officerName}, Tanggal : {$scanDate}";

        if ($result->hasAnomaly() && $result->anomalyType) {
            $message .= "\n⚠️ *Catatan Anomali:* {$result->anomalyType->label()}";
        }

        $this->sendRaw($message);
    }

    /**
     * Format teks rekapitulasi untuk pesan WhatsApp.
     *
     * @param array $reportData Data laporan dari ReportService::getReportData()
     * @return string
     */
    public function formatRecapMessage(array $reportData): string
    {
        $instName = $reportData['institution']['name'] ?? Setting::institutionName();
        $postName = $reportData['institution']['post_name'] ?? Setting::postName();
        $period   = $reportData['period_label'] ?? now()->translatedFormat('l, d F Y');
        $typeName = strtoupper($reportData['type_name'] ?? 'Laporan Harian');
        $stats    = $reportData['stats'] ?? [];

        $totalScans     = $stats['total_scans'] ?? 0;
        $totalIn        = $stats['total_in'] ?? 0;
        $totalOut       = $stats['total_out'] ?? 0;
        $totalAnomalies = $stats['total_anomalies'] ?? 0;
        $statusVal      = $stats['validation_status'] ?? '-';

        $msg = "📊 *REKAPITULASI PENGAWASAN HP (SIPANDA)*\n";
        $msg .= "🏛️ *{$instName}*\n";
        $msg .= "📍 Pos: {$postName}\n";
        $msg .= "📅 Periode: {$typeName} ({$period})\n\n";

        $msg .= "📈 *Ringkasan Data:*\n";
        $msg .= "• Total Scan : *{$totalScans}*\n";
        $msg .= "• Total Masuk (IN) : *{$totalIn}*\n";
        $msg .= "• Total Keluar (OUT) : *{$totalOut}*\n";
        $msg .= "• Total Anomali : *" . ($totalAnomalies > 0 ? "⚠️ {$totalAnomalies} Kasus" : "Nihil (0)") . "*\n";
        $msg .= "• Status Validasi : *{$statusVal}*\n\n";

        if ($totalAnomalies > 0 && ! empty($reportData['logs'])) {
            $msg .= "⚠️ *Rincian Anomali:*\n";
            $anomalyCount = 0;
            foreach ($reportData['logs'] as $log) {
                if ($log->hasAnomaly() && $anomalyCount < 5) {
                    $empName = $log->employee?->full_name ?? ($log->raw_token ?? 'Token tidak dikenal');
                    $anomType = $log->anomaly_type?->label() ?? 'Anomali';
                    $scanTime = $log->scanned_at ? $log->scanned_at->format('H:i') : '-';
                    $msg .= "- [{$scanTime}] {$empName}: {$anomType}\n";
                    $anomalyCount++;
                }
            }
            if ($totalAnomalies > 5) {
                $rem = $totalAnomalies - 5;
                $msg .= "_...dan {$rem} anomali lainnya._\n";
            }
            $msg .= "\n";
        }

        $printedAt = $reportData['printed_at'] ?? now()->translatedFormat('d/m/Y H:i') . ' ' . Setting::timezoneAbbr();
        $printedBy = $reportData['printed_by'] ?? (auth()->user()?->name ?? 'Sistem Otomatis SIPANDA');

        $msg .= "🕒 Diterbitkan: {$printedAt}\n";
        $msg .= "👤 Oleh: {$printedBy}\n";
        $msg .= "🤖 _Sistem Informasi Pengawasan Handphone (SIPANDA)_";

        return $msg;
    }

    /**
     * Kirim berkas dokumen (PDF, xlsx, dll) ke WhatsApp beserta pesan caption.
     *
     * @param string $message Keterangan/caption pesan
     * @param string $fileBase64 Konten berkas base64
     * @param string $fileName Nama berkas tampilan di WhatsApp
     * @param string $mimetype Tipe MIME berkas
     * @param string|null $overrideTo
     * @return array{success: bool, error?: string}
     */
    public function sendDocument(
        string $message,
        string $fileBase64,
        string $fileName = 'Laporan-SIPANDA.pdf',
        string $mimetype = 'application/pdf',
        ?string $overrideTo = null
    ): array {
        $to = $overrideTo ?? $this->groupId;

        if (empty($to)) {
            return ['success' => false, 'error' => 'ID grup/nomor tujuan belum dikonfigurasi.'];
        }

        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout(30)
                ->post("{$this->nodeUrl}/send", [
                    'to'          => $to,
                    'message'     => $message,
                    'file_base64' => $fileBase64,
                    'file_name'   => $fileName,
                    'mimetype'    => $mimetype,
                ]);

            $data = $response->json();

            if ($response->successful() && ($data['success'] ?? false)) {
                return ['success' => true];
            }

            $error = $data['error'] ?? "HTTP {$response->status()}";
            Log::warning("[WhatsApp] Gagal kirim dokumen: {$error}", ['to' => $to]);

            return ['success' => false, 'error' => $error];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('[WhatsApp] Service tidak terjangkau saat kirim dokumen', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => 'Service WhatsApp tidak terjangkau. Pastikan service sudah berjalan.'];
        } catch (\Throwable $e) {
            Log::error('[WhatsApp] Galat kirim dokumen', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Kirim rekapitulasi ke WhatsApp beserta lampiran dokumen PDF resmi.
     *
     * @param array $reportData Data rekapitulasi dari ReportService
     * @param string|null $pdfBytes Binary data berkas PDF jika sudah dibuat
     * @param string|null $overrideTo
     * @return array{success: bool, error?: string}
     */
    public function sendRecap(array $reportData, ?string $pdfBytes = null, ?string $overrideTo = null): array
    {
        $message = $this->formatRecapMessage($reportData);

        // Jika bytes PDF belum dipasok, buatkan otomatis menggunakan ReportService
        if ($pdfBytes === null) {
            try {
                $reportService = app(ReportService::class);
                $filters = [
                    'type' => $reportData['type'] ?? 'daily',
                    'date_from' => $reportData['date_from'] ?? now()->format('Y-m-d'),
                    'date_to' => $reportData['date_to'] ?? now()->format('Y-m-d'),
                    'employee_id' => $reportData['filter_employee']?->id ?? null,
                    'unit' => $reportData['filter_unit'] ?? null,
                ];
                $pdf = $reportService->generatePdf($filters);
                $pdfBytes = $pdf->output();
            } catch (\Throwable $e) {
                Log::warning('[WhatsApp] Gagal membuat PDF untuk lampiran rekap: ' . $e->getMessage());
            }
        }

        $dateLabel = ($reportData['date_from'] ?? now()->format('Y-m-d'));
        if (!empty($reportData['date_to']) && $reportData['date_to'] !== $dateLabel) {
            $dateLabel .= '_sd_' . $reportData['date_to'];
        }
        $fileName = 'SIPANDA_Rekap_' . $dateLabel . '.pdf';

        if (!empty($pdfBytes)) {
            return $this->sendDocument($message, base64_encode($pdfBytes), $fileName, 'application/pdf', $overrideTo);
        }

        // Fallback kirim pesan teks jika pembuatan PDF terkendala
        return $this->sendRaw($message, $overrideTo);
    }

    /**
     * Format teks pesan pengingat (reminder) validasi untuk Ka.KPLP / Validator.
     */
    public function formatValidatorReminderMessage(array $summaryData): string
    {
        $instName   = $summaryData['institution_name'] ?? Setting::institutionName();
        $postName   = $summaryData['post_name'] ?? Setting::postName();
        $targetDate = $summaryData['date'] ?? now()->format('Y-m-d');
        $dateLabel  = \Carbon\Carbon::parse($targetDate)->translatedFormat('l, d F Y');

        $kakplpName  = $summaryData['kakplp_name'] ?? Setting::kakplpName();
        $kakplpTitle = $summaryData['kakplp_title'] ?? Setting::kakplpTitle();

        $totalScans = $summaryData['total_scans'] ?? 0;
        $totalIn    = $summaryData['total_in'] ?? 0;
        $totalOut   = $summaryData['total_out'] ?? 0;
        $anomalies  = $summaryData['total_anomalies'] ?? 0;

        $appUrl = config('app.url', 'http://127.0.0.1:8000');
        $validationsUrl = rtrim($appUrl, '/') . '/validations';

        return "🔔 *PENGINGAT VALIDASI REKAPITULASI POS P2U*\n"
            . "*SIPANDA — {$instName}*\n\n"
            . "Yth. Bapak/Ibu *{$kakplpName}*\n"
            . "({$kakplpTitle} / Validator Harian)\n\n"
            . "Diberitahukan bahwa rekapitulasi pengawasan lalu lintas handphone pegawai di *{$postName}* untuk:\n"
            . "📅 Hari/Tanggal: *{$dateLabel}*\n"
            . "📊 Status Validasi: *Menunggu Validasi (Belum Disahkan)*\n\n"
            . "📌 *Ringkasan Aktivitas Pos:*\n"
            . "• Total Pemindaian : {$totalScans} kali\n"
            . "• Perangkat Masuk (IN) : {$totalIn}\n"
            . "• Perangkat Keluar (OUT): {$totalOut}\n"
            . "• Anomali / Pelanggaran: {$anomalies} kasus\n\n"
            . "Mohon kesediaan Bapak/Ibu untuk meninjau dan mengesahkan Berita Acara Rekapitulasi Harian melalui aplikasi SIPANDA.\n\n"
            . "🔗 *Tautan Langsung Menu Validasi:*\n"
            . "{$validationsUrl}\n\n"
            . "_Pesan pengingat otomatis diterbitkan oleh Sistem SIPANDA pada pukul " . now()->format('H:i') . " " . Setting::timezoneAbbr() . "._";
    }

    /**
     * Kirim pesan pengingat validasi harian ke WhatsApp Ka.KPLP / Validator.
     *
     * @param array $summaryData
     * @param string|null $overrideTo
     * @return array{success: bool, error?: string}
     */
    public function sendValidatorReminder(array $summaryData, ?string $overrideTo = null): array
    {
        $message = $this->formatValidatorReminderMessage($summaryData);
        $to = $overrideTo ?? Setting::whatsappReminderTarget();
        if (empty($to)) {
            $to = $this->groupId;
        }

        return $this->sendRaw($message, $to);
    }

    /**
     * Hasilkan tautan berbagi langsung ke WhatsApp Web / Mobile.
     */
    public function getShareUrl(string $message): string
    {
        return 'https://api.whatsapp.com/send?text=' . urlencode($message);
    }

    /**
     * Kirim teks bebas ke grup WhatsApp yang dikonfigurasi.
     * Gunakan untuk notifikasi uji coba dari halaman Pengaturan.
     *
     * @param  string      $message
     * @param  string|null $overrideTo Jika null, pakai grup dari Setting
     * @return array{success: bool, error?: string}
     */
    public function sendRaw(string $message, ?string $overrideTo = null): array
    {
        $to = $overrideTo ?? $this->groupId;

        if (empty($to)) {
            return ['success' => false, 'error' => 'ID grup/nomor tujuan belum dikonfigurasi.'];
        }

        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout($this->timeoutSeconds)
                ->post("{$this->nodeUrl}/send", [
                    'to'      => $to,
                    'message' => $message,
                ]);

            $data = $response->json();

            if ($response->successful() && ($data['success'] ?? false)) {
                return ['success' => true];
            }

            $error = $data['error'] ?? "HTTP {$response->status()}";
            Log::warning("[WhatsApp] Gagal kirim pesan: {$error}", ['to' => $to]);

            return ['success' => false, 'error' => $error];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('[WhatsApp] Service tidak terjangkau — pesan diabaikan', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => 'Service WhatsApp tidak terjangkau. Pastikan service sudah berjalan.'];
        } catch (\Throwable $e) {
            Log::error('[WhatsApp] Galat tak terduga', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Cek status koneksi service Node.js.
     *
     * @return array{success: bool, status?: string, has_qr?: bool, error?: string}
     */
    public function checkStatus(): array
    {
        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout($this->timeoutSeconds)
                ->get("{$this->nodeUrl}/status");

            if ($response->successful()) {
                return array_merge(['success' => true], $response->json() ?? []);
            }

            return ['success' => false, 'error' => "HTTP {$response->status()}"];
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return ['success' => false, 'error' => 'Service WhatsApp tidak berjalan atau tidak terjangkau.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Ambil daftar grup yang diikuti akun bot WhatsApp.
     *
     * @return array{success: bool, groups?: array<int, array{id: string, name: string, participants_count: int}>, error?: string}
     */
    public function getGroups(): array
    {
        try {
            $response = Http::withHeaders($this->buildHeaders())
                ->timeout($this->timeoutSeconds)
                ->get("{$this->nodeUrl}/groups");

            if ($response->successful()) {
                return array_merge(['success' => true], $response->json() ?? []);
            }

            $data = $response->json();
            return ['success' => false, 'error' => $data['error'] ?? "HTTP {$response->status()}"];
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return ['success' => false, 'error' => 'Service WhatsApp tidak berjalan atau tidak terjangkau.'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function buildHeaders(): array
    {
        $headers = ['Accept' => 'application/json', 'Content-Type' => 'application/json'];
        if (! empty($this->apiKey)) {
            $headers['X-Api-Key'] = $this->apiKey;
        }
        return $headers;
    }
}
