<?php

use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\User;
use App\Services\ScanService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }

    $this->petugas = User::factory()->create([
        'name' => 'Petugas P2U QR Test',
        'email' => 'p2u_qr@sipanda.test',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->petugas->assignRole(UserRole::PETUGAS_P2U->value);

    $this->employee = Employee::create([
        'nip' => '198501012010011001',
        'full_name' => 'Budi Santoso',
        'unit' => 'KPLP',
        'position' => 'Staf Pengamanan',
        'is_active' => true,
    ]);
});

test('Phone::generateUniqueToken otomatis menghasilkan token berawalan SIPANDA- secara default', function () {
    $token = Phone::generateUniqueToken();

    expect($token)->toStartWith('SIPANDA-');
    expect(strlen($token))->toBe(24); // 'SIPANDA-' (8) + 16 char random = 24
});

test('Phone::generateUniqueToken menghormati konfigurasi sipanda.qr_prefix jika diubah', function () {
    Config::set('sipanda.qr_prefix', 'CUSTOM-');

    $token = Phone::generateUniqueToken();

    expect($token)->toStartWith('CUSTOM-');
    expect(strlen($token))->toBe(23); // 'CUSTOM-' (7) + 16 char random = 23
});

test('ScanService berhasil memproses token QR baru berawalan SIPANDA-', function () {
    $phone = Phone::create([
        'employee_id' => $this->employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy A54',
        'color' => 'Hitam',
        'qr_token' => 'SIPANDA-' . strtoupper(\Illuminate\Support\Str::random(16)),
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    $scanService = app(ScanService::class);
    $result = $scanService->processScan($phone->qr_token, $this->petugas->id);

    expect($result->success)->toBeTrue();
    expect($result->status)->toBe('SUCCESS');
    expect($result->phone->id)->toBe($phone->id);
    expect($result->direction)->toBe(Direction::IN);
    expect($result->log->inspection_result)->toBe(InspectionResult::OK);
});

test('ScanService kompatibel penuh dengan stiker QR lama berawalan SPION- tanpa cetak ulang', function () {
    $phone = Phone::create([
        'employee_id' => $this->employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 11',
        'color' => 'Biru',
        'qr_token' => 'SPION-' . strtoupper(\Illuminate\Support\Str::random(16)),
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now()->subMonths(3),
    ]);

    $scanService = app(ScanService::class);
    $result = $scanService->processScan($phone->qr_token, $this->petugas->id);

    expect($result->success)->toBeTrue();
    expect($result->status)->toBe('SUCCESS');
    expect($result->phone->id)->toBe($phone->id);
    expect($result->direction)->toBe(Direction::IN);
    expect($result->log->inspection_result)->toBe(InspectionResult::OK);

    // Verifikasi pemindaian keluar setelah jeda waktu (melewati ambang batas anti-double-scan 10 detik)
    $this->travel(15)->seconds();
    $resultOut = $scanService->processScan($phone->qr_token, $this->petugas->id);
    expect($resultOut->success)->toBeTrue();
    expect($resultOut->direction)->toBe(Direction::OUT);
});
