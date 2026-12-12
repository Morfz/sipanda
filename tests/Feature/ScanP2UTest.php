<?php

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Database\Seeders\RoleAndUserSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('petugas_p2u dan admin dapat mengakses layar scan, peran lain ditolak 403', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();

    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'pegawai', 'guard_name' => 'web']);
    $pegawai = User::factory()->create();
    $pegawai->assignRole('pegawai');

    // Diizinkan: 200 OK
    $this->actingAs($admin)->get(route('scan'))->assertOk();
    $this->actingAs($p2u)->get(route('scan'))->assertOk();

    // Ditolak: 403 Forbidden
    $this->actingAs($validator)->get(route('scan'))->assertStatus(403);
    $this->actingAs($pegawai)->get(route('scan'))->assertStatus(403);
});

test('tamu tidak terautentikasi dialihkan ke halaman login saat mengakses /scan', function () {
    $this->get(route('scan'))->assertRedirect(route('login'));
});

test('layar scan p2u dapat dirender dengan input autofocus dan tabel riwayat', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->assertStatus(200)
        ->assertSee('POS PINTU UTAMA')
        ->assertSee('SIAP MEMINDAI BARCODE');
});

test('aturan bagian 5: scan qr yang tidak terdaftar menghasilkan UNKNOWN_QR dan suara buzzer', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'QR-TIDAK-DIKENAL-999')
        ->call('submitScan')
        ->assertDispatched('play-scan-sound', type: 'error')
        ->assertSee('QR Code Tidak Dikenal');

    $log = PhoneLog::where('raw_token', 'QR-TIDAK-DIKENAL-999')->first();
    expect($log)->not->toBeNull();
    expect($log->anomaly_type)->toBe(AnomalyType::UNKNOWN_QR);
    expect($log->inspection_result)->toBe(InspectionResult::FLAGGED);
    expect($log->phone_id)->toBeNull();
});

test('aturan bagian 5: scan handphone yang belum disetujui atau dicabut menghasilkan INACTIVE_PHONE', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199001012015011002',
        'full_name' => 'Agus Wicaksono',
        'position' => 'Staf Bimker',
        'unit' => 'Giatja',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Oppo',
        'model' => 'A78',
        'color' => 'Hitam',
        'qr_token' => 'SPION-INACTIVE-001',
        'status' => PhoneStatus::REVOKED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-INACTIVE-001')
        ->call('submitScan')
        ->assertDispatched('play-scan-sound', type: 'error')
        ->assertSee('HP Belum Disetujui / Izin Dicabut');

    $log = PhoneLog::where('raw_token', 'SPION-INACTIVE-001')->first();
    expect($log)->not->toBeNull();
    expect($log->anomaly_type)->toBe(AnomalyType::INACTIVE_PHONE);
    expect($phone->fresh()->current_location)->toBe('outside');
});

test('aturan bagian 5: scan ganda dalam kurun waktu kurang dari 10 detik menghasilkan DOUBLE_SCAN', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198705052012011003',
        'full_name' => 'Dedi Gunawan',
        'position' => 'Komandan Jaga',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Vivo',
        'model' => 'Y35',
        'color' => 'Biru',
        'qr_token' => 'SPION-DOUBLE-TEST',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Carbon::setTestNow(now());

    // Scan pertama: Sukses MASUK (IN)
    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-DOUBLE-TEST')
        ->call('submitScan')
        ->assertDispatched('play-scan-sound', type: 'success')
        ->assertSee('Pemindaian Berhasil: MASUK');

    expect($phone->fresh()->current_location)->toBe('inside');

    // Scan kedua 3 detik kemudian: Terdeteksi DOUBLE_SCAN
    Carbon::setTestNow(now()->addSeconds(3));

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-DOUBLE-TEST')
        ->call('submitScan')
        ->assertDispatched('play-scan-sound', type: 'error')
        ->assertSee('Scan Ganda Terdeteksi');

    // Lokasi tetap inside dan log anomali tercatat
    expect($phone->fresh()->current_location)->toBe('inside');
    $doubleLog = PhoneLog::where('anomaly_type', AnomalyType::DOUBLE_SCAN)->first();
    expect($doubleLog)->not->toBeNull();

    Carbon::setTestNow();
});

