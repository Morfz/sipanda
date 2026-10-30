<?php

use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Enums\ValidationStatus;
use App\Livewire\Scan\Index as ScanIndex;
use App\Livewire\Validations\Index as ValidationIndex;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('tamu tidak terautentikasi dialihkan ke login saat mengakses /validations', function () {
    $this->get('/validations')->assertRedirect('/login');
});

test('hanya role validator dan super_admin yang dapat mengakses validasi harian M7, peran lain ditolak 403 (AC M7)', function () {
    $forbiddenRoles = [
        UserRole::PETUGAS_P2U->value,
        UserRole::ADMIN_SPION->value,
        UserRole::PIMPINAN->value,
    ];

    foreach ($forbiddenRoles as $roleName) {
        $user = User::role($roleName)->first();
        $this->actingAs($user)
            ->get('/validations')
            ->assertForbidden();
    }

    // Role pegawai ditolak 403
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);
    $this->actingAs($pegawai)->get('/validations')->assertForbidden();

    $allowedRoles = [
        UserRole::VALIDATOR->value,
        UserRole::SUPER_ADMIN->value,
    ];

    foreach ($allowedRoles as $roleName) {
        $user = User::role($roleName)->first();
        $this->actingAs($user)
            ->get('/validations')
            ->assertOk()
            ->assertSeeLivewire(ValidationIndex::class);
    }
});

test('komponen validasi harian otomatis mensinkronkan tanggal dari log pemindaian', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();

    $pastDate1 = Carbon::today()->subDays(5)->toDateString();
    $pastDate2 = Carbon::today()->subDays(3)->toDateString();

    PhoneLog::create([
        'raw_token' => 'SPION-SYNC-01',
        'direction' => Direction::IN,
        'scanned_at' => Carbon::parse($pastDate1)->setHour(8),
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
    ]);

    PhoneLog::create([
        'raw_token' => 'SPION-SYNC-02',
        'direction' => Direction::OUT,
        'scanned_at' => Carbon::parse($pastDate2)->setHour(16),
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
    ]);

    $this->actingAs($validator);

    Livewire::test(ValidationIndex::class)
        ->assertSee($pastDate1)
        ->assertSee($pastDate2);

    expect(DailyValidation::whereDate('date', $pastDate1)->exists())->toBeTrue();
    expect(DailyValidation::whereDate('date', $pastDate2)->exists())->toBeTrue();
    expect(DailyValidation::whereDate('date', today()->toDateString())->exists())->toBeTrue();
});

test('validator dapat meninjau rincian log dan anomali pada tanggal yang dipilih', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();
    $targetDate = Carbon::today()->subDays(2)->toDateString();

    $val = DailyValidation::create([
        'date' => $targetDate,
        'status' => ValidationStatus::PENDING,
    ]);

    $emp = Employee::create([
        'nip' => '198901012014011001',
        'full_name' => 'Rahmat Hidayat',
        'position' => 'Petugas P2U',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Vivo',
        'model' => 'V27',
        'color' => 'Hitam',
        'qr_token' => 'SPION-TEST-REV-01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    $log = PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $emp->id,
        'raw_token' => $phone->qr_token,
        'direction' => Direction::IN,
        'scanned_at' => Carbon::parse($targetDate)->setHour(8)->setMinute(30),
        'scanned_by' => $validator->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::FLAGGED,
        'anomaly_type' => \App\Enums\AnomalyType::MANUAL_FLAG,
        'notes' => 'Layar bergaris',
    ]);

    Violation::create([
        'phone_log_id' => $log->id,
        'employee_id' => $emp->id,
        'phone_id' => $phone->id,
        'type' => 'MANUAL_FLAG',
        'description' => 'Petugas P2U menandai fisik HP bermasalah',
        'status' => 'open',
        'created_at' => Carbon::parse($targetDate)->setHour(8)->setMinute(30),
    ]);

    $this->actingAs($validator);

    Livewire::test(ValidationIndex::class)
        ->assertSet('showReviewModal', false)
        ->call('openReviewModal', $val->id)
        ->assertSet('showReviewModal', true)
        ->assertSet('selectedValidationId', $val->id)
        ->assertViewHas('modalDetails', function ($details) {
            return $details['in_count'] === 1
                && $details['out_count'] === 0
                && $details['total_scans'] === 1
                && $details['anomalies_count'] === 1
                && $details['violations']->count() === 1;
        })
        ->call('closeReviewModal')
        ->assertSet('showReviewModal', false);
});

