<?php

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Activitylog\Models\Activity;

test('aplikasi berjalan dengan status 200', function () {
    $response = $this->get('/');
    $response->assertStatus(200);
});

test('zona waktu dan locale sesuai standar brief (Asia/Jakarta dan id)', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
    expect(config('app.locale'))->toBe('id');
});

test('koneksi default adalah sqlite dengan konfigurasi mode WAL', function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.driver'))->toBe('sqlite');
    expect(config('database.connections.sqlite.journal_mode'))->toBe('wal');
    expect(config('database.connections.sqlite.busy_timeout'))->toBe(60000);
});

test('paket pendukung resmi spion terdaftar dan dapat diakses', function () {
    expect(class_exists(Role::class))->toBeTrue();
    expect(class_exists(Activity::class))->toBeTrue();
    expect(class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))->toBeTrue();
    expect(class_exists(\Barryvdh\DomPDF\Facade\Pdf::class))->toBeTrue();
    expect(class_exists(\Maatwebsite\Excel\Facades\Excel::class))->toBeTrue();
    expect(class_exists(\Livewire\Livewire::class))->toBeTrue();
});