test('aturan bagian 5: perubahan arah otomatis outside ke IN dan inside ke OUT', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199203152018011005',
        'full_name' => 'Farhan Maulana',
        'position' => 'Staf KPLP',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 11',
        'color' => 'Abu-abu',
        'qr_token' => 'SPION-DIRECTION-01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Carbon::setTestNow(Carbon::create(2026, 10, 30, 7, 30, 0));

    // 1. Scan Masuk
    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-DIRECTION-01')
        ->call('submitScan')
        ->assertDispatched('play-scan-sound', type: 'success')
        ->assertSee('Pemindaian Berhasil: MASUK');

    expect($phone->fresh()->current_location)->toBe('inside');

    // 2. Scan Keluar 4 jam kemudian
    Carbon::setTestNow(Carbon::create(2026, 10, 30, 11, 30, 0));

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-DIRECTION-01')
        ->call('submitScan')
        ->assertDispatched('play-scan-sound', type: 'success')
        ->assertSee('Pemindaian Berhasil: KELUAR');

    expect($phone->fresh()->current_location)->toBe('outside');

    Carbon::setTestNow();
});

test('aturan bagian 5: petugas dapat menandai handphone bermasalah dengan catatan manual', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198904012014011004',
        'full_name' => 'Hendra Setiawan',
        'position' => 'Petugas P2U',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Realme',
        'model' => '10 Pro',
        'color' => 'Hitam',
        'qr_token' => 'SPION-FLAG-TEST',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-FLAG-TEST')
        ->call('submitScan')
        ->call('openFlagModal')
        ->assertSet('showFlagModal', true)
        ->set('flagNotes', 'Stiker QR rusak dan pegawai membawa 2 HP tanpa izin.')
        ->call('saveFlag')
        ->assertSet('showFlagModal', false)
        ->assertSee('Pemeriksaan Ditandai Bermasalah');

    $log = PhoneLog::where('phone_id', $phone->id)->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->inspection_result)->toBe(InspectionResult::FLAGGED);
    expect($log->anomaly_type)->toBe(AnomalyType::MANUAL_FLAG);
    expect($log->notes)->toContain('Stiker QR rusak');

    $violation = Violation::where('phone_log_id', $log->id)->first();
    expect($violation)->not->toBeNull();
    expect($violation->status)->toBe('open');
});

test('layar scan menyediakan fitur fallback cari manual saat stiker rusak', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198402022009011001',
        'full_name' => 'Supriyadi',
        'position' => 'Kasubsi Keamanan',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Asus',
        'model' => 'Zenfone 9',
        'color' => 'Biru',
        'qr_token' => 'SPION-FALLBACK-01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->call('openManualModal')
        ->set('manualSearch', 'Supriyadi')
        ->assertSee('Zenfone 9')
        ->call('executeManualScan', $phone->id)
        ->assertDispatched('play-scan-sound', type: 'success')
        ->assertSee('Pemindaian Berhasil: MASUK');

    expect($phone->fresh()->current_location)->toBe('inside');
});

test('perintah console spion:detect-still-inside mendeteksi hp yang masih di dalam pada akhir hari', function () {
    $employee = Employee::create([
        'nip' => '199101012015011009',
        'full_name' => 'Doni Wahyudi',
        'position' => 'Staf Adm Kamtib',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    $phoneInside = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Infinix',
        'model' => 'Zero 30',
        'color' => 'Emas',
        'qr_token' => 'SPION-STILL-INSIDE',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside', // Masih di dalam!
        'registered_at' => now(),
    ]);

    $phoneOutside = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Nokia',
        'model' => 'G21',
        'color' => 'Biru',
        'qr_token' => 'SPION-OUTSIDE-01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside', // Sudah di luar
        'registered_at' => now(),
    ]);

    // Jalankan artisan command
    $this->artisan('spion:detect-still-inside')
        ->expectsOutputToContain('Anomali STILL_INSIDE telah dicatat')
        ->assertExitCode(0);

    // Cek log anomali dibuat untuk phoneInside
    $log = PhoneLog::where('phone_id', $phoneInside->id)
        ->where('anomaly_type', AnomalyType::STILL_INSIDE)
        ->first();
    expect($log)->not->toBeNull();
    expect($log->inspection_result)->toBe(InspectionResult::FLAGGED);

    // Cek violation terbuka dibuat
    $violation = Violation::where('phone_log_id', $log->id)->first();
    expect($violation)->not->toBeNull();
    expect($violation->status)->toBe('open');

    // PhoneOutside tidak terkena anomali STILL_INSIDE
    $logOutside = PhoneLog::where('phone_id', $phoneOutside->id)
        ->where('anomaly_type', AnomalyType::STILL_INSIDE)
        ->first();
    expect($logOutside)->toBeNull();
});