test('validator dapat memvalidasi rekapitulasi harian sehingga status menjadi VALIDATED dan mengunci seluruh log pada tanggal tersebut (AC M7)', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();
    $targetDate = Carbon::today()->subDay()->toDateString();

    $val = DailyValidation::create([
        'date' => $targetDate,
        'status' => ValidationStatus::PENDING,
    ]);

    // Buat 3 log pada tanggal tersebut
    $logs = collect();
    for ($i = 1; $i <= 3; $i++) {
        $logs->push(PhoneLog::create([
            'raw_token' => "SPION-VAL-TEST-0{$i}",
            'direction' => Direction::IN,
            'scanned_at' => Carbon::parse($targetDate)->setHour(7 + $i),
            'post' => 'P2U',
            'inspection_result' => InspectionResult::OK,
            'validation_id' => null,
        ]));
    }

    $this->actingAs($validator);

    Livewire::test(ValidationIndex::class)
        ->call('openReviewModal', $val->id)
        ->set('validationNotes', 'Seluruh data log diverifikasi tertib dan lengkap oleh Ka.KPLP.')
        ->call('validateDaily')
        ->assertSet('showReviewModal', false)
        ->assertSee('berhasil divalidasi dan dikunci');

    $val->refresh();
    expect($val->status)->toBe(ValidationStatus::VALIDATED);
    expect($val->validated_by)->toBe($validator->id);
    expect($val->validated_at)->not->toBeNull();
    expect($val->isLocked())->toBeTrue();
    expect($val->notes)->toBe('Seluruh data log diverifikasi tertib dan lengkap oleh Ka.KPLP.');

    // Buktikan seluruh log pada tanggal tersebut sekarang memiliki validation_id dan terkunci
    foreach ($logs as $log) {
        $log->refresh();
        expect($log->validation_id)->toBe($val->id);
        expect($log->isLocked())->toBeTrue();
    }
});

test('validator menolak validasi harian WAJIB mengisi catatan alasan penolakan (AC M7)', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();
    $targetDate = Carbon::today()->subDays(3)->toDateString();

    $val = DailyValidation::create([
        'date' => $targetDate,
        'status' => ValidationStatus::PENDING,
    ]);

    $this->actingAs($validator);

    // 1. Coba tolak dengan catatan kosong -> harus gagal validasi
    Livewire::test(ValidationIndex::class)
        ->call('openReviewModal', $val->id)
        ->call('showRejectForm')
        ->set('rejectionNotes', '')
        ->call('rejectDaily')
        ->assertHasErrors(['rejectionNotes' => 'required']);

    // 2. Coba tolak dengan catatan kurang dari 5 karakter -> harus gagal
    Livewire::test(ValidationIndex::class)
        ->call('openReviewModal', $val->id)
        ->call('showRejectForm')
        ->set('rejectionNotes', 'bad')
        ->call('rejectDaily')
        ->assertHasErrors(['rejectionNotes' => 'min']);

    $val->refresh();
    expect($val->status)->toBe(ValidationStatus::PENDING);
});

