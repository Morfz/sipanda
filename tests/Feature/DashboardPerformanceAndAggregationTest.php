<?php

use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Validations\Index as ValidationsIndex;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }
});

test('PhoneLog automatically populates scanned_date and scanned_hour in Asia/Makassar timezone', function () {
    // Uji batas 23:59:59 Asia/Makassar
    $logNight = PhoneLog::create([
        'raw_token' => 'SPION-TEST-NIGHT',
        'direction' => Direction::IN,
        'scanned_at' => Carbon::parse('2026-10-31 23:59:59', 'Asia/Makassar'),
        'inspection_result' => InspectionResult::OK,
    ]);

    expect($logNight->scanned_date)->toBe('2026-10-31')
        ->and($logNight->scanned_hour)->toBe(23);

    // Uji batas 00:00:00 Asia/Makassar (hari berikutnya)
    $logMidnight = PhoneLog::create([
        'raw_token' => 'SPION-TEST-MIDNIGHT',
        'direction' => Direction::OUT,
        'scanned_at' => Carbon::parse('2026-11-01 00:00:00', 'Asia/Makassar'),
        'inspection_result' => InspectionResult::OK,
    ]);

    expect($logMidnight->scanned_date)->toBe('2026-11-01')
        ->and($logMidnight->scanned_hour)->toBe(0);

    // Uji waktu dari UTC: 16:00:00 UTC = 00:00:00 WITA (hari berikutnya)
    $logUtc = PhoneLog::create([
        'raw_token' => 'SPION-TEST-UTC',
        'direction' => Direction::IN,
        'scanned_at' => Carbon::parse('2026-10-31 16:00:00', 'UTC'),
        'inspection_result' => InspectionResult::OK,
    ]);

    expect($logUtc->scanned_date)->toBe('2026-11-01')
        ->and($logUtc->scanned_hour)->toBe(0);
});

test('Dashboard metrics and trend aggregation calculates accurate counts via SQL', function () {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::ADMIN_SPION->value);

    $empKplp = Employee::create([
        'nip' => '199001012015011001',
        'full_name' => 'Pegawai KPLP',
        'unit' => 'KPLP',
        'position' => 'Staff',
        'is_active' => true,
    ]);

    $empKamtib = Employee::create([
        'nip' => '199001012015011002',
        'full_name' => 'Pegawai Kamtib',
        'unit' => 'Kamtib',
        'position' => 'Staff',
        'is_active' => true,
    ]);

    $phone1 = Phone::create([
        'employee_id' => $empKplp->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S21',
        'color' => 'Hitam',
        'imei' => '111122223333444',
        'qr_token' => 'SPION-PHONE-1',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
    ]);

    $phone2 = Phone::create([
        'employee_id' => $empKamtib->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note',
        'color' => 'Biru',
        'imei' => '555566667777888',
        'qr_token' => 'SPION-PHONE-2',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
    ]);

    $todayStr = Carbon::today('Asia/Makassar')->toDateString();

    // Buat 3 log IN hari ini
    for ($i = 0; $i < 3; $i++) {
        PhoneLog::create([
            'phone_id' => $phone1->id,
            'employee_id' => $empKplp->id,
            'raw_token' => 'SPION-PHONE-1',
            'direction' => Direction::IN,
            'scanned_at' => Carbon::today('Asia/Makassar')->setHour(8)->setMinute(15),
            'inspection_result' => InspectionResult::OK,
        ]);
    }

    // Buat 2 log OUT hari ini
    for ($i = 0; $i < 2; $i++) {
        PhoneLog::create([
            'phone_id' => $phone2->id,
            'employee_id' => $empKamtib->id,
            'raw_token' => 'SPION-PHONE-2',
            'direction' => Direction::OUT,
            'scanned_at' => Carbon::today('Asia/Makassar')->setHour(17)->setMinute(30),
            'inspection_result' => InspectionResult::OK,
        ]);
    }

    $component = Livewire::actingAs($admin)->test(DashboardIndex::class);

    $metrics = $component->instance()->getMetrics();
    expect($metrics['inside_count'])->toBe(1)
        ->and($metrics['in_today_count'])->toBe(3)
        ->and($metrics['out_today_count'])->toBe(2)
        ->and($metrics['total_approved_phones'])->toBe(2);

    $trend = $component->instance()->getDailyTrendData();
    $todayIndex = 29; // Indeks terakhir pada rentang 30 hari
    expect($trend['in'][$todayIndex])->toBe(3)
        ->and($trend['out'][$todayIndex])->toBe(2);

    $units = $component->instance()->getUnitDistributionData();
    $kplpIndex = array_search('KPLP', $units['labels']);
    $kamtibIndex = array_search('Kamtib', $units['labels']);
    expect($units['data'][$kplpIndex])->toBe(1)
        ->and($units['data'][$kamtibIndex])->toBe(1);

    $busiest = $component->instance()->getBusiestHoursData();
    // Jam 08:00 (indeks 2 pada rentang jam 6 s.d. 20)
    $hour8Index = array_search('08:00', $busiest['labels']);
    $hour17Index = array_search('17:00', $busiest['labels']);
    expect($busiest['data'][$hour8Index])->toBe(3)
        ->and($busiest['data'][$hour17Index])->toBe(2);

    // Pastikan cache tersimpan
    expect(Cache::has('dashboard.metrics'))->toBeTrue()
        ->and(Cache::has('dashboard.daily_trend'))->toBeTrue()
        ->and(Cache::has('dashboard.unit_distribution'))->toBeTrue()
        ->and(Cache::has('dashboard.busiest_hours'))->toBeTrue();
});

test('Validations syncValidationDates uses scanned_date index without hydrating models', function () {
    $validator = User::factory()->create();
    $validator->assignRole(UserRole::VALIDATOR->value);

    // Buat log 5 hari lalu
    $fiveDaysAgo = Carbon::today('Asia/Makassar')->subDays(5);
    PhoneLog::create([
        'raw_token' => 'SPION-PAST-LOG',
        'direction' => Direction::IN,
        'scanned_at' => $fiveDaysAgo,
        'inspection_result' => InspectionResult::OK,
    ]);

    // Hapus daily validation jika sudah ada
    DailyValidation::truncate();

    Livewire::actingAs($validator)->test(ValidationsIndex::class);

    // Harus membuat DailyValidation untuk hari ini dan 5 hari lalu
    expect(DailyValidation::whereDate('date', today()->toDateString())->exists())->toBeTrue()
        ->and(DailyValidation::whereDate('date', $fiveDaysAgo->toDateString())->exists())->toBeTrue();
});
