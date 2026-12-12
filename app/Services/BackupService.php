<?php

namespace App\Services;

use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Setting;
use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use ZipArchive;

class BackupService
{
    private const ALLOWED_ASSET_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'pdf', 'json', 'txt'];

    protected string $backupDir;
    protected string $diagnosticDir;

    public function __construct()
    {
        $this->backupDir = storage_path('app/backups');
        $this->diagnosticDir = storage_path('app/diagnostics');

        if (! File::exists($this->backupDir)) {
            File::makeDirectory($this->backupDir, 0755, true);
        }

        if (! File::exists($this->diagnosticDir)) {
            File::makeDirectory($this->diagnosticDir, 0755, true);
        }
    }

    /**
     * Buat berkas cadangan data SIPANDA (basis data + berkas publik + metadata).
     */
    public function createBackup(?string $customName = null): array
    {
        $timestamp = now()->format('Y-m-d_His');
        $filename = $customName ?: "sipanda-backup-{$timestamp}.zip";
        $zipPath = $this->backupDir . DIRECTORY_SEPARATOR . $filename;

        $tempFolder = storage_path('app/backup-temp-' . uniqid());
        File::makeDirectory($tempFolder, 0755, true);

        try {
            $dbDriver = DB::connection()->getDriverName();
            $dbTempFile = null;

            if ($dbDriver !== 'sqlite') {
                throw new Exception("Hanya basis data SQLite yang didukung untuk pencadangan.");
            }

            $dbTempFile = $tempFolder . DIRECTORY_SEPARATOR . 'database.sqlite';
            $escapedPath = $this->escapeSqlitePath($dbTempFile);

            $vacuumSuccess = false;
            try {
                DB::statement("VACUUM INTO '{$escapedPath}'");
                $vacuumSuccess = true;
            } catch (\Throwable $e) {
                $vacuumSuccess = false;
            }

            $currentDb = config('database.connections.sqlite.database');
            if (! $vacuumSuccess || ! File::exists($dbTempFile)) {
                if ($currentDb !== ':memory:') {
                    // Coba checkpoint WAL penuh lalu ulangi VACUUM INTO agar snapshot konsisten
                    try {
                        DB::statement('PRAGMA wal_checkpoint(TRUNCATE);');
                        DB::statement("VACUUM INTO '{$escapedPath}'");
                        $vacuumSuccess = File::exists($dbTempFile);
                    } catch (\Throwable $e) {
                        throw new Exception("Gagal membuat snapshot konsisten basis data SQLite WAL: " . $e->getMessage(), 0, $e);
                    }

                    if (! $vacuumSuccess) {
                        throw new Exception("Gagal membuat snapshot konsisten basis data SQLite WAL.");
                    }
                } else {
                    // Fallback khusus pengujian in-memory SQLite di dalam transaksi Pest/PHPUnit
                    $destPdo = new PDO('sqlite:' . $dbTempFile);
                    $destPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    $tables = DB::select("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%';");
                    foreach ($tables as $t) {
                        if (! empty($t->sql)) {
                            $destPdo->exec($t->sql);
                            foreach (DB::table($t->name)->get() as $row) {
                                $data = (array) $row;
                                if (! empty($data)) {
                                    $cols = implode('", "', array_keys($data));
                                    $placeholders = implode(', ', array_fill(0, count($data), '?'));
                                    $stmt = $destPdo->prepare("INSERT INTO \"{$t->name}\" (\"{$cols}\") VALUES ({$placeholders})");
                                    $stmt->execute(array_values($data));
                                }
                            }
                        }
                    }
                    $destPdo = null;
                }
            }

            // Buat metadata cadangan
            $metadata = [
                'app_name' => 'SIPANDA',
                'app_version' => Setting::get('app_version', '1.0.0'),
                'institution' => Setting::institutionName(),
                'created_at' => now()->toIso8601String(),
                'created_by' => auth()->user()?->name ?? 'System Task Scheduler',
                'database_driver' => $dbDriver,
                'database_sha256' => File::exists($dbTempFile) ? hash_file('sha256', $dbTempFile) : null,
                'stats' => [
                    'employees_count' => Employee::count(),
                    'phones_count' => Phone::count(),
                    'phone_logs_count' => PhoneLog::count(),
                    'validations_count' => DailyValidation::count(),
                ],
            ];

            $metaFile = $tempFolder . DIRECTORY_SEPARATOR . 'metadata.json';
            File::put($metaFile, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            // Buat berkas arsip ZIP
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new Exception("Gagal membuat berkas arsip ZIP cadangan pada {$zipPath}");
            }

            // Tambahkan database dan metadata ke root ZIP
            if (File::exists($dbTempFile)) {
                $zip->addFile($dbTempFile, basename($dbTempFile));
            }
            if (File::exists($metaFile)) {
                $zip->addFile($metaFile, 'metadata.json');
            }

            // Tambahkan berkas foto/lampiran publik & privat (foto pegawai), lewati file temp & ekstensi tak diizinkan
            $this->addAssetDirectoryToZip($zip, storage_path('app/public'), 'storage');
            $this->addAssetDirectoryToZip($zip, storage_path('app/private'), 'private');

            $zip->close();

            // Bersihkan direktori sementara
            File::deleteDirectory($tempFolder);

            $fileSize = File::size($zipPath);

            // Simpan status pencadangan pada tabel settings
            Setting::set('last_backup_at', now()->toDateTimeString(), 'Waktu pencadangan data terakhir');
            Setting::set('last_backup_status', 'success', 'Status pencadangan terakhir');
            Setting::set('last_backup_size', (string) $fileSize, 'Ukuran berkas cadangan terakhir dalam byte');
            Setting::set('last_backup_file', $filename, 'Nama berkas cadangan terakhir');
            Cache::forget('sipanda.critical_warnings');

            // Catat log aktivitas sistem
            activity('system')
                ->causedBy(auth()->user())
                ->withProperties([
                    'filename' => $filename,
                    'size' => $fileSize,
                    'driver' => $dbDriver,
                ])
                ->log("Cadangan data SIPANDA berhasil dibuat: {$filename} (" . static::formatBytes($fileSize) . ')');

            // Terapkan retensi: hapus cadangan lama melebihi 10 berkas terakhir
            $this->enforceRetention(10);

            return [
                'status' => 'success',
                'filename' => $filename,
                'path' => $zipPath,
                'size' => $fileSize,
                'size_formatted' => static::formatBytes($fileSize),
                'created_at' => now()->toDateTimeString(),
            ];
        } catch (Exception $e) {
            // Bersihkan folder temp jika gagal
            if (File::exists($tempFolder)) {
                File::deleteDirectory($tempFolder);
            }

            // Catat status gagal
            Setting::set('last_backup_status', 'failed', 'Status pencadangan terakhir');

            activity('system')
                ->causedBy(auth()->user())
                ->withProperties(['error' => $e->getMessage()])
                ->log("Kegagalan pembuatan cadangan data SIPANDA: " . $e->getMessage());

            throw $e;
        }
    }

    /**
     * Dapatkan daftar seluruh berkas cadangan data yang tersimpan.
     */
    public function getBackups(): array
    {
        if (! File::exists($this->backupDir)) {
            return [];
        }

        $files = File::files($this->backupDir);
        $backups = [];

        foreach ($files as $file) {
            if ($file->getExtension() === 'zip') {
                $backups[] = [
                    'filename' => $file->getFilename(),
                    'path' => $file->getRealPath(),
                    'size' => $file->getSize(),
                    'size_formatted' => static::formatBytes($file->getSize()),
                    'created_at' => now()->createFromTimestamp($file->getMTime())->translatedFormat('d F Y, H:i:s') . ' ' . Setting::timezoneAbbr(),
                    'timestamp' => $file->getMTime(),
                ];
            }
        }

        // Urutkan dari yang terbaru
        usort($backups, fn ($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return $backups;
    }

    /**
     * Pulihkan basis data dari berkas cadangan ZIP.
     */
    public function restoreBackup(string $zipPath): array
    {
        if (! File::exists($zipPath)) {
            throw new Exception("Berkas cadangan tidak ditemukan pada {$zipPath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new Exception("Berkas arsip cadangan rusak atau tidak dapat dibuka.");
        }

        $tempRestore = storage_path('app/restore-temp-' . uniqid());
        File::makeDirectory($tempRestore, 0755, true);

        try {
            $this->extractSafeBackupZip($zip, $tempRestore);
            $zip->close();

            $extractedDb = $tempRestore . DIRECTORY_SEPARATOR . 'database.sqlite';

            if (! File::exists($extractedDb)) {
                throw new Exception("Berkas cadangan tidak memuat database yang valid (database.sqlite tidak ditemukan).");
            }

            // Periksa integritas database cadangan terlebih dahulu
            $testPdo = new PDO('sqlite:' . $extractedDb);
            $testPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $result = $testPdo->query('PRAGMA integrity_check')->fetchColumn();
            $testPdo = null;

            if (strtolower((string) $result) !== 'ok') {
                throw new Exception("Berkas basis data dalam cadangan gagal uji integritas PRAGMA (status: {$result}). Pemulihan dibatalkan.");
            }

            $currentDb = config('database.connections.sqlite.database');

            if ($currentDb === ':memory:') {
                // Dalam lingkungan pengujian in-memory SQLite, pulihkan data lewat ATTACH DATABASE
                $cleanExtractPath = $this->escapeSqlitePath($extractedDb);

                try {
                    DB::statement('DETACH DATABASE backup_source;');
                } catch (\Throwable) {
                }

                DB::statement('PRAGMA foreign_keys = OFF;');
                DB::statement("ATTACH DATABASE '{$cleanExtractPath}' AS backup_source;");

                $tables = DB::select("SELECT name FROM backup_source.sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%';");
                foreach ($tables as $t) {
                    $tblName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $t->name);
                    if (empty($tblName)) {
                        continue;
                    }
                    try {
                        DB::statement("DELETE FROM \"{$tblName}\";");
                        DB::statement("INSERT INTO \"{$tblName}\" SELECT * FROM backup_source.\"{$tblName}\";");
                    } catch (\Throwable) {
                    }
                }
                try {
                    DB::statement('DETACH DATABASE backup_source;');
                } catch (\Throwable) {
                }
                DB::statement('PRAGMA foreign_keys = ON;');
            } else {
                // Sinkronkan WAL sebelum membuat salinan pengaman agar transaksi terbaru tidak hilang
                try {
                    DB::statement('PRAGMA wal_checkpoint(TRUNCATE);');
                } catch (\Throwable) {
                }

                if (File::exists($currentDb)) {
                    File::copy($currentDb, $currentDb . '.bak-before-restore-' . now()->format('Y-m-d_His'));
                }

                DB::disconnect();
                File::delete([$currentDb . '-wal', $currentDb . '-shm']);
                if (File::exists($currentDb . '-wal') || File::exists($currentDb . '-shm')) {
                    throw new Exception('Berkas SQLite WAL/SHM masih dikunci oleh proses lain. Hentikan web server terlebih dahulu sebelum memulihkan cadangan.');
                }

                $restoringPath = $currentDb . '.restoring';
                File::copy($extractedDb, $restoringPath);
                File::move($restoringPath, $currentDb);
                DB::reconnect();
                DB::statement('PRAGMA journal_mode=WAL;');
                DB::statement('PRAGMA synchronous=NORMAL;');
            }

            // Pulihkan berkas foto/lampiran publik dan privat jika ada dalam zip
            $extractedStorage = $tempRestore . DIRECTORY_SEPARATOR . 'storage';
            if (File::isDirectory($extractedStorage)) {
                File::copyDirectory($extractedStorage, storage_path('app/public'));
            }

            $extractedPrivate = $tempRestore . DIRECTORY_SEPARATOR . 'private';
            if (File::isDirectory($extractedPrivate)) {
                File::copyDirectory($extractedPrivate, storage_path('app/private'));
            }

            // Bersihkan direktori sementara
            File::deleteDirectory($tempRestore);

            $backupName = basename($zipPath);

            Cache::forget('sipanda.critical_warnings');

            // Catat log aktivitas pemulihan
            activity('system')
                ->causedBy(auth()->user())
                ->withProperties(['backup_restored' => $backupName])
                ->log("Basis data SIPANDA berhasil dipulihkan dari cadangan: {$backupName}");

            return [
                'status' => 'success',
                'message' => 'Basis data dan berkas SIPANDA berhasil dipulihkan secara utuh.',
                'backup_name' => $backupName,
            ];
        } catch (Exception $e) {
            if (File::exists($tempRestore)) {
                File::deleteDirectory($tempRestore);
            }

            activity('system')
                ->causedBy(auth()->user())
                ->withProperties(['error' => $e->getMessage()])
                ->log("Kegagalan pemulihan cadangan data SIPANDA: " . $e->getMessage());

            throw $e;
        }
    }

    /**
     * Buat berkas ZIP diagnosa mandiri yang disanitasi (M10).
     * Sesuai UU PDP No. 27/2022: TIDAK MEMUAT data pegawai, nomor HP, kata sandi, token QR, atau .env.
     */
    public function createDiagnosticZip(): string
    {
        $timestamp = now()->format('Y-m-d_His');
        $zipFilename = "diagnosa-SIPANDA-{$timestamp}.zip";
        $zipPath = $this->diagnosticDir . DIRECTORY_SEPARATOR . $zipFilename;

        $tempFolder = storage_path('app/diag-temp-' . uniqid());
        File::makeDirectory($tempFolder, 0755, true);

        try {
            // 1. Informasi Sistem (system-info.txt)
            $dbDriver = DB::connection()->getDriverName();
            $walStatus = 'Non-Aktif';
            $integrityStatus = 'Unknown';

            if ($dbDriver === 'sqlite') {
                try {
                    $walStatus = DB::select('PRAGMA journal_mode')[0]->journal_mode ?? 'unknown';
                    $integrityStatus = DB::select('PRAGMA integrity_check')[0]->integrity_check ?? 'failed';
                } catch (Exception) {
                    $walStatus = 'Error reading';
                }
            }

            $diskFree = @disk_free_space(base_path());
            $diskTotal = @disk_total_space(base_path());
            $diskInfo = ($diskFree !== false && $diskTotal !== false)
                ? static::formatBytes($diskFree) . ' bebas dari ' . static::formatBytes($diskTotal)
                : 'Informasi disk tidak tersedia';

            $systemInfoContent = implode("\n", [
                "===========================================================",
                " LAPORAN DIAGNOSA MANDIRI SISTEM SIPANDA (M10)",
                " " . Setting::institutionName(),
                " Waktu Pembuatan: " . now()->translatedFormat('l, d F Y H:i:s') . ' ' . Setting::timezoneAbbr(),
                "===========================================================",
                "",
                "[1. IDENTITAS & LINGKUNGAN APLIKASI]",
                "Versi SIPANDA     : " . Setting::get('app_version', '1.0.0'),
                "Versi PHP         : " . PHP_VERSION . ' (' . PHP_SAPI . ')',
                "Sistem Operasi    : " . PHP_OS_FAMILY . ' (' . php_uname('s') . ' ' . php_uname('r') . ')',
                "Web Server        : " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Windows Service / Apache 2.4'),
                "Zona Waktu        : " . config('app.timezone', 'Asia/Makassar'),
                "Waktu Server      : " . now()->toIso8601String(),
                "",
                "[2. KESEHATAN BASIS DATA]",
                "Mesin Basis Data  : " . strtoupper($dbDriver),
                "SQLite WAL Mode   : " . strtoupper($walStatus),
                "Integritas Data   : " . strtoupper($integrityStatus),
                "",
                "[3. PENYIMPANAN & CADANGAN]",
                "Ruang Bebas Disk  : " . $diskInfo,
                "Cadangan Terakhir : " . (Setting::lastBackupAt() ?: 'Belum pernah dibuat'),
                "Status Cadangan   : " . strtoupper(Setting::lastBackupStatus()),
                "Ukuran Cadangan   : " . static::formatBytes(Setting::lastBackupSize()),
                "",
                "[4. AGREGASI STATISTIK (TANPA DATA PRIBADI)]",
                "Total Pegawai Terdaftar : " . Employee::count(),
                "Total HP Terdaftar      : " . Phone::count(),
                "Total Riwayat Scan Log  : " . PhoneLog::count(),
                "Total Validasi Keamanan : " . DailyValidation::count(),
                "",
                "[5. CATATAN PRIVASI & KEAMANAN]",
                "Berkas ini dienkapsulasi secara aman sesuai UU No. 27 Tahun 2022 (PDP).",
                "TIDAK MEMUAT data nama pegawai, NIP, nomor telepon, foto, token barcode, maupun kata sandi.",
                "===========================================================",
            ]);

            File::put($tempFolder . DIRECTORY_SEPARATOR . 'system-info.txt', $systemInfoContent);

            // Fungsi helper sanitasi log komprehensif (UU PDP No. 27 Tahun 2022)
            $sanitizeLogLine = function (string $line): string {
                // 1. Format URL / query string / key=value
                $line = preg_replace('/(password|token|secret|key|authorization)=([^\s&]+)/i', '$1=***DISANITASI***', $line);
                $line = preg_replace('/(APP_KEY)=([^\s&]+)/i', '$1=base64:***DISANITASI***', $line);

                // 2. Format JSON ("key": "value" atau 'key': 'value')
                $line = preg_replace('/"(password|token|secret|key|authorization)"\s*:\s*"[^"]*"/i', '"$1": "***DISANITASI***"', $line);
                $line = preg_replace('/"(APP_KEY)"\s*:\s*"[^"]*"/i', '"$1": "base64:***DISANITASI***"', $line);

                // 3. Format Array PHP ('key' => 'value' atau "key" => "value")
                $line = preg_replace('/([\'"])(password|token|secret|key|authorization)\1\s*=>\s*([\'"])[^\3]*?\3/i', '\'$2\' => \'***DISANITASI***\'', $line);

                // 4. Format Authorization Bearer header
                $line = preg_replace('/Bearer\s+[A-Za-z0-9_\.\-\|]+/i', 'Bearer ***DISANITASI***', $line);

                return $line;
            };

            // 2. Berkas Log Kesalahan Terfilter (laravel.log sanitasi)
            $laravelLog = storage_path('logs/laravel.log');
            if (File::exists($laravelLog)) {
                $lines = file($laravelLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $lastLines = array_slice($lines, -400); // 400 baris terakhir

                // Sanitasi kata sandi, token, dan kunci rahasia
                $sanitized = array_map($sanitizeLogLine, $lastLines);

                File::put($tempFolder . DIRECTORY_SEPARATOR . 'laravel-error.log', implode("\n", $sanitized));
            }

            // 3. Salin service.log jika ada (dengan sanitasi)
            $serviceLog = base_path('deploy/windows/service.log');
            if (File::exists($serviceLog)) {
                $serviceLines = array_slice(file($serviceLog, FILE_IGNORE_NEW_LINES), -200);
                $sanitizedService = array_map($sanitizeLogLine, $serviceLines);
                File::put($tempFolder . DIRECTORY_SEPARATOR . 'service.log', implode("\n", $sanitizedService));
            }

            // Bungkus ke dalam ZIP arsip
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new Exception("Gagal membuat arsip ZIP diagnosa.");
            }

            $diagFiles = File::files($tempFolder);
            foreach ($diagFiles as $f) {
                $zip->addFile($f->getRealPath(), $f->getFilename());
            }

            $zip->close();
            File::deleteDirectory($tempFolder);

            activity('system')
                ->causedBy(auth()->user())
                ->log("Berkas diagnosa sistem SIPANDA diunduh/dibuat: {$zipFilename}");

            return $zipPath;
        } catch (Exception $e) {
            if (File::exists($tempFolder)) {
                File::deleteDirectory($tempFolder);
            }
            throw $e;
        }
    }

    /**
     * Hapus berkas cadangan lama bila melebihi batas jumlah retensi.
     */
    protected function enforceRetention(int $keepCount = 10): void
    {
        $backups = $this->getBackups();
        if (count($backups) > $keepCount) {
            $toDelete = array_slice($backups, $keepCount);
            foreach ($toDelete as $item) {
                if (File::exists($item['path'])) {
                    File::delete($item['path']);
                }
            }
        }
    }

    /**
     * Tambahkan aset publik/privat yang aman ke ZIP cadangan.
     */
    private function addAssetDirectoryToZip(ZipArchive $zip, string $sourceDir, string $zipPrefix): void
    {
        if (! File::isDirectory($sourceDir)) {
            return;
        }

        foreach (File::allFiles($sourceDir) as $file) {
            $relPath = str_replace('\\', '/', $file->getRelativePathname());
            if (preg_match('/^(livewire-tmp|(backup|restore|diag)-temp-)\//', $relPath)) {
                continue;
            }
            $ext = strtolower($file->getExtension());
            if (! in_array($ext, self::ALLOWED_ASSET_EXTENSIONS, true)) {
                continue;
            }
            $zip->addFile($file->getRealPath(), $zipPrefix . '/' . $relPath);
        }
    }

    /**
     * Ekstrak arsip cadangan secara aman (cegah Zip Slip & berkas berbahaya).
     */
    private function extractSafeBackupZip(ZipArchive $zip, string $destDir): void
    {
        $realDest = realpath($destDir);
        if ($realDest === false) {
            throw new Exception('Direktori tujuan pemulihan tidak valid.');
        }

        $allowedExtensions = self::ALLOWED_ASSET_EXTENSIONS;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $rawName = (string) $zip->getNameIndex($i);
            $normalized = str_replace('\\', '/', $rawName);

            if ($normalized === '' || str_ends_with($normalized, '/')) {
                continue;
            }

            if (str_starts_with($normalized, '/') || str_contains($normalized, ':')) {
                throw new Exception("Entri ZIP tidak aman ditolak: {$rawName}");
            }

            $segments = explode('/', $normalized);
            foreach ($segments as $seg) {
                if ($seg === '' || $seg === '.' || $seg === '..') {
                    throw new Exception("Entri ZIP dengan jalur traversal ditolak: {$rawName}");
                }
            }

            $isRootMeta = in_array($normalized, ['database.sqlite', 'metadata.json'], true);
            $isAsset = count($segments) >= 2 && in_array($segments[0], ['storage', 'private'], true);

            if (! $isRootMeta && ! $isAsset) {
                throw new Exception("Entri ZIP tidak diizinkan ditolak: {$rawName}");
            }

            if ($isAsset) {
                $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
                if (! in_array($ext, $allowedExtensions, true)) {
                    throw new Exception("Ekstensi berkas cadangan tidak diizinkan ditolak: {$rawName}");
                }
            }

            $targetPath = $realDest . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
            $parentDir = dirname($targetPath);
            if (! File::isDirectory($parentDir)) {
                File::makeDirectory($parentDir, 0755, true);
            }

            $realParent = realpath($parentDir);
            if ($realParent === false || ! str_starts_with($realParent . DIRECTORY_SEPARATOR, $realDest . DIRECTORY_SEPARATOR)) {
                throw new Exception("Jalur ekstrak di luar direktori target ditolak: {$rawName}");
            }

            $stream = $zip->getStream($rawName);
            if ($stream === false) {
                throw new Exception("Gagal membaca entri arsip cadangan: {$rawName}");
            }

            $out = fopen($targetPath, 'wb');
            if ($out === false) {
                fclose($stream);
                throw new Exception("Gagal menulis berkas pemulihan: {$normalized}");
            }

            try {
                stream_copy_to_stream($stream, $out);
            } finally {
                fclose($stream);
                fclose($out);
            }
        }
    }

    private function escapeSqlitePath(string $path): string
    {
        return str_replace("'", "''", str_replace('\\', '/', $path));
    }

    /**
     * Format byte menjadi format yang terbaca manusia.
     */
    public static function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