test('keamanan T-01: saveFlag menolak manipulasi IDOR terhadap targetLogId yang bukan dari sesi scan aktif', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198701012011011001',
        'full_name' => 'Bambang Sudiro',
        'position' => 'Staf Bimker',
        'unit' => 'Giatja',
        'is_active' => true,
    ]);

    $historicalLog = PhoneLog::create([
        'employee_id' => $employee->id,
        'raw_token' => 'SPION-HISTORICAL-LOG',
        'direction' => Direction::IN,
        'scanned_at' => now()->subDay(),
        'scanned_by' => $p2u->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
        'notes' => 'Catatan asli historis',
    ]);

    // Percobaan manipulasi properti terkunci (#[Locked]) targetLogId ditolak Livewire
    $lockedRejected = false;
    try {
        Livewire::actingAs($p2u)
            ->test(\App\Livewire\Scan\Index::class)
            ->set('targetLogId', $historicalLog->id);
    } catch (\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException) {
        $lockedRejected = true;
    }

    expect($lockedRejected)->toBeTrue();

    // Pastikan log historis TIDAK tersentuh sama sekali
    $freshHistorical = $historicalLog->fresh();
    expect($freshHistorical->inspection_result)->toBe(InspectionResult::OK);
    expect($freshHistorical->notes)->toBe('Catatan asli historis');
    expect(Violation::where('phone_log_id', $historicalLog->id)->count())->toBe(0);

    // Pastikan memanggil saveFlag dua kali pada scan aktif tidak membuat duplikat Violation
    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 13',
        'color' => 'Biru',
        'qr_token' => 'SPION-DUP-FLAG-01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    $scanComp = Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->call('submitScan', rawToken: $phone->qr_token)
        ->assertSet('screenState', 'SUCCESS');

    $newLog = PhoneLog::where('phone_id', $phone->id)->latest('id')->firstOrFail();

    $scanComp->call('openFlagModal', $newLog->id)
        ->set('flagNotes', 'Catatan pertama')
        ->call('saveFlag')
        ->call('openFlagModal', $newLog->id)
        ->set('flagNotes', 'Catatan kedua duplikat')
        ->call('saveFlag');

    expect(Violation::where('phone_log_id', $newLog->id)->where('type', AnomalyType::MANUAL_FLAG->value)->count())->toBe(1);
});

test('aturan bagian 5 T-02: deteksi anomali OVER_LIMIT mematuhi batas dinamis max_phones_per_employee', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    // Set batas maksimal 2 HP di settings
    \App\Models\Setting::set('max_phones_per_employee', 2);

    $employee = Employee::create([
        'nip' => '198902022013011002',
        'full_name' => 'Fajar Pratama',
        'position' => 'Staf Keamanan',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    // HP 1: Sudah ada di dalam
    $phone1 = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'A54',
        'color' => 'Hitam',
        'qr_token' => 'SPION-HP1-INSIDE',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
        'registered_at' => now(),
    ]);

    // HP 2: Bawa masuk HP kedua (total 2 <= batas 2 -> TIDAK OVER_LIMIT)
    $phone2 = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi 12',
        'color' => 'Biru',
        'qr_token' => 'SPION-HP2-OUTSIDE',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-HP2-OUTSIDE')
        ->call('submitScan')
        ->assertDispatched('play-scan-sound', type: 'success')
        ->assertSee('Pemindaian Berhasil: MASUK');

    $logHp2 = PhoneLog::where('phone_id', $phone2->id)->latest('id')->first();
    expect($logHp2->anomaly_type)->toBeNull();

    // HP 3: Bawa masuk HP ketiga (total 3 > batas 2 -> OVER_LIMIT)
    $phone3 = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Oppo',
        'model' => 'Reno 10',
        'color' => 'Emas',
        'qr_token' => 'SPION-HP3-OUTSIDE',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', 'SPION-HP3-OUTSIDE')
        ->call('submitScan')
        ->assertSee('Peringatan: Melebihi Batas HP di Dalam');

    $logHp3 = PhoneLog::where('phone_id', $phone3->id)->latest('id')->first();
    expect($logHp3->anomaly_type)->toBe(AnomalyType::OVER_LIMIT);
    expect(Violation::where('phone_log_id', $logHp3->id)->count())->toBe(1);
});

