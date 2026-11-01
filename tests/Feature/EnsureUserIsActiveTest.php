<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }

    $this->superAdmin = User::factory()->create([
        'name' => 'Super Admin Real',
        'email' => 'superadmin@spion.test',
        'username' => 'superadmin_real',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $this->targetUser = User::factory()->create([
        'name' => 'Petugas Aktif',
        'email' => 'petugas@spion.test',
        'username' => 'petugas_aktif',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->targetUser->assignRole(UserRole::PETUGAS_P2U->value);
});

test('[T-02] pengguna yang dinonaktifkan saat sesi berjalan otomatis logout dan dialihkan ke login dengan sesi nyata', function () {
    // 1. Login sungguhan via POST /login (BUKAN actingAs)
    $loginResponse = $this->post('/login', [
        'email' => $this->targetUser->email,
        'password' => 'Password123!',
    ]);
    $loginResponse->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($this->targetUser);

    // 2. Request GET /scan dengan sesi yang sedang berjalan -> 200 OK
    $this->get('/scan')->assertStatus(200);

    // 3. Status akun diubah menjadi nonaktif di basis data
    $this->targetUser->update(['is_active' => false]);

    // 4. Request GET berikutnya menggunakan sesi yang sama
    $response = $this->get('/scan');

    // 5. Wajib dialihkan ke login dengan pesan bahwa akun dinonaktifkan
    $response->assertRedirect(route('login'));
    $this->assertGuest();

    // 6. Cek pesan flash pada halaman login
    $loginPage = $this->get(route('login'));
    $loginPage->assertSee('Akun Anda dinonaktifkan.');
});

test('[T-02] pengguna yang diarsipkan saat sesi berjalan otomatis logout dan dialihkan ke login dengan sesi nyata', function () {
    // 1. Login sungguhan via POST /login
    $this->post('/login', [
        'email' => $this->targetUser->email,
        'password' => 'Password123!',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($this->targetUser);

    // 2. Akun diarsipkan (soft delete) di basis data
    $this->targetUser->delete();

    // 3. Request GET /dashboard dengan sesi yang sama
    $response = $this->get('/dashboard');

    // 4. Wajib dialihkan ke login dan status sesi terinvalidasi
    $response->assertRedirect(route('login'));
    $this->assertGuest();

    $loginPage = $this->get(route('login'));
    $loginPage->assertSee('Akun Anda dinonaktifkan.');
});

test('[T-02] aksi menonaktifkan pengguna menghapus rekaman sesi dari tabel sessions', function () {
    // Simulasikan baris sesi aktif milik targetUser di tabel sessions
    DB::table('sessions')->insert([
        'id' => 'dummy_session_id_123',
        'user_id' => $this->targetUser->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0 Test',
        'payload' => serialize(['user' => $this->targetUser->id]),
        'last_activity' => time(),
    ]);

    expect(DB::table('sessions')->where('user_id', $this->targetUser->id)->count())->toBe(1);

    // Super Admin login dan menonaktifkan targetUser via PATCH /users/{user}/toggle-status
    $this->actingAs($this->superAdmin);
    $response = $this->patch(route('users.toggle-status', $this->targetUser));
    $response->assertRedirect();

    $this->targetUser->refresh();
    expect($this->targetUser->is_active)->toBeFalse();

    // Pastikan baris sesi di tabel sessions telah terhapus
    expect(DB::table('sessions')->where('user_id', $this->targetUser->id)->count())->toBe(0);
});
