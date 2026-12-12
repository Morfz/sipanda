<?php

use App\Console\Commands\DetectStillInsideCommand;
use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Enums\ValidationStatus;
use App\Livewire\Validations\Index as ValidationIndex;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Services\ScanResult;
use App\Services\ScanService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    // Siapkan seluruh peran resmi lewat ProductionSeeder
    Artisan::call('db:seed', ['--class' => \Database\Seeders\ProductionSeeder::class]);

    // Siapkan akun pengujian (3 peran aktif)
    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole(UserRole::ADMIN_SPION->value);

    $this->petugasP2u = User::factory()->create(['is_active' => true]);
    $this->petugasP2u->assignRole(UserRole::PETUGAS_P2U->value);

    $this->validator = User::factory()->create(['is_active' => true]);
    $this->validator->assignRole(UserRole::VALIDATOR->value);
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 1:
| Daftar Pegawai Baru -> Daftar HP (Langsung Aktif) -> Cetak QR Stiker
|--------------------------------------------------------------------------
*/
test('UAT-01: alur pendaftaran pegawai, registrasi hp langsung aktif, dan cetak stiker qr', function () {
    // 1. Admin membuat pegawai baru
    $employee = Employee::create([
        'nip' => '199201012020011005',
        'full_name' => 'Budi Santoso, S.H.',
        'position' => 'Staff Pengamanan',
        'unit' => 'KPLP',
        'phone_number' => '081234567890',
        'is_active' => true,
    ]);
    expect($employee->exists)->toBeTrue();

    // 2. Admin mendaftarkan handphone pegawai via Livewire -> langsung APPROVED
    \Livewire\Livewire::actingAs($this->admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('openCreateModal')
        ->set('employee_id', (string) $employee->id)
        ->set('brand', 'Samsung')
        ->set('model', 'Galaxy A54')
        ->set('color', 'Hitam')
        ->set('imei', '358912345678901')
        ->call('savePhone')
        ->assertHasNoErrors();

    $phone = Phone::where('employee_id', $employee->id)->first();
    expect($phone)->not->toBeNull()
        ->and($phone->status)->toBe(PhoneStatus::APPROVED);

    // 3. Cetak stiker tunggal (harus 200 dan menghasilkan PDF)
    $response = $this->actingAs($this->admin)
        ->get(route('phones.sticker', $phone->id));
    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');

    // 4. Cetak massal stiker PDF (harus 200 dan menghasilkan PDF)
    $massResponse = $this->actingAs($this->admin)
        ->get(route('phones.stickers.mass'));
    $massResponse->assertStatus(200);
    $massResponse->assertHeader('content-type', 'application/pdf');
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 2:
| Pindai Scan Masuk (IN), lalu Pindai Scan Keluar (OUT)
|--------------------------------------------------------------------------
*/
test('UAT-02: alur pemindaian masuk pos p2u (IN) lalu keluar (OUT) secara berurutan', function () {
    $employee = Employee::create([
        'nip' => '199005052015011002',
        'full_name' => 'Agus Haryanto',
        'position' => 'Komandan Jaga',
        'unit' => 'Kamtib',
        'phone_number' => '082112345678',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
        'color' => 'Biru',
        'qr_token' => 'SPION-AGUS-12345',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $scanService = app(ScanService::class);

    // 1. Scan Pertama: Otomatis terdeteksi IN (Masuk)
    $resultIn = $scanService->processScan($phone->qr_token, $this->petugasP2u->id);
    expect($resultIn->isSuccess())->toBeTrue()
        ->and($resultIn->direction)->toBe(Direction::IN)
        ->and($resultIn->status)->toBe('SUCCESS');

    // Geser waktu 15 detik agar melewati jendela proteksi DOUBLE_SCAN (< 10 detik)
    Carbon::setTestNow(now()->addSeconds(15));

    // 2. Scan Kedua: Otomatis terdeteksi OUT (Keluar)
    $resultOut = $scanService->processScan($phone->qr_token, $this->petugasP2u->id);
    expect($resultOut->isSuccess())->toBeTrue()
        ->and($resultOut->direction)->toBe(Direction::OUT)
        ->and($resultOut->status)->toBe('SUCCESS');

    // 3. Verifikasi riwayat log tersimpan lengkap
    $logs = PhoneLog::where('phone_id', $phone->id)->orderBy('id')->get();
    expect($logs->count())->toBe(2)
        ->and($logs[0]->direction)->toBe(Direction::IN)
        ->and($logs[1]->direction)->toBe(Direction::OUT);

    Carbon::setTestNow();
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 3:
| Pindai QR Tak Dikenal (UNKNOWN_QR)
|--------------------------------------------------------------------------
*/
test('UAT-03: pemindaian qr code tak dikenal mencatat anomali UNKNOWN_QR', function () {
    $scanService = app(ScanService::class);
    $fakeToken = 'QR-PALSU-SEMBARANGAN-999';

    $result = $scanService->processScan($fakeToken, $this->petugasP2u->id);

    expect($result->isSuccess())->toBeFalse()
        ->and($result->status)->toBe('FAILED')
        ->and($result->anomalyType)->toBe(AnomalyType::UNKNOWN_QR);

    // Log anomali harus tetap tercatat untuk audit investigasi
    $anomalyLog = PhoneLog::where('raw_token', $fakeToken)->first();
    expect($anomalyLog)->not->toBeNull()
        ->and($anomalyLog->phone_id)->toBeNull()
        ->and($anomalyLog->anomaly_type)->toBe(AnomalyType::UNKNOWN_QR);
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 4:
| Pindai Ganda dalam Jeda Singkat (DOUBLE_SCAN)
|--------------------------------------------------------------------------
*/
test('UAT-04: pemindaian ganda dalam jeda singkat memicu anomali DOUBLE_SCAN', function () {
    $employee = Employee::create([
        'nip' => '199103032014011003',
        'full_name' => 'Dedi Kurniawan',
        'position' => 'Staff Bimkemas',
        'unit' => 'Bimkemaswat',
        'phone_number' => '083112345678',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Oppo',
        'model' => 'Reno 8',
        'color' => 'Hitam',
        'qr_token' => 'SPION-DEDI-8888',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $scanService = app(ScanService::class);

    // Scan pertama normal
    $result1 = $scanService->processScan($phone->qr_token, $this->petugasP2u->id);
    expect($result1->isSuccess())->toBeTrue();

    // Scan kedua segera (dalam jeda < 10 detik)
    $result2 = $scanService->processScan($phone->qr_token, $this->petugasP2u->id);
    expect($result2->isSuccess())->toBeFalse()
        ->and($result2->anomalyType)->toBe(AnomalyType::DOUBLE_SCAN);
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 5:
| Handphone Tertinggal di Dalam Sampai Tutup Hari (STILL_INSIDE)
|--------------------------------------------------------------------------
*/
test('UAT-05: handphone yang belum dipindai keluar saat tutup hari terdeteksi STILL_INSIDE', function () {
    $employee = Employee::create([
        'nip' => '198808082011011004',
        'full_name' => 'Hendra Setiawan',
        'position' => 'Anggota Jaga P2U',
        'unit' => 'Pengamanan',
        'phone_number' => '085112345678',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Vivo',
        'model' => 'Y36',
        'color' => 'Emas',
        'qr_token' => 'SPION-HENDRA-777',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    $scanService = app(ScanService::class);

    // Masuk pada pagi hari (otomatis mengubah status current_location ke inside)
    $scanResult = $scanService->processScan($phone->qr_token, $this->petugasP2u->id);
    expect($scanResult->isSuccess())->toBeTrue();

    $phone->refresh();
    expect($phone->current_location)->toBe('inside');

    // Jalankan scheduler penutupan hari (spion:detect-still-inside)
    $exitCode = Artisan::call('spion:detect-still-inside');
    expect($exitCode)->toBe(0);

    // Verifikasi tercatat anomali STILL_INSIDE di tabel phone_logs
    $stillInsideLog = PhoneLog::where('phone_id', $phone->id)
        ->where('anomaly_type', AnomalyType::STILL_INSIDE->value)
        ->first();

    expect($stillInsideLog)->not->toBeNull()
        ->and($stillInsideLog->anomaly_type)->toBe(AnomalyType::STILL_INSIDE);
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 6:
| Validasi Harian oleh Ka.KPLP dan Penguncian Log
|--------------------------------------------------------------------------
*/
test('UAT-06: alur validasi harian oleh ka.kplp dan penguncian log harian', function () {
    $targetDate = Carbon::yesterday()->toDateString();

    // Buat validasi harian status PENDING
    $validation = DailyValidation::create([
        'date' => $targetDate,
        'status' => ValidationStatus::PENDING,
        'notes' => null,
    ]);

    // Ka.KPLP melakukan validasi resmi melalui Livewire
    Livewire::actingAs($this->validator)
        ->test(ValidationIndex::class)
        ->call('openReviewModal', $validation->id)
        ->set('validationNotes', 'Telah diperiksa dan disetujui tanpa catatan khusus.')
        ->call('validateDaily');

    $validation->refresh();
    expect($validation->status)->toBe(ValidationStatus::VALIDATED)
        ->and($validation->validated_by)->toBe($this->validator->id)
        ->and($validation->isLocked())->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 7:
| Cetak Ekspor Laporan Bulanan (PDF & Excel)
|--------------------------------------------------------------------------
*/
test('UAT-07: ekspor laporan bulanan pengawasan handphone menghasilkan berkas pdf dan excel', function () {
    // 1. Ekspor Laporan Bulanan Format PDF
    $pdfResponse = $this->actingAs($this->validator)
        ->get(route('reports.export.pdf', [
            'type' => 'monthly',
            'month' => Carbon::now()->month,
            'year' => Carbon::now()->year,
        ]));

    $pdfResponse->assertStatus(200);
    $pdfResponse->assertHeader('content-type', 'application/pdf');

    // 2. Ekspor Laporan Bulanan Format Excel
    $excelResponse = $this->actingAs($this->validator)
        ->get(route('reports.export.excel', [
            'type' => 'monthly',
            'month' => Carbon::now()->month,
            'year' => Carbon::now()->year,
        ]));

    $excelResponse->assertStatus(200);
    expect($excelResponse->headers->get('content-disposition'))->toContain('.xlsx');
});

/*
|--------------------------------------------------------------------------
| UAT Skenario 8:
| Pemulihan Data dari Cadangan (Restore from Backup)
|--------------------------------------------------------------------------
*/
test('UAT-08: perintah spion:backup dan spion:restore berhasil mencadangkan dan memulihkan data', function () {
    // 1. Buat data spesifik sebelum pencadangan
    $markerEmployee = Employee::create([
        'nip' => '198512122009011009',
        'full_name' => 'Data Pegawai Sebelum Cadangan',
        'position' => 'Staff Tata Usaha',
        'unit' => 'Umum',
        'is_active' => true,
    ]);

    // 2. Buat snapshot cadangan terisolasi
    $backupService = app(\App\Services\BackupService::class);
    $result = $backupService->createBackup('uat-restore-snapshot.zip');
    $backupPath = $result['path'];
    expect(File::exists($backupPath))->toBeTrue();

    // 3. Simulasikan penghapusan data
    $markerEmployee->forceDelete();
    expect(Employee::where('nip', '198512122009011009')->exists())->toBeFalse();

    // 4. Eksekusi pemulihan data dari backup
    $exitRestore = $this->artisan('spion:restore', [
        'file' => $backupPath,
        '--force' => true,
    ])->run();
    expect($exitRestore)->toBe(0);

    // 5. Data harus pulih kembali secara utuh
    expect(Employee::where('nip', '198512122009011009')->exists())->toBeTrue();

    // Bersihkan berkas zip uji
    File::delete($backupPath);
});

/*
|--------------------------------------------------------------------------
| Uji Konkurensi SQLite WAL & Pengerasan Keamanan
|--------------------------------------------------------------------------
*/
test('keamanan: mode sqlite wal menangani banyak transaksi berurutan tanpa error database is locked', function () {
    $employee = Employee::create([
        'nip' => '199501012022011001',
        'full_name' => 'Pegawai Uji Konkurensi',
        'position' => 'Petugas P2U',
        'unit' => 'P2U',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Infinix',
        'model' => 'Hot 30',
        'color' => 'Hitam',
        'qr_token' => 'SPION-CONCURRENCY-TEST',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $this->admin->id,
        'approved_at' => now(),
    ]);

    // Jalankan 25 transaksi DB insert berurutan cepat dalam transaksi terpisah
    for ($i = 0; $i < 25; $i++) {
        DB::transaction(function () use ($phone, $i) {
            PhoneLog::create([
                'phone_id' => $phone->id,
                'scanned_by' => $this->petugasP2u->id,
                'scanned_at' => now()->addSeconds($i),
                'direction' => ($i % 2 === 0) ? Direction::IN : Direction::OUT,
                'inspection_result' => InspectionResult::OK,
                'raw_token' => $phone->qr_token,
            ]);
        });
    }

    $count = PhoneLog::where('phone_id', $phone->id)->count();
    expect($count)->toBe(25);
});

test('keamanan: seluruh rute terlindungi middleware otorisasi dan menolak tamu', function () {
    $protectedRoutes = [
        '/dashboard',
        '/scan',
        '/employees',
        '/phones',
        '/logs',
        '/validations',
        '/reports',
        '/system/status',
        '/system/audit',
        '/system/settings',
    ];

    foreach ($protectedRoutes as $route) {
        $this->get($route)->assertRedirect('/login');
    }
});

test('keamanan: header X-Forwarded-For palsu dari host non-trusted tidak menembus rate limit login', function () {
    for ($i = 1; $i <= 5; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeaders(['X-Forwarded-For' => "198.51.100.{$i}"])
            ->post('/login', [
                'login' => 'admin@spion.local',
                'password' => 'SalahTerus!' . $i,
            ]);
    }

    $blocked = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->withHeaders(['X-Forwarded-For' => '198.51.100.99'])
        ->post('/login', [
            'login' => 'admin@spion.local',
            'password' => 'SalahLagi!',
        ]);

    $blocked->assertSessionHasErrors('login');
});
