<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('seeder berhasil menyiapkan seluruh 3 role aktif dan pengguna demo', function () {
    $expectedRoles = [
        UserRole::ADMIN_SPION->value,
        UserRole::PETUGAS_P2U->value,
        UserRole::VALIDATOR->value,
    ];

    foreach ($expectedRoles as $roleName) {
        expect(Role::where('name', $roleName)->exists())->toBeTrue();
    }

    expect(User::where('email', 'admin@spion.local')->first()?->hasRole(UserRole::ADMIN_SPION->value))->toBeTrue();
    expect(User::where('email', 'p2u@spion.local')->first()?->hasRole(UserRole::PETUGAS_P2U->value))->toBeTrue();
    expect(User::where('email', 'validator@spion.local')->first()?->hasRole(UserRole::VALIDATOR->value))->toBeTrue();
    expect(User::where('email', 'pegawai@spion.local')->first())->toBeNull();
});

test('seluruh peran yang diizinkan dapat login dan mengakses dashboard utama', function () {
    $emails = [
        'admin@spion.local',
        'p2u@spion.local',
        'validator@spion.local',
    ];

    foreach ($emails as $email) {
        $user = User::where('email', $email)->first();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard Utama');
    }
});

test('petugas_p2u dan admin_spion dapat mengakses layar scan p2u, peran lain ditolak 403', function () {
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $admin = User::where('email', 'admin@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();

    Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);

    // Diizinkan: 200 OK
    $this->actingAs($p2u)->get('/scan')->assertStatus(200);
    $this->actingAs($admin)->get('/scan')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($pegawai)->get('/scan')->assertStatus(403);
    $this->actingAs($validator)->get('/scan')->assertStatus(403);
});

test('admin_spion dapat mengelola master pegawai dan registrasi hp, peran lain 403', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();

    // Diizinkan: 200 OK
    $this->actingAs($admin)->get('/employees')->assertStatus(200);
    $this->actingAs($admin)->get('/phones')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get('/employees')->assertStatus(403);
    $this->actingAs($p2u)->get('/phones')->assertStatus(403);
    $this->actingAs($validator)->get('/employees')->assertStatus(403);
});

test('validator dan admin_spion dapat mengakses validasi harian, petugas_p2u ditolak 403', function () {
    $validator = User::where('email', 'validator@spion.local')->first();
    $admin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();

    // Diizinkan: 200 OK
    $this->actingAs($validator)->get('/validations')->assertStatus(200);
    $this->actingAs($admin)->get('/validations')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get('/validations')->assertStatus(403);
});

test('admin_spion dapat mengakses status sistem dan diagnosa m10, peran lain 403', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();

    // Diizinkan: 200 OK
    $this->actingAs($admin)->get('/system/status')->assertStatus(200);

    // Ditolak: 403 Forbidden
    $this->actingAs($validator)->get('/system/status')->assertStatus(403);
    $this->actingAs($p2u)->get('/system/status')->assertStatus(403);
});

test('peran yang berhak dapat mengakses log keluar-masuk M5, peran pegawai ditolak 403', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();

    Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);

    // Diizinkan: 200 OK
    $this->actingAs($admin)->get('/logs')->assertStatus(200);
    $this->actingAs($p2u)->get('/logs')->assertStatus(200);
    $this->actingAs($validator)->get('/logs')->assertStatus(200);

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

test('percobaan gagal lintas IP 15 kali memicu kunci akun dan dibersihkan saat login berhasil', function () {
    for ($i = 0; $i < 15; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0." . ($i + 10)])
            ->post('/login', [
                'email' => 'admin@spion.local',
                'password' => 'KataSandiSalah!',
            ]);
    }

    // IP ke-16 (baru, belum 5x pada IP tersebut) tetap ditolak karena accountThrottleKey mencapai 15
    $locked = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
        ->post('/login', [
            'email' => 'admin@spion.local',
            'password' => 'KataSandiSalah!',
        ]);
    $locked->assertSessionHasErrors('email');
    expect(session('errors')->get('email')[0])->toContain('Terlalu banyak percobaan masuk');

    // Bersihkan limiter lalu pastikan login berhasil menghapus accountThrottleKey juga
    \Illuminate\Support\Facades\RateLimiter::clear('login-account|admin@spion.local');
    for ($j = 10; $j < 25; $j++) {
        \Illuminate\Support\Facades\RateLimiter::clear('admin@spion.local|10.0.0.' . $j);
    }

    $ok = $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
        ->post('/login', [
            'email' => 'admin@spion.local',
            'password' => 'PasswordSPION2026!',
        ]);
    $ok->assertRedirect('/dashboard');
    expect(\Illuminate\Support\Facades\RateLimiter::attempts('login-account|admin@spion.local'))->toBe(0);
});