test('validator dapat menolak validasi harian dengan catatan alasan yang valid', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();
    $targetDate = Carbon::today()->subDays(3)->toDateString();

    $val = DailyValidation::create([
        'date' => $targetDate,
        'status' => ValidationStatus::PENDING,
    ]);

    $this->actingAs($validator);

    Livewire::test(ValidationIndex::class)
        ->call('openReviewModal', $val->id)
        ->call('showRejectForm')
        ->set('rejectionNotes', 'Terdapat anomali STILL_INSIDE yang belum diklarifikasi oleh regu pengamanan.')
        ->call('rejectDaily')
        ->assertSet('showReviewModal', false)
        ->assertSee('ditandai ditolak');

    $val->refresh();
    expect($val->status)->toBe(ValidationStatus::REJECTED);
    expect($val->validated_by)->toBe($validator->id);
    expect($val->notes)->toBe('Terdapat anomali STILL_INSIDE yang belum diklarifikasi oleh regu pengamanan.');
});

test('penguncian log tervalidasi mencegah penandaan manual saveFlag di layar scan P2U', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();
    $p2uOfficer = User::role(UserRole::PETUGAS_P2U->value)->first();

    $lockedDate = Carbon::today()->subDays(4)->toDateString();

    $val = DailyValidation::create([
        'date' => $lockedDate,
        'status' => ValidationStatus::VALIDATED,
        'validated_by' => $validator->id,
        'validated_at' => now(),
    ]);

    $log = PhoneLog::create([
        'raw_token' => 'SPION-LOCKED-01',
        'direction' => Direction::IN,
        'scanned_at' => Carbon::parse($lockedDate)->setHour(8),
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
        'validation_id' => $val->id,
    ]);

    expect($log->isLocked())->toBeTrue();

    // Petugas P2U mencoba menandai masalah pada log yang sudah terkunci
    $this->actingAs($p2uOfficer);

    Livewire::test(ScanIndex::class)
        ->set('screenState', 'RESULT')
        ->set('resultData', [
            'log_id' => $log->id,
            'color' => 'green',
            'message' => 'PEMERIKSAAN BERHASIL',
            'anomalyLabel' => null,
            'timestamp' => '08:00:00',
        ])
        ->set('targetLogId', $log->id)
        ->set('showFlagModal', true)
        ->set('flagNotes', 'Mencoba menandai log yang sudah tervalidasi')
        ->call('saveFlag')
        ->assertSee('Log pemindaian pada tanggal ini telah divalidasi dan dikunci');

    $log->refresh();
    expect($log->inspection_result)->toBe(InspectionResult::OK);
    expect($log->anomaly_type)->toBeNull();
});

test('rekapitulasi yang telah divalidasi tidak dapat divalidasi ulang', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();
    $targetDate = Carbon::today()->subDays(6)->toDateString();

    $val = DailyValidation::create([
        'date' => $targetDate,
        'status' => ValidationStatus::VALIDATED,
        'validated_by' => $validator->id,
        'validated_at' => now()->subDay(),
        'notes' => 'Validasi awal sudah selesai.',
    ]);

    $this->actingAs($validator);

    Livewire::test(ValidationIndex::class)
        ->call('openReviewModal', $val->id)
        ->set('validationNotes', 'Coba validasi ulang')
        ->call('validateDaily')
        ->assertSee('Rekapitulasi tanggal ini sudah divalidasi');

    $val->refresh();
    expect($val->notes)->toBe('Validasi awal sudah selesai.');
});

test('aktivitas validasi dan penolakan harian tercatat dalam Spatie Activitylog', function () {
    $validator = User::role(UserRole::VALIDATOR->value)->first();
    $targetDate = Carbon::today()->subDays(7)->toDateString();

    $val = DailyValidation::create([
        'date' => $targetDate,
        'status' => ValidationStatus::PENDING,
    ]);

    $this->actingAs($validator);

    Livewire::test(ValidationIndex::class)
        ->call('openReviewModal', $val->id)
        ->set('validationNotes', 'Audit test validasi')
        ->call('validateDaily');

    $activity = Activity::where('log_name', 'validations')
        ->where('subject_id', $val->id)
        ->latest()
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($validator->id);
    expect($activity->description)->toContain("Ka.KPLP memvalidasi dan mengunci rekapitulasi harian tanggal {$targetDate}");
});
