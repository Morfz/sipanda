<?php

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleAndUserSeeder;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('peran yang berhak dapat mengakses halaman log, peran pegawai ditolak 403', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $adminSpion = User::where('email', 'operator@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();
    $pimpinan = User::where('email', 'kalapas@spion.local')->first();
    $pegawai = User::factory()->create();
    $pegawai->assignRole('pegawai');

    // Diizinkan: 200 OK
    $this->actingAs($superAdmin)->get(route('logs'))->assertOk();
    $this->actingAs($adminSpion)->get(route('logs'))->assertOk();
    $this->actingAs($p2u)->get(route('logs'))->assertOk();
    $this->actingAs($validator)->get(route('logs'))->assertOk();
    $this->actingAs($pimpinan)->get(route('logs'))->assertOk();

    // Ditolak: 403 Forbidden
    $this->actingAs($pegawai)->get(route('logs'))->assertStatus(403);
});

test('komponen livewire log dapat memfilter data berdasarkan kata kunci, arah, dan anomali', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $emp1 = Employee::create([
        'nip' => '198101012005011001',
        'full_name' => 'Budi Santoso',
        'position' => 'Staf KPLP',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $emp2 = Employee::create([
        'nip' => '198802022010011002',
        'full_name' => 'Citra Lestari',
        'position' => 'Staf Adm Kamtib',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    $phone1 = Phone::create([
        'employee_id' => $emp1->id,
        'brand' => 'Samsung',
        'model' => 'S21',
        'color' => 'Phantom Black',
        'qr_token' => 'SPION-LOG-001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
        'registered_at' => now(),
    ]);

    $phone2 = Phone::create([
        'employee_id' => $emp2->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi 10',
        'color' => 'Biru',
        'qr_token' => 'SPION-LOG-002',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    // Log 1: Masuk normal
    PhoneLog::create([
        'phone_id' => $phone1->id,
        'employee_id' => $emp1->id,
        'raw_token' => $phone1->qr_token,
        'direction' => Direction::IN,
        'scanned_at' => now()->subHours(2),
        'scanned_by' => $admin->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
        'anomaly_type' => null,
    ]);

    // Log 2: Anomali UNKNOWN_QR
    PhoneLog::create([
        'phone_id' => null,
        'employee_id' => null,
        'raw_token' => 'UNKNOWN-QR-CODE-X',
        'direction' => Direction::IN,
        'scanned_at' => now()->subHour(),
        'scanned_by' => $admin->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::FLAGGED,
        'anomaly_type' => AnomalyType::UNKNOWN_QR,
        'notes' => 'Barcode palsu',
    ]);

    // Uji tampil semua data
    Livewire::actingAs($admin)
        ->test(\App\Livewire\Logs\Index::class)
        ->assertSee('Budi Santoso')
        ->assertSee('UNKNOWN-QR-CODE-X')
        // Filter search Budi
        ->set('search', 'Budi')
        ->assertSee('Budi Santoso')
        ->assertDontSee('UNKNOWN-QR-CODE-X')
        // Filter anomaly ANY
        ->set('search', '')
        ->set('anomaly', 'ANY')
        ->assertSee('UNKNOWN-QR-CODE-X')
        ->assertDontSee('Budi Santoso')
        // Filter anomaly NONE
        ->set('anomaly', 'NONE')
        ->assertSee('Budi Santoso')
        ->assertDontSee('UNKNOWN-QR-CODE-X');
});

test('rincian modal log dapat dibuka dan menampilkan detail audit', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $emp = Employee::create([
        'nip' => '198303032008011003',
        'full_name' => 'Eko Prasetyo',
        'position' => 'Komandan Jaga',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Google',
        'model' => 'Pixel 7',
        'color' => 'Snow White',
        'imei' => '359999999999999',
        'qr_token' => 'SPION-DETAIL-001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
        'registered_at' => now(),
    ]);

    $log = PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $emp->id,
        'raw_token' => $phone->qr_token,
        'direction' => Direction::IN,
        'scanned_at' => now(),
        'scanned_by' => $admin->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
        'notes' => 'Pemeriksaan rutin aman',
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Logs\Index::class)
        ->call('showDetails', $log->id)
        ->assertSet('showDetailModal', true)
        ->assertSee('Rincian Catatan Scan P2U')
        ->assertSee('Eko Prasetyo')
        ->assertSee('Pixel 7')
        ->assertSee('359999999999999')
        ->assertSee('Pemeriksaan rutin aman')
        ->call('closeDetailModal')
        ->assertSet('showDetailModal', false);
});

test('ekspor excel log berfungsi dan memanggil excel download', function () {
    Excel::fake();

    Carbon::setTestNow(Carbon::create(2026, 10, 30, 10, 0, 0));

    $admin = User::where('email', 'operator@spion.local')->first();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Logs\Index::class)
        ->call('exportExcel');

    Excel::assertDownloaded('log-scan-hp-20261030-100000.xlsx');

    Carbon::setTestNow();
});

test('log phone_logs bersifat append-only dan tidak memiliki route untuk edit atau delete', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();

    $emp = Employee::create([
        'nip' => '198501012010011009',
        'full_name' => 'Gatot Kaca',
        'position' => 'Staf Binadik',
        'unit' => 'Binadik',
        'is_active' => true,
    ]);

    $log = PhoneLog::create([
        'employee_id' => $emp->id,
        'raw_token' => 'SPION-IMMUTABLE-01',
        'direction' => Direction::IN,
        'scanned_at' => now(),
        'scanned_by' => $superAdmin->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
    ]);

    // Pastikan tidak ada route DELETE /logs/{id}
    $deleteResponse = $this->actingAs($superAdmin)->delete('/logs/' . $log->id);
    expect($deleteResponse->status())->toBeIn([404, 405]);

    // Pastikan tidak ada route PUT /logs/{id}
    $putResponse = $this->actingAs($superAdmin)->put('/logs/' . $log->id, [
        'direction' => 'OUT',
    ]);
    expect($putResponse->status())->toBeIn([404, 405]);

    // Pastikan data di database tetap utuh
    expect(PhoneLog::find($log->id))->not->toBeNull();
});
