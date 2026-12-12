<?php

use App\Models\Employee;
use App\Services\BackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(Tests\TestCase::class);

test('backup dan restore file SQLite WAL menjaga foto private pegawai dan membersihkan file WAL', function () {
    $tempDb = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sipanda_wal_test_' . uniqid() . '.sqlite';
    $originalDb = config('database.connections.sqlite.database');
    $testPhotoRel = 'employees/photos/test-wal-photo-' . uniqid() . '.png';
    $backupPath = null;

    try {
        touch($tempDb);
        config(['database.connections.sqlite.database' => $tempDb]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        DB::statement('PRAGMA journal_mode=WAL;');
        Artisan::call('migrate', ['--force' => true]);

        $employee = Employee::create([
            'full_name' => 'Pegawai Foto WAL',
            'nip' => '199002022022011888',
            'position' => 'Staff',
            'unit' => 'Kamrib',
            'photo_path' => $testPhotoRel,
            'is_active' => true,
        ]);

        Storage::disk('private')->put($testPhotoRel, 'PNGDATA-TEST');

        $backupResult = app(BackupService::class)->createBackup('test-wal-photo.zip');
        $backupPath = $backupResult['path'];

        // Simulasikan perubahan pasca-backup yang hidup di SQLite WAL & hapus foto private
        $employee->forceDelete();
        Employee::create([
            'full_name' => 'Pegawai Pasca Backup WAL',
            'nip' => '199002022022011999',
            'position' => 'Staff',
            'unit' => 'Kamrib',
            'is_active' => true,
        ]);
        Storage::disk('private')->delete($testPhotoRel);

        app(BackupService::class)->restoreBackup($backupPath);

        expect(Employee::where('nip', '199002022022011888')->exists())->toBeTrue()
            ->and(Employee::where('nip', '199002022022011999')->exists())->toBeFalse()
            ->and(Storage::disk('private')->get($testPhotoRel))->toBe('PNGDATA-TEST');

        foreach (glob($tempDb . '.bak-before-restore-*') ?: [] as $bakFile) {
            @unlink($bakFile);
        }
    } finally {
        DB::disconnect('sqlite');
        config(['database.connections.sqlite.database' => $originalDb]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Storage::disk('private')->delete($testPhotoRel);
        if ($backupPath && File::exists($backupPath)) {
            File::delete($backupPath);
        }
        @unlink($tempDb);
        @unlink($tempDb . '-wal');
        @unlink($tempDb . '-shm');
    }
});
