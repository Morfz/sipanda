<?php

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Enums\ValidationStatus;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Services\ScanService;
use Carbon\Carbon;
use Database\Seeders\RoleAndUserSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('[B1-01] app.js tidak lagi mengimpor atau memulai Alpine manual', function () {
    $appJsContent = file_get_contents(resource_path('js/app.js'));

    expect($appJsContent)->not->toContain("import Alpine from 'alpinejs'")
        ->and($appJsContent)->not->toContain('window.Alpine = Alpine')
        ->and($appJsContent)->not->toContain('Alpine.start()')
        ->and($appJsContent)->toContain("document.addEventListener('alpine:init'")
        ->and($appJsContent)->toContain('sipandaDashboardCharts');
});

test('[B1-02] token valid + Enter memunculkan detail pegawai dan HP di layar scan', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'full_name' => 'Bambang Triyono, S.H.',
        'nip' => '198205122005011003',
        'position' => 'Staf Keamanan',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $validToken = 'SPION-ABCDEF0123456789';
    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S23',
        'color' => 'Phantom Black',
        'qr_token' => $validToken,
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->call('submitScan', rawToken: $validToken)
        ->assertSet('screenState', 'SUCCESS')
        ->assertSee('Bambang Triyono, S.H.')
        ->assertSee('198205122005011003')
        ->assertSee('Staf Keamanan')
        ->assertSee('Samsung Galaxy S23')
        ->assertSee('Phantom Black')
        ->assertSee('MASUK')
        ->assertSee('Pemindaian Berhasil: MASUK')
        ->assertSee('bg-emerald-600');
});

test('[B1-03] token tidak dikenal memunculkan panel merah anomali UNKNOWN_QR', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $unknownToken = 'SPION-UNKNOWN9999999';

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->call('submitScan', rawToken: $unknownToken)
        ->assertSet('screenState', 'FAILED')
        ->assertSee('QR Code Tidak Dikenal!')
        ->assertSee('PERINGATAN ANOMALI PEMINDAIAN')
        ->assertSee('PEMERIKSAAN DITOLAK')
        ->assertSee('bg-rose-600');
});

test('[B1-04] tes regresi: scan berhasil di hari Minggu tanpa blokir akhir pekan', function () {
    // Simulasikan waktu sistem ke hari Minggu, 8 November 2026 pukul 14:00 WITA
    $sunday = Carbon::parse('2026-11-08 14:00:00', 'Asia/Makassar');
    Carbon::setTestNow($sunday);

    expect(Carbon::now()->isSunday())->toBeTrue();

    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'full_name' => 'Wahyudi Santoso',
        'nip' => '198701012010011005',
        'position' => 'Regu Pengamanan IV',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $sundayToken = 'SPION-SUNDAY20261108';
    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
        'color' => 'Ice Blue',
        'qr_token' => $sundayToken,
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->call('submitScan', rawToken: $sundayToken)
        ->assertSet('screenState', 'SUCCESS')
        ->assertSee('Wahyudi Santoso')
        ->assertSee('Redmi Note 12')
        ->assertSee('Ice Blue')
        ->assertSee('Pemindaian Berhasil: MASUK');

    expect($phone->fresh()->current_location)->toBe('inside');

    Carbon::setTestNow(); // Reset waktu pengujian
});

test('[B1-05] tabel 10 pemindaian terakhir hanya memuat scan nyata dan memfilter anomali sistem STILL_INSIDE', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $scanService = app(ScanService::class);

    $employee = Employee::create([
        'full_name' => 'Rahmat Hidayat',
        'nip' => '199003152015031002',
        'position' => 'Petugas P2U',
        'unit' => 'Keamanan',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Oppo',
        'model' => 'Reno 8',
        'color' => 'Black',
        'qr_token' => 'SPION-OPPORENO80001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
    ]);

    // 1. Buat log scan nyata oleh petugas P2U
    $realLog = PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $employee->id,
        'raw_token' => $phone->qr_token,
        'direction' => Direction::IN,
        'scanned_at' => now()->subMinutes(10),
        'scanned_by' => $p2u->id,
        'post' => 'P2U',
        'inspection_result' => \App\Enums\InspectionResult::OK,
    ]);

    // 2. Buat anomali otomatis sistem STILL_INSIDE (scanned_by null pada penutupan 23:59)
    $systemLog = PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $employee->id,
        'raw_token' => $phone->qr_token,
        'direction' => null,
        'scanned_at' => now()->subMinutes(5),
        'scanned_by' => null,
        'post' => 'P2U',
        'inspection_result' => \App\Enums\InspectionResult::FLAGGED,
        'notes' => 'HP masih berstatus di dalam saat penutupan operasional harian',
        'anomaly_type' => AnomalyType::STILL_INSIDE,
    ]);

    $recentScans = $scanService->getRecentScans(10);

    expect($recentScans->pluck('id'))->toContain($realLog->id)
        ->and($recentScans->pluck('id'))->not->toContain($systemLog->id);
});

test('[B1-06] pemindaian ditolak jika tanggal hari ini telah divalidasi dan dikunci oleh Kasubsi Keamanan', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();

    // Buat validasi harian status VALIDATED (terkunci) untuk hari ini
    DailyValidation::create([
        'date' => now()->toDateString(),
        'status' => ValidationStatus::VALIDATED,
        'validated_by' => $validator->id,
        'validated_at' => now(),
    ]);

    $employee = Employee::create([
        'full_name' => 'Agus Priyanto',
        'nip' => '198402202008011004',
        'position' => 'Staf Tata Usaha',
        'unit' => 'TU',
        'is_active' => true,
    ]);

    $token = 'SPION-LOCKEDTEST001';
    Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Vivo',
        'model' => 'Y27',
        'color' => 'Burgundy',
        'qr_token' => $token,
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->call('submitScan', rawToken: $token)
        ->assertSet('screenState', 'FAILED')
        ->assertSee('Log pemindaian hari ini telah divalidasi dan dikunci oleh Kasubsi Keamanan.')
        ->assertSee('bg-rose-600');
});

test('[B1-07] tampilan scan memuat hook HTTP Livewire, format token resmi SPION, dan proteksi double submit', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $response = $this->actingAs($p2u)->get(route('scan'));

    $response->assertOk();
    $content = $response->getContent();

    expect($content)->toContain("Livewire.hook('request'")
        ->and($content)->toContain('officialPattern')
        ->and($content)->toContain('debounceTimer')
        ->and($content)->toContain('isSubmitting')
        ->and($content)->toContain('handleInput($event)')
        ->and($content)->toContain('triggerSubmit');
});
