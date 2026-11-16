<?php

namespace App\Livewire\System;

use App\Models\Setting;
use App\Services\BackupService;
use App\Services\SystemHealthService;
use App\Services\WhatsappService;
use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Status extends Component
{
    public array $databaseHealth = [];
    public array $backupHealth = [];
    public array $diskHealth = [];
    public array $serverEnv = [];
    public array $backups = [];
    public ?array $tunnelInfo = null;
    public bool $isCreatingBackup = false;

    /**
     * Inisialisasi komponen dan muat data diagnostik kesehatan sistem.
     */
    public function mount(SystemHealthService $healthService, BackupService $backupService): void
    {
        Gate::authorize('manage-system');
        $this->loadSystemHealth($healthService, $backupService);
    }

    /**
     * Segarkan seluruh status indikator kesehatan sistem.
     */
    public function refreshHealth(SystemHealthService $healthService, BackupService $backupService): void
    {
        Gate::authorize('manage-system');
        $this->loadSystemHealth($healthService, $backupService);
        session()->flash('success', 'Status diagnostik sistem berhasil diperbarui.');
    }

    /**
     * Muat data status sistem dari service.
     */
    protected function loadSystemHealth(SystemHealthService $healthService, BackupService $backupService): void
    {
        $this->databaseHealth = $healthService->getDatabaseHealth();
        $this->backupHealth = $healthService->getBackupHealth();
        $this->diskHealth = $healthService->getDiskHealth();
        $this->serverEnv = $healthService->getServerEnvironment();
        $this->backups = $backupService->getBackups();

        // Muat status Cloudflare Tunnel jika aktif
        $tunnelPath = storage_path('app/tunnel.json');
        if (File::exists($tunnelPath)) {
            $data = json_decode(File::get($tunnelPath), true);
            if (! empty($data['active']) && ! empty($data['public_url'])) {
                $this->tunnelInfo = $data;
            } else {
                $this->tunnelInfo = null;
            }
        } else {
            $this->tunnelInfo = null;
        }
    }

    /**
     * Kirim tautan online Cloudflare Tunnel dan QR Code ke WhatsApp.
     */
    public function sendTunnelToWhatsapp(WhatsappService $whatsappService): void
    {
        Gate::authorize('manage-system');

        if (! $this->tunnelInfo || empty($this->tunnelInfo['public_url'])) {
            session()->flash('error', 'Tidak ada tautan online Cloudflare Tunnel yang aktif saat ini.');
            return;
        }

        $pub = $this->tunnelInfo['public_url'];
        $scan = $this->tunnelInfo['scan_url'] ?? ($pub . '/scan');
        $qrUrl = $this->tunnelInfo['qr_url'] ?? ('https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=' . urlencode($pub));

        $msg = "🌐 *LINK AKSES ONLINE SIPANDA*\n";
        $msg .= "🏛️ *" . Setting::institutionName() . "*\n\n";
        $msg .= "Berikut tautan resmi akses online SIPANDA (via Cloudflare Tunnel):\n\n";
        $msg .= "📍 *Layar Scan Barcode Pos P2U:*\n{$scan}\n\n";
        $msg .= "📊 *Dashboard & Validasi Ka. KPLP / Admin:*\n{$pub}\n\n";
        $msg .= "📱 *QR Code Akses Cepat:*\n{$qrUrl}\n\n";
        $msg .= "🕒 Diterbitkan: " . now()->translatedFormat('d/m/Y H:i:s') . " " . Setting::timezoneAbbr() . "\n";
        $msg .= "_Akses aman tanpa kabel LAN / IP publik._";

        $res = $whatsappService->sendRaw($msg);

        if ($res['success'] ?? false) {
            session()->flash('success', 'Tautan akses online & QR Code berhasil dikirim ke WhatsApp!');
        } else {
            $err = $res['error'] ?? 'Layanan WhatsApp belum terhubung.';
            session()->flash('error', "Gagal kirim ke WhatsApp: {$err}");
        }
    }

    /**
     * Buat cadangan data secara manual (Role: super_admin).
     */
    public function triggerBackup(BackupService $backupService, SystemHealthService $healthService): void
    {
        Gate::authorize('manage-system');
        if (! auth()->user()->hasRole('super_admin')) {
            session()->flash('error', 'Hanya Super Admin yang berwenang memicu pencadangan data manual.');
            return;
        }

        try {
            $result = $backupService->createBackup();
            $this->loadSystemHealth($healthService, $backupService);

            session()->flash('success', "Cadangan data berhasil dibuat: {$result['filename']} ({$result['size_formatted']}).");
        } catch (Exception $e) {
            session()->flash('error', 'Gagal membuat cadangan data: ' . $e->getMessage());
        }
    }

    /**
     * Unduh berkas cadangan data ZIP yang dipilih.
     */
    public function downloadBackup(string $filename, BackupService $backupService): BinaryFileResponse
    {
        Gate::authorize('manage-system');
        $backups = $backupService->getBackups();
        $target = null;

        foreach ($backups as $b) {
            if ($b['filename'] === $filename) {
                $target = $b['path'];
                break;
            }
        }

        if (! $target || ! File::exists($target)) {
            session()->flash('error', 'Berkas cadangan tidak ditemukan di server.');
            return response()->download('');
        }

        return response()->download($target, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Buat dan langsung unduh berkas arsip diagnosa mandiri yang aman/teranonimkan (M10).
     */
    public function downloadDiagnostic(BackupService $backupService): BinaryFileResponse
    {
        Gate::authorize('manage-system');
        try {
            $zipPath = $backupService->createDiagnosticZip();
            $filename = basename($zipPath);

            return response()->download($zipPath, $filename, [
                'Content-Type' => 'application/zip',
            ])->deleteFileAfterSend(false);
        } catch (Exception $e) {
            session()->flash('error', 'Gagal menghasilkan berkas diagnosa: ' . $e->getMessage());
            return response()->download('');
        }
    }

    /**
     * Render antarmuka Status Sistem & Diagnosa.
     */
    public function render()
    {
        return view('livewire.system.status')
            ->layout('layouts.app', [
                'title' => 'Status Sistem & Diagnosa Mandiri (M10)',
                'subtitle' => 'Pemantauan Kesehatan Basis Data, Cadangan Otomatis, dan Ruang Penyimpanan Server',
            ]);
    }
}
