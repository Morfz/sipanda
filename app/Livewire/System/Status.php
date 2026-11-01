<?php

namespace App\Livewire\System;

use App\Services\BackupService;
use App\Services\SystemHealthService;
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
                'header' => view('components.header-simple', [
                    'title' => 'Status Sistem & Diagnosa Mandiri (M10)',
                    'subtitle' => 'Pemantauan Kesehatan Basis Data, Cadangan Otomatis, dan Ruang Penyimpanan Server',
                ]),
            ]);
    }
}
