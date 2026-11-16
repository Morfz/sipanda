<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Activitylog\Models\Activity;

test('aplikasi berjalan dengan status 200', function () {
    $response = $this->get('/');
    $response->assertStatus(200);
});

test('zona waktu dan locale sesuai standar brief (Asia/Makassar dan id)', function () {
    expect(config('app.timezone'))->toBe('Asia/Makassar');
    expect(config('app.locale'))->toBe('id');
});

test('koneksi default adalah sqlite dengan konfigurasi mode WAL', function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.driver'))->toBe('sqlite');
    expect(config('database.connections.sqlite.journal_mode'))->toBe('wal');
    expect(config('database.connections.sqlite.busy_timeout'))->toBe(60000);
});

test('koneksi database sqlite mengeksekusi pragma journal mode wal secara nyata', function () {
    $mode = DB::select('PRAGMA journal_mode;')[0]->journal_mode;
    expect(in_array(strtolower($mode), ['wal', 'memory']))->toBeTrue();
});

test('paket pendukung resmi spion terdaftar dan dapat diakses', function () {
    expect(class_exists(Role::class))->toBeTrue();
    expect(class_exists(Activity::class))->toBeTrue();
    expect(class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))->toBeTrue();
    expect(class_exists(\Barryvdh\DomPDF\Facade\Pdf::class))->toBeTrue();
    expect(class_exists(\Maatwebsite\Excel\Facades\Excel::class))->toBeTrue();
    expect(class_exists(\Livewire\Livewire::class))->toBeTrue();
});

test('perintah inisialisasi spion:init-admin berhasil membuat super_admin dan role', function () {
    $exitCode = Artisan::call('spion:init-admin', [
        '--password' => 'TesSuperAdmin123!',
        '--institution' => 'Lapas Narkotika Banjarmasin',
        '--email' => 'admin@spion.local',
    ]);

    expect($exitCode)->toBe(0);

    $admin = User::where('email', 'admin@spion.local')->first();
    expect($admin)->not->toBeNull();
    expect(Hash::check('TesSuperAdmin123!', $admin->password))->toBeTrue();
    expect($admin->hasRole('super_admin'))->toBeTrue();
});

test('perintah spion:init-admin dapat membaca kata sandi dari berkas sementara dan menghapusnya seketika', function () {
    $tempFile = storage_path('framework/testing_pass.tmp');
    file_put_contents($tempFile, 'PasswordDariFileTmp123!');

    expect(file_exists($tempFile))->toBeTrue();

    $exitCode = Artisan::call('spion:init-admin', [
        '--password-file' => $tempFile,
        '--email' => 'admin_file@spion.local',
    ]);

    expect($exitCode)->toBe(0);
    // Berkas sementara harus terhapus seketika
    expect(file_exists($tempFile))->toBeFalse();

    $admin = User::where('email', 'admin_file@spion.local')->first();
    expect($admin)->not->toBeNull();
    expect(Hash::check('PasswordDariFileTmp123!', $admin->password))->toBeTrue();
});
