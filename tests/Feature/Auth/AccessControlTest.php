<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('seeder berhasil menyiapkan seluruh 6 role dan pengguna demo', function () {
    $expectedRoles = [
        UserRole::SUPER_ADMIN->value,
        UserRole::ADMIN_SPION->value,
        UserRole::PETUGAS_P2U->value,
        UserRole::VALIDATOR->value,
        UserRole::PIMPINAN->value,
        UserRole::PEGAWAI->value,
    ];

    foreach ($expectedRoles as $roleName) {
        expect(Role::where('name', $roleName)->exists())->toBeTrue();
    }

    expect(User::where('email', 'admin@spion.local')->first()?->hasRole(UserRole::SUPER_ADMIN->value))->toBeTrue();
    expect(User::where('email', 'operator@spion.local')->first()?->hasRole(UserRole::ADMIN_SPION->value))->toBeTrue();
    expect(User::where('email', 'p2u@spion.local')->first()?->hasRole(UserRole::PETUGAS_P2U->value))->toBeTrue();
    expect(User::where('email', 'validator@spion.local')->first()?->hasRole(UserRole::VALIDATOR->value))->toBeTrue();
    expect(User::where('email', 'kalapas@spion.local')->first()?->hasRole(UserRole::PIMPINAN->value))->toBeTrue();
    expect(User::where('email', 'pegawai@spion.local')->first())->toBeNull();
});

test('seluruh peran yang diizinkan dapat login dan mengakses dashboard utama', function () {
    $emails = [
        'admin@spion.local',
        'operator@spion.local',
        'p2u@spion.local',
        'validator@spion.local',
        'kalapas@spion.local',
    ];

    foreach ($emails as $email) {
        $user = User::where('email', $email)->first();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard Utama');
    }
});

test('petugas_p2u, admin_spion, dan super_admin dapat mengakses layar scan p2u, peran lain ditolak 403', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $operator = User::where('email', 'operator@spion.local')->first();
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);
    $validator = User::where('email', 'validator@spion.local')->first();
    $pimpinan = User::where('email', 'kalapas@spion.local')->first();

    // Diizinkan: 200 OK
    $this->actingAs($p2u)->get('/scan')->assertStatus(200);
    $this->actingAs($operator)->get('/scan')->assertStatus(200);
    $this->actingAs($superAdmin)->get('/scan')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($pegawai)->get('/scan')->assertStatus(403);
    $this->actingAs($validator)->get('/scan')->assertStatus(403);
    $this->actingAs($pimpinan)->get('/scan')->assertStatus(403);
});

test('admin_spion dan super_admin dapat mengelola master pegawai dan registrasi hp, peran lain 403', function () {
    $operator = User::where('email', 'operator@spion.local')->first();
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);

    // Diizinkan: 200 OK
    $this->actingAs($operator)->get('/employees')->assertStatus(200);
    $this->actingAs($superAdmin)->get('/employees')->assertStatus(200);
    $this->actingAs($operator)->get('/phones')->assertStatus(200);
    $this->actingAs($superAdmin)->get('/phones')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get('/employees')->assertStatus(403);
    $this->actingAs($p2u)->get('/phones')->assertStatus(403);
    $this->actingAs($pegawai)->get('/employees')->assertStatus(403);
});

test('validator dan super_admin dapat mengakses validasi harian, peran lain 403', function () {
    $validator = User::where('email', 'validator@spion.local')->first();
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $operator = User::where('email', 'operator@spion.local')->first();

    // Diizinkan: 200 OK
    $this->actingAs($validator)->get('/validations')->assertStatus(200);
    $this->actingAs($superAdmin)->get('/validations')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get('/validations')->assertStatus(403);
    $this->actingAs($operator)->get('/validations')->assertStatus(403);
});

test('super_admin dan admin_spion dapat mengakses status sistem dan diagnosa m10, peran lain 403', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $operator = User::where('email', 'operator@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();

    // Diizinkan: 200 OK
    $this->actingAs($superAdmin)->get('/system/status')->assertStatus(200);
    $this->actingAs($operator)->get('/system/status')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($validator)->get('/system/status')->assertStatus(403);
    $this->actingAs($p2u)->get('/system/status')->assertStatus(403);
});

test('peran yang berhak dapat mengakses log keluar-masuk M5, peran pegawai ditolak 403', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $operator = User::where('email', 'operator@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();
    $pimpinan = User::where('email', 'kalapas@spion.local')->first();
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);

    // Diizinkan: 200 OK
    $this->actingAs($superAdmin)->get('/logs')->assertStatus(200);
    $this->actingAs($operator)->get('/logs')->assertStatus(200);
    $this->actingAs($p2u)->get('/logs')->assertStatus(200);
    $this->actingAs($validator)->get('/logs')->assertStatus(200);
    $this->actingAs($pimpinan)->get('/logs')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($pegawai)->get('/logs')->assertStatus(403);
});

test('gagal login 5 kali berturut-turut memicu rate limiting (throttle)', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'admin@spion.local',
            'password' => 'KataSandiSalah!',
        ]);
    }

    // Upaya ke-6 harus ditolak oleh rate limiter (throttled)
    $response = $this->post('/login', [
        'email' => 'admin@spion.local',
        'password' => 'KataSandiSalah!',
    ]);

    $response->assertSessionHasErrors('email');
    $errors = session('errors')->get('email');
    expect($errors[0])->toContain('Terlalu banyak percobaan masuk');
});
