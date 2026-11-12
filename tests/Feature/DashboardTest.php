<?php

use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('tamu tidak terautentikasi dialihkan ke halaman login saat mengakses /dashboard', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

test('seluruh peran terautentikasi yang diizinkan dapat mengakses dashboard monitoring M6', function () {
    $roles = [
        UserRole::SUPER_ADMIN->value,
        UserRole::ADMIN_SPION->value,
        UserRole::PETUGAS_P2U->value,
        UserRole::VALIDATOR->value,
        UserRole::PIMPINAN->value,
    ];

    foreach ($roles as $roleName) {
        $user = User::role($roleName)->first();
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeLivewire(DashboardIndex::class);
    }

    // Role pegawai ditolak 403
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);
    $this->actingAs($pegawai)->get('/dashboard')->assertForbidden();
});

test('komponen livewire dashboard menghitung angka metrik kartu yang cocok persis dengan data log dan handphone (AC M6)', function () {
    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();

    // 1. Siapkan Pegawai
    $emp1 = Employee::create([
        'nip' => '198501012010011001',
        'full_name' => 'Budi Santoso',
        'position' => 'Staf Pengamanan',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $emp2 = Employee::create([
        'nip' => '198602022010011002',
        'full_name' => 'Siti Rahmawati',
        'position' => 'Staf Kamtib',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    // 2. Siapkan Handphone (1 inside, 1 outside)
    $phone1 = Phone::create([
        'employee_id' => $emp1->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S23',
        'color' => 'Hitam',
        'qr_token' => 'SPION-TEST-INSIDE-01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
        'registered_at' => now(),
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    $phone2 = Phone::create([
        'employee_id' => $emp2->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
        'color' => 'Biru',
        'qr_token' => 'SPION-TEST-OUTSIDE-02',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    // 3. Siapkan Log Scan Hari Ini: 3 Masuk (IN) dan 2 Keluar (OUT)
    for ($i = 0; $i < 3; $i++) {
        PhoneLog::create([
            'phone_id' => $phone1->id,
            'employee_id' => $emp1->id,
            'raw_token' => $phone1->qr_token,
            'direction' => Direction::IN,
            'scanned_at' => now(),
            'scanned_by' => $admin->id,
            'post' => 'P2U',
            'inspection_result' => InspectionResult::OK,
        ]);
    }

    for ($i = 0; $i < 2; $i++) {
        PhoneLog::create([
            'phone_id' => $phone2->id,
            'employee_id' => $emp2->id,
            'raw_token' => $phone2->qr_token,
            'direction' => Direction::OUT,
            'scanned_at' => now(),
            'scanned_by' => $admin->id,
            'post' => 'P2U',
            'inspection_result' => InspectionResult::OK,
        ]);
    }

    // 4. Siapkan 1 Anomali Terbuka dan 1 Anomali Tertangani
    Violation::create([
        'employee_id' => $emp1->id,
        'phone_id' => $phone1->id,
        'type' => 'MANUAL_FLAG',
        'description' => 'Fisik HP tergores',
        'status' => 'open',
    ]);

    Violation::create([
        'employee_id' => $emp2->id,
        'phone_id' => $phone2->id,
        'type' => 'DOUBLE_SCAN',
        'description' => 'Scan ganda tidak disengaja',
        'status' => 'handled',
        'handled_by' => $admin->id,
        'handled_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test(DashboardIndex::class)
        ->assertViewHas('metrics', function ($metrics) {
            return $metrics['inside_count'] === 1
                && $metrics['in_today_count'] === 3
                && $metrics['out_today_count'] === 2
                && $metrics['open_anomalies_count'] === 1
                && $metrics['registered_percent'] === 100.0;
        });
});

test('komponen dashboard menghasilkan dataset grafik tren 30 hari, distribusi unit, dan jam tersibuk', function () {
    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();
    $this->actingAs($admin);

    Livewire::test(DashboardIndex::class)
        ->assertViewHas('dailyTrend', function ($trend) {
            return isset($trend['labels']) && count($trend['labels']) === 30
                && isset($trend['in']) && count($trend['in']) === 30
                && isset($trend['out']) && count($trend['out']) === 30;
        })
        ->assertViewHas('unitDistribution', function ($units) {
            return isset($units['labels']) && in_array('KPLP', $units['labels'])
                && isset($units['data']) && count($units['data']) === count($units['labels']);
        })
        ->assertViewHas('busiestHours', function ($hours) {
            return isset($hours['labels']) && count($hours['labels']) === 15 // 06:00 s.d. 20:00
                && isset($hours['data']) && count($hours['data']) === 15;
        });
});

test('komponen dashboard menampilkan 10 log scan terbaru dan anomali terbuka', function () {
    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();

    $emp = Employee::create([
        'nip' => '198801012012011001',
        'full_name' => 'Ahmad Fathoni',
        'position' => 'Anggota Jaga',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Oppo',
        'model' => 'Reno 8',
        'color' => 'Hitam',
        'qr_token' => 'SPION-TEST-REC-01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    // Buat 12 log untuk membuktikan hanya 10 yang diambil
    for ($i = 1; $i <= 12; $i++) {
        PhoneLog::create([
            'phone_id' => $phone->id,
            'employee_id' => $emp->id,
            'raw_token' => $phone->qr_token,
            'direction' => Direction::IN,
            'scanned_at' => now()->subMinutes(15 - $i),
            'scanned_by' => $admin->id,
            'post' => 'P2U',
            'inspection_result' => InspectionResult::OK,
            'notes' => "Log ke-{$i}",
        ]);
    }

    $openViolation = Violation::create([
        'employee_id' => $emp->id,
        'phone_id' => $phone->id,
        'type' => 'UNKNOWN_QR',
        'description' => 'QR asing dipindai di P2U',
        'status' => 'open',
    ]);

    $this->actingAs($admin);

    Livewire::test(DashboardIndex::class)
        ->assertViewHas('recentLogs', function ($logs) {
            return $logs->count() === 10;
        })
        ->assertViewHas('openAnomalies', function ($anomalies) use ($openViolation) {
            return $anomalies->contains('id', $openViolation->id)
                && $anomalies->every(fn ($a) => $a->status === 'open');
        });
});

test('petugas dapat menindaklanjuti kasus anomali terbuka melalui modal penanganan', function () {
    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();

    $violation = Violation::create([
        'type' => 'MANUAL_FLAG',
        'description' => 'Fisik HP retak pada layar utama',
        'status' => 'open',
    ]);

    $this->actingAs($admin);

    Livewire::test(DashboardIndex::class)
        ->assertSet('showHandleModal', false)
        ->call('openHandleModal', $violation->id)
        ->assertSet('showHandleModal', true)
        ->assertSet('selectedViolationId', $violation->id)
        ->set('handleNotes', 'Telah dilakukan pemeriksaan fisik lanjutan, perangkat terkonfirmasi milik pegawai dan aman.')
        ->call('saveHandleViolation')
        ->assertSet('showHandleModal', false)
        ->assertSee('Kasus anomali berhasil ditandai telah ditangani.');

    $violation->refresh();
    expect($violation->status)->toBe('handled');
    expect($violation->handled_by)->toBe($admin->id);
    expect($violation->notes)->toBe('Telah dilakukan pemeriksaan fisik lanjutan, perangkat terkonfirmasi milik pegawai dan aman.');
    expect($violation->handled_at)->not->toBeNull();
});

test('penanganan anomali mewajibkan catatan tindak lanjut minimal 3 karakter', function () {
    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();

    $violation = Violation::create([
        'type' => 'STILL_INSIDE',
        'description' => 'HP tertinggal saat tutup hari',
        'status' => 'open',
    ]);

    $this->actingAs($admin);

    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $violation->id)
        ->set('handleNotes', '')
        ->call('saveHandleViolation')
        ->assertHasErrors(['handleNotes' => 'required']);

    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $violation->id)
        ->set('handleNotes', 'ok')
        ->call('saveHandleViolation')
        ->assertHasErrors(['handleNotes' => 'min']);

    expect($violation->fresh()->status)->toBe('open');
});

test('pengguna dapat mengalihkan status polling auto-refresh', function () {
    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();
    $this->actingAs($admin);

    Livewire::test(DashboardIndex::class)
        ->assertSet('isPollingActive', true)
        ->call('togglePolling')
        ->assertSet('isPollingActive', false)
        ->call('togglePolling')
        ->assertSet('isPollingActive', true);
});

test('rute json charts-data mengembalikan 200 dan struktur data lengkap untuk seluruh role yang berhak', function () {
    $roles = [
        UserRole::SUPER_ADMIN->value,
        UserRole::ADMIN_SPION->value,
        UserRole::PETUGAS_P2U->value,
        UserRole::VALIDATOR->value,
        UserRole::PIMPINAN->value,
    ];

    foreach ($roles as $roleName) {
        $user = User::role($roleName)->first();
        $response = $this->actingAs($user)->getJson(route('dashboard.charts.data'));

        $response->assertOk()
            ->assertJsonStructure([
                'trend' => ['labels', 'masuk', 'keluar'],
                'units' => ['labels', 'values'],
                'hours' => ['labels', 'values'],
                'generated_at',
            ]);

        $data = $response->json();
        expect($data['trend']['labels'])->toBeArray();
        expect($data['trend']['masuk'])->toBeArray();
        expect($data['trend']['keluar'])->toBeArray();
        expect($data['units']['labels'])->toBeArray();
        expect($data['units']['values'])->toBeArray();
        expect($data['hours']['labels'])->toBeArray();
        expect($data['hours']['values'])->toBeArray();
        expect($data['generated_at'])->toBeString();
    }
});

test('rute json charts-data menolak tamu 302 dan menolak peran pegawai 403', function () {
    // 1. Tamu dialihkan ke login
    $guestResponse = $this->get(route('dashboard.charts.data'));
    $guestResponse->assertRedirect('/login');

    // 2. Peran Pegawai ditolak 403
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);
    $response = $this->actingAs($pegawai)->get(route('dashboard.charts.data'));
    $response->assertForbidden();
});

test('rute json charts-data mengembalikan struktur valid saat basis data kosong', function () {
    // Bersihkan data log dan phone
    PhoneLog::query()->delete();
    Phone::query()->delete();
    Cache::flush();

    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();
    $response = $this->actingAs($admin)->getJson(route('dashboard.charts.data'));

    $response->assertOk()
        ->assertJsonStructure([
            'trend' => ['labels', 'masuk', 'keluar'],
            'units' => ['labels', 'values'],
            'hours' => ['labels', 'values'],
            'generated_at',
        ]);

    $data = $response->json();
    expect(array_sum($data['trend']['masuk']))->toBe(0);
    expect(array_sum($data['trend']['keluar']))->toBe(0);
    expect(array_sum($data['units']['values']))->toBe(0);
    expect(array_sum($data['hours']['values']))->toBe(0);
});

test('markup dashboard mengisolasi grafik sebagai pulau js mandiri dengan wire:ignore dan penanganan 3 keadaan layar', function () {
    $admin = User::role(UserRole::SUPER_ADMIN->value)->first();
    $this->actingAs($admin);

    $test = Livewire::test(DashboardIndex::class);
    $html = $test->html();

    // 1. Wadah grafik dilindungi wire:ignore dan memiliki wire:key tetap
    expect($html)->toContain('wire:ignore');
    expect($html)->toContain('wire:key="sipanda-dashboard-charts-island"');

    // 2. TIDAK ada dataset yang diserialisasikan di dalam atribut x-data
    expect($html)->toContain('x-data="sipandaDashboardCharts()"');
    expect($html)->not->toContain('dailyTrend:');
    expect($html)->not->toContain('unitDistribution:');

    // 3. Ketiga canvas terpasang dengan atribut ref yang tepat
    expect($html)->toContain('x-ref="dailyTrendCanvas"');
    expect($html)->toContain('x-ref="unitDistCanvas"');
    expect($html)->toContain('x-ref="busiestHoursCanvas"');

    // 4. Memuat keadaan layar: memuat (skeleton), data kosong, dan gagal memuat (error retry)
    expect($html)->toContain('Memuat data tren...');
    expect($html)->toContain('Belum ada data untuk periode ini');
    expect($html)->toContain('Data grafik gagal dimuat. Coba lagi.');
    expect($html)->toContain('Coba Lagi');

    // 5. Tombol jeda/lanjut memiliki wire:loading.attr="disabled" untuk proteksi spam klik
    expect($html)->toContain('wire:click="togglePolling"');
    expect($html)->toContain('wire:loading.attr="disabled"');

    // 6. Verifikasi bundle javascript memuat rute JSON dan fungsi siklus hidup mandiri
    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();
    $manifest = json_decode(file_get_contents($manifestPath), true);
    $jsFile = public_path('build/' . $manifest['resources/js/app.js']['file']);
    expect(file_exists($jsFile))->toBeTrue();
    $jsContent = file_get_contents($jsFile);
    expect($jsContent)->toContain('/dashboard/charts-data');
    expect($jsContent)->toContain('renderOrUpdate');
});
