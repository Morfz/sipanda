<?php

namespace App\Services;

use App\Models\Setting;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class SystemHealthService
{
    /**
     * Evaluasi kesehatan basis data (SQLite WAL mode & PRAGMA integrity_check).
     */
    public function getDatabaseHealth(): array
    {
        try {
            $connection = DB::connection();
            $driver = $connection->getDriverName();
            $pdo = $connection->getPdo();

            if (! $pdo) {
                return [
                    'status' => 'critical',
                    'badge' => 'Merah',
                    'title' => 'Koneksi Terputus',
                    'description' => 'Aplikasi tidak dapat terhubung ke basis data utama.',
                    'action' => 'Periksa izin berkas database.sqlite atau mulai ulang layanan SIPANDA.',
                    'details' => [
                        'Driver' => $driver,
                        'Status Koneksi' => 'Gagal',
                    ],
                ];
            }

            if ($driver === 'sqlite') {
                // Periksa journal_mode
                $journalModeRow = DB::select('PRAGMA journal_mode');
                $journalMode = strtolower($journalModeRow[0]->journal_mode ?? 'unknown');

                // Periksa integritas basis data
                $integrityRow = DB::select('PRAGMA integrity_check');
                $integrity = strtolower($integrityRow[0]->integrity_check ?? 'failed');

                $isWal = ($journalMode === 'wal');
                $isHealthy = ($integrity === 'ok');

                if ($isHealthy && $isWal) {
                    return [
                        'status' => 'healthy',
                        'badge' => 'Hijau',
                        'title' => 'Basis Data Prima & Sehat',
                        'description' => 'Basis data SQLite beroperasi normal dengan mode WAL (kinerja tinggi, aman konkurensi, dan konsisten).',
                        'action' => 'Tidak ada tindakan diperlukan. Sistem berjalan optimal.',
                        'details' => [
                            'Mesin Basis Data' => 'SQLite 3 (Mode WAL)',
                            'Pemeriksaan Integritas' => 'Lulus (OK)',
                            'Journal Mode' => strtoupper($journalMode),
                            'Lokasi Berkas' => config('database.connections.sqlite.database'),
                        ],
                    ];
                }

                if ($isHealthy && ! $isWal) {
                    return [
                        'status' => 'warning',
                        'badge' => 'Kuning',
                        'title' => 'Integritas Baik, Mode WAL Non-Aktif',
                        'description' => 'Integritas data baik, namun mode WAL belum aktif. Konkurensi multi-user pos jaga mungkin melambat.',
                        'action' => 'Jalankan skrip Perbaiki SIPANDA untuk mengaktifkan kembali mode WAL.',
                        'details' => [
                            'Mesin Basis Data' => 'SQLite 3',
                            'Pemeriksaan Integritas' => 'Lulus (OK)',
                            'Journal Mode' => strtoupper($journalMode),
                        ],
                    ];
                }

                return [
                    'status' => 'critical',
                    'badge' => 'Merah',
                    'title' => 'Kerusakan Struktur Data Terdeteksi',
                    'description' => 'Pemeriksaan PRAGMA integrity_check menemukan anomali struktur pada berkas basis data.',
                    'action' => 'Segera lakukan pemulihan dari cadangan terakhir melalui menu Restore Cadangan.',
                    'details' => [
                        'Mesin Basis Data' => 'SQLite 3',
                        'Pemeriksaan Integritas' => $integrity,
                        'Journal Mode' => strtoupper($journalMode),
                    ],
                ];
            }

            // Fallback untuk driver selain SQLite (misal MySQL)
            return [
                'status' => 'healthy',
                'badge' => 'Hijau',
                'title' => 'Basis Data Terhubung',
                'description' => "Basis data {$driver} beroperasi dan menerima kueri secara normal.",
                'action' => 'Tidak ada tindakan diperlukan.',
                'details' => [
                    'Driver' => strtoupper($driver),
                    'Koneksi' => 'Aktif',
                ],
            ];
        } catch (Exception $e) {
            return [
                'status' => 'critical',
                'badge' => 'Merah',
                'title' => 'Kegagalan Kritis Basis Data',
                'description' => 'Terjadi kesalahan sistem saat menghubungi basis data: ' . $e->getMessage(),
                'action' => 'Periksa hak akses folder data dan ketersediaan ruang disk.',
                'details' => [
                    'Galat' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * Evaluasi status pencadangan data otomatis.
     */
    public function getBackupHealth(): array
    {
        $lastBackupAt = Setting::lastBackupAt();
        $lastStatus = Setting::lastBackupStatus();
        $lastSize = Setting::lastBackupSize();
        $lastFile = Setting::lastBackupFile();

        // Cari berkas di direktori backups sebagai verifikasi fisik
        $backupDir = storage_path('app/backups');
        $files = File::exists($backupDir) ? File::files($backupDir) : [];

        if (empty($files) && empty($lastBackupAt)) {
            return [
                'status' => 'warning',
                'badge' => 'Kuning',
                'title' => 'Belum Ada Cadangan Data',
                'description' => 'Sistem belum pernah membuat berkas cadangan data SIPANDA.',
                'action' => 'Klik tombol "Buat Cadangan Sekarang" untuk mengamankan data pertama kali.',
                'last_backup_at' => null,
                'last_backup_text' => 'Belum pernah dicadangkan',
                'size_formatted' => '0 B',
                'total_files' => 0,
            ];
        }

        // Tentukan waktu pencadangan terakhir
        $carbonLast = $lastBackupAt ? now()->parse($lastBackupAt) : null;
        if (! $carbonLast && count($files) > 0) {
            // Ambil dari berkas fisik terbaru
            usort($files, fn ($a, $b) => $b->getMTime() <=> $a->getMTime());
            $carbonLast = now()->createFromTimestamp($files[0]->getMTime());
            $lastSize = $files[0]->getSize();
            $lastFile = $files[0]->getFilename();
        }

        $sizeFormatted = $this->formatBytes($lastSize);

        if (! $carbonLast) {
            return [
                'status' => 'warning',
                'badge' => 'Kuning',
                'title' => 'Cadangan Belum Dikonfigurasi',
                'description' => 'Riwayat cadangan tidak ditemukan.',
                'action' => 'Buat cadangan pertama segera.',
                'last_backup_at' => null,
                'last_backup_text' => 'Belum ada',
                'size_formatted' => '0 B',
                'total_files' => count($files),
            ];
        }

        $hoursDiff = $carbonLast->diffInHours(now());

        $tzAbbr = \App\Models\Setting::timezoneAbbr();

        if ($lastStatus === 'failed') {
            return [
                'status' => 'critical',
                'badge' => 'Merah',
                'title' => 'Pencadangan Terakhir Gagal',
                'description' => "Proses pencadangan terakhir mengalami kegagalan pada {$carbonLast->translatedFormat('d F Y, H:i')} {$tzAbbr}.",
                'action' => 'Periksa ruang disk yang tersisa dan jalankan pencadangan manual.',
                'last_backup_at' => $carbonLast->toDateTimeString(),
                'last_backup_text' => $carbonLast->diffForHumans(),
                'size_formatted' => $sizeFormatted,
                'total_files' => count($files),
                'last_file' => $lastFile,
            ];
        }

        if ($hoursDiff <= 24) {
            return [
                'status' => 'healthy',
                'badge' => 'Hijau',
                'title' => 'Cadangan Data Mutakhir',
                'description' => "Cadangan data terakhir berhasil dibuat pada {$carbonLast->translatedFormat('d F Y, H:i')} {$tzAbbr} ({$carbonLast->diffForHumans()}).",
                'action' => "Pencadangan berjalan otomatis setiap hari pukul 02:00 {$tzAbbr}.",
                'last_backup_at' => $carbonLast->toDateTimeString(),
                'last_backup_text' => $carbonLast->diffForHumans(),
                'size_formatted' => $sizeFormatted,
                'total_files' => count($files),
                'last_file' => $lastFile,
            ];
        }

        if ($hoursDiff <= 48) {
            return [
                'status' => 'warning',
                'badge' => 'Kuning',
                'title' => 'Cadangan Perlu Diperbarui (>24 Jam)',
                'description' => "Cadangan terakhir dibuat {$carbonLast->diffForHumans()} ({$carbonLast->translatedFormat('d F Y, H:i')} {$tzAbbr}). Belum ada cadangan hari ini.",
                'action' => 'Klik tombol "Buat Cadangan Sekarang" untuk memastikan data hari ini terlindungi.',
                'last_backup_at' => $carbonLast->toDateTimeString(),
                'last_backup_text' => $carbonLast->diffForHumans(),
                'size_formatted' => $sizeFormatted,
                'total_files' => count($files),
                'last_file' => $lastFile,
            ];
        }

        return [
            'status' => 'critical',
            'badge' => 'Merah',
            'title' => 'Cadangan Kedaluwarsa (>48 Jam)',
            'description' => "Cadangan data terakhir sudah lebih dari 48 jam yang lalu ({$carbonLast->translatedFormat('d F Y, H:i')} {$tzAbbr}). Berisiko kehilangan data.",
            'action' => 'Segera buat cadangan data baru sekarang dan pastikan Task Scheduler server aktif.',
            'last_backup_at' => $carbonLast->toDateTimeString(),
            'last_backup_text' => $carbonLast->diffForHumans(),
            'size_formatted' => $sizeFormatted,
            'total_files' => count($files),
            'last_file' => $lastFile,
        ];
    }

    /**
     * Evaluasi kapasitas ruang penyimpanan disk server.
     */
    public function getDiskHealth(): array
    {
        $basePath = base_path();
        $freeBytes = @disk_free_space($basePath);
        $totalBytes = @disk_total_space($basePath);

        // Jika fungsi disk space tidak didukung lingkungan
        if ($freeBytes === false || $totalBytes === false || $totalBytes <= 0) {
            return [
                'status' => 'healthy',
                'badge' => 'Hijau',
                'title' => 'Penyimpanan Aktif',
                'description' => 'Disk beroperasi normal.',
                'action' => 'Pastikan folder instalasi memiliki ruang yang cukup.',
                'free_formatted' => 'Tidak tersedia',
                'total_formatted' => 'Tidak tersedia',
                'used_percent' => 0,
            ];
        }

        $freeGB = round($freeBytes / (1024 * 1024 * 1024), 2);
        $totalGB = round($totalBytes / (1024 * 1024 * 1024), 2);
        $usedBytes = $totalBytes - $freeBytes;
        $usedPercent = round(($usedBytes / $totalBytes) * 100, 1);

        $freeFormatted = $freeGB >= 1 ? "{$freeGB} GB" : round($freeBytes / (1024 * 1024), 0) . ' MB';
        $totalFormatted = "{$totalGB} GB";

        if ($freeGB >= 2.0) {
            return [
                'status' => 'healthy',
                'badge' => 'Hijau',
                'title' => 'Ruang Disk Sangat Memadai',
                'description' => "Tersedia {$freeFormatted} ruang bebas dari total kapasitas {$totalFormatted} ({$usedPercent}% terpakai).",
                'action' => 'Kapasitas penyimpanan server dalam batas sangat aman.',
                'free_formatted' => $freeFormatted,
                'total_formatted' => $totalFormatted,
                'free_gb' => $freeGB,
                'used_percent' => $usedPercent,
            ];
        }

        if ($freeGB >= 1.0) {
            return [
                'status' => 'warning',
                'badge' => 'Kuning',
                'title' => 'Ruang Disk Mulai Menipis',
                'description' => "Tersisa {$freeFormatted} ruang bebas pada drive server. Kapasitas mendekati batas minimal.",
                'action' => 'Bersihkan berkas sementara, unduh dan pindahkan cadangan lama ke media eksternal.',
                'free_formatted' => $freeFormatted,
                'total_formatted' => $totalFormatted,
                'free_gb' => $freeGB,
                'used_percent' => $usedPercent,
            ];
        }

        return [
            'status' => 'critical',
            'badge' => 'Merah',
            'title' => 'Ruang Disk Hampir Penuh (< 1 GB)',
            'description' => "Kritis: Hanya tersisa {$freeFormatted} ruang bebas! Database SQLite berisiko tidak dapat menulis transaksi baru.",
            'action' => 'Segera kosongkan ruang pada drive server dan pindahkan cadangan lama ke drive lain.',
            'free_formatted' => $freeFormatted,
            'total_formatted' => $totalFormatted,
            'free_gb' => $freeGB,
            'used_percent' => $usedPercent,
        ];
    }

    /**
     * Informasi versi aplikasi, PHP, web server, dan waktu server.
     */
    public function getServerEnvironment(): array
    {
        $appVersion = Setting::get('app_version', '1.0.0');
        $phpVersion = PHP_VERSION;
        $webServer = $_SERVER['SERVER_SOFTWARE'] ?? (PHP_SAPI === 'cli' ? 'Windows Service / CLI' : 'Apache 2.4');
        $now = now();

        return [
            'status' => 'healthy',
            'badge' => 'Hijau',
            'title' => 'Lingkungan Server Normal',
            'app_version' => 'v' . $appVersion,
            'php_version' => 'PHP ' . $phpVersion,
            'web_server' => $webServer,
            'server_time' => $now->translatedFormat('d F Y, H:i:s') . ' ' . \App\Models\Setting::timezoneAbbr(),
            'timezone' => config('app.timezone', 'Asia/Makassar'),
            'os' => PHP_OS_FAMILY . ' (' . php_uname('s') . ' ' . php_uname('r') . ')',
        ];
    }

    /**
     * Tentukan apakah terdapat peringatan kritis untuk ditampilkan di Dashboard utama.
     */
    public function hasCriticalWarnings(): array
    {
        $warnings = [];

        $backupHealth = $this->getBackupHealth();
        if ($backupHealth['status'] === 'critical') {
            $warnings[] = [
                'type' => 'critical',
                'title' => 'Peringatan Cadangan Data',
                'message' => $backupHealth['description'],
                'action_url' => route('system.status'),
                'action_text' => 'Buka Status Sistem & Buat Cadangan',
            ];
        } elseif ($backupHealth['status'] === 'warning') {
            $warnings[] = [
                'type' => 'warning',
                'title' => 'Perhatian Cadangan Data',
                'message' => $backupHealth['description'],
                'action_url' => route('system.status'),
                'action_text' => 'Buat Cadangan Sekarang',
            ];
        }

        $diskHealth = $this->getDiskHealth();
        if ($diskHealth['status'] === 'critical') {
            $warnings[] = [
                'type' => 'critical',
                'title' => 'Peringatan Ruang Disk Kritis',
                'message' => $diskHealth['description'],
                'action_url' => route('system.status'),
                'action_text' => 'Periksa Kapasitas Disk',
            ];
        } elseif ($diskHealth['status'] === 'warning') {
            $warnings[] = [
                'type' => 'warning',
                'title' => 'Ruang Penyimpanan Menipis',
                'message' => $diskHealth['description'],
                'action_url' => route('system.status'),
                'action_text' => 'Periksa Penyimpanan',
            ];
        }

        $dbHealth = $this->getDatabaseHealth();
        if ($dbHealth['status'] === 'critical') {
            $warnings[] = [
                'type' => 'critical',
                'title' => 'Peringatan Basis Data Kritis',
                'message' => $dbHealth['description'],
                'action_url' => route('system.status'),
                'action_text' => 'Tinjau Diagnosa Sistem',
            ];
        }

        return $warnings;
    }

    /**
     * Format byte menjadi format yang ramah pengguna awam.
     */
    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