test('keamanan T-06: processScan dapat menangani officerUserId null tanpa melempar TypeError', function () {
    $scanService = app(\App\Services\ScanService::class);
    $result = $scanService->processScan(
        rawToken: 'QR-SYSTEM-SCAN-01',
        officerUserId: null
    );

    expect($result->success)->toBeFalse();
    expect($result->anomalyType)->toBe(AnomalyType::UNKNOWN_QR);

    $log = PhoneLog::where('raw_token', 'QR-SYSTEM-SCAN-01')->first();
    expect($log)->not->toBeNull();
    expect($log->scanned_by)->toBeNull();
});

test('keamanan T-07: submitScan menolak input barcode yang melebihi batas 100 karakter', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $excessiveInput = str_repeat('A', 101);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', $excessiveInput)
        ->call('submitScan')
        ->assertHasErrors(['scanInput']);

    expect(PhoneLog::count())->toBe(0);
});

test('integritas T-08: processScan membersihkan karakter kontrol non-printable pada token', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $dirtyToken = "SPION-TOKEN\x00\x07\x1F-DIRTY";

    $scanService = app(\App\Services\ScanService::class);
    $result = $scanService->processScan(
        rawToken: $dirtyToken,
        officerUserId: $p2u->id
    );

    $log = PhoneLog::latest('id')->first();
    expect($log->raw_token)->toBe('SPION-TOKEN-DIRTY');
    expect($log->raw_token)->not->toContain("\x00");
});

test('keamanan T-09: executeManualScan menolak pemindaian manual untuk HP berstatus non-approved', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198909092015011003',
        'full_name' => 'Gunawan Wibisono',
        'position' => 'Staf Binadik',
        'unit' => 'Binadik',
        'is_active' => true,
    ]);

    $phoneRevoked = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Sony',
        'model' => 'Xperia 10',
        'color' => 'Hitam',
        'qr_token' => 'SPION-REVOKED-MANUAL',
        'status' => PhoneStatus::REVOKED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->call('executeManualScan', $phoneRevoked->id);

    // Pastikan tidak ada pemindaian yang dieksekusi
    expect($phoneRevoked->fresh()->current_location)->toBe('outside');
    expect(PhoneLog::where('phone_id', $phoneRevoked->id)->count())->toBe(0);
});

test('saveFlag idempoten: memanggil saveFlag dua kali pada log sama tidak menggandakan Violation MANUAL_FLAG', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199105052016011005',
        'full_name' => 'Rizky Pratama',
        'position' => 'Petugas Pengamanan',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
        'color' => 'Biru',
        'qr_token' => 'SIPANDA-IDEMPOTENT1',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    $component = Livewire::actingAs($p2u)
        ->test(\App\Livewire\Scan\Index::class)
        ->set('scanInput', $phone->qr_token)
        ->call('submitScan')
        ->call('openFlagModal')
        ->set('flagNotes', 'Segel rusak')
        ->call('saveFlag');

    $log = PhoneLog::where('phone_id', $phone->id)->firstOrFail();

    // Panggil ulang openFlagModal + saveFlag pada log yang sama
    $component
        ->call('openFlagModal')
        ->set('flagNotes', 'Ulang kedua')
        ->call('saveFlag');

    expect(Violation::where('phone_log_id', $log->id)->where('type', AnomalyType::MANUAL_FLAG->value)->count())->toBe(1);
});
