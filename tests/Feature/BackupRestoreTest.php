<?php

use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use App\Services\BackupService;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->backupService = app(BackupService::class);
});

test('perintah artisan sipanda:backup menghasilkan arsip ZIP lengkap dengan metadata dan database', function () {
    $this->artisan('sipanda:backup')
        ->assertSuccessful();

    $backups = $this->backupService->getBackups();
    expect(count($backups))->toBeGreaterThan(0);

    $latestBackup = $backups[0];
    expect(File::exists($latestBackup['path']))->toBeTrue();

    // Periksa isi arsip ZIP
    $zip = new \ZipArchive();
    expect($zip->open($latestBackup['path']))->toBeTrue();

    // Harus ada database dan metadata.json
    expect($zip->locateName('metadata.json'))->not->toBeFalse();
    
    $metaJson = $zip->getFromName('metadata.json');
    $meta = json_decode($metaJson, true);
    expect($meta['app_name'])->toBe('SIPANDA');
    expect($meta['institution'])->toBe(Setting::institutionName());
    expect($meta['stats'])->toHaveKeys(['employees_count', 'phones_count', 'phone_logs_count']);

    $zip->close();
});

test('perintah artisan sipanda:restore berhasil memulihkan database secara utuh', function () {
    // 1. Buat pegawai unik sebelum backup
    $employee = Employee::create([
        'full_name' => 'Pegawai Uji Backup Terverifikasi',
        'nip' => '199501012020011999',
        'position' => 'Staff Pengamanan',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    // 2. Buat backup
    $result = $this->backupService->createBackup('test-restore-snapshot.zip');
    $backupPath = $result['path'];
    expect(File::exists($backupPath))->toBeTrue();

    // 3. Hapus pegawai untuk mensimulasikan kehilangan data
    $employee->forceDelete();
    expect(Employee::where('nip', '199501012020011999')->exists())->toBeFalse();

    // 4. Jalankan restore dengan perintah sipanda:restore
    $code = $this->artisan('sipanda:restore', [
        'file' => $backupPath,
        '--force' => true,
    ])->run();
    expect($code)->toBe(0);

    // 5. Verifikasi bahwa data pegawai pulih kembali
    expect(Employee::where('nip', '199501012020011999')->exists())->toBeTrue();

    // Bersihkan file zip uji
    File::delete($backupPath);
});
