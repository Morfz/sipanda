<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('super_admin dan admin_spion dapat mengakses halaman kelola pengguna, peran lain ditolak 403', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $adminSpion = User::where('email', 'operator@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();
    $pimpinan = User::where('email', 'kalapas@spion.local')->first();
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);

    // Diizinkan: 200 OK
    $this->actingAs($superAdmin)->get(route('users.index'))->assertOk();
    $this->actingAs($adminSpion)->get(route('users.index'))->assertOk();

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get(route('users.index'))->assertStatus(403);
    $this->actingAs($validator)->get(route('users.index'))->assertStatus(403);
    $this->actingAs($pimpinan)->get(route('users.index'))->assertStatus(403);
    $this->actingAs($pegawai)->get(route('users.index'))->assertStatus(403);
});

test('super_admin dapat membuat pengguna baru dengan peran apapun dan mencatat activity log', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();

    $response = $this->actingAs($superAdmin)->post(route('users.store'), [
        'name' => 'Petugas Baru P2U',
        'email' => 'p2u_baru@spion.local',
        'username' => 'petugas_baru',
        'nip' => '199201012020011005',
        'role' => UserRole::PETUGAS_P2U->value,
        'password' => 'PasswordBaru2026!',
        'must_change_password' => 1,
    ]);

    $response->assertRedirect(route('users.index'));
    $response->assertSessionHas('status');

    $newUser = User::where('email', 'p2u_baru@spion.local')->first();
    expect($newUser)->not->toBeNull();
    expect($newUser->hasRole(UserRole::PETUGAS_P2U->value))->toBeTrue();
    expect($newUser->is_active)->toBeTrue();
    expect($newUser->must_change_password)->toBeTrue();

    // Verifikasi audit activity log
    $customActivity = Activity::where('description', 'like', '%Membuat akun petugas baru%')->first();
    expect($customActivity)->not->toBeNull();
    expect($customActivity->causer_id)->toBe($superAdmin->id);
});

test('admin_spion tidak boleh membuat pengguna dengan peran super_admin (403)', function () {
    $adminSpion = User::where('email', 'operator@spion.local')->first();

    $response = $this->actingAs($adminSpion)->post(route('users.store'), [
        'name' => 'Upaya Buat Super Admin',
        'email' => 'fake_super@spion.local',
        'username' => 'fakesuper',
        'role' => UserRole::SUPER_ADMIN->value,
        'password' => 'PasswordBaru2026!',
    ]);

    $response->assertStatus(403);
    expect(User::where('email', 'fake_super@spion.local')->exists())->toBeFalse();
});

test('admin_spion tidak boleh mengedit atau mengubah data akun super_admin (403)', function () {
    $adminSpion = User::where('email', 'operator@spion.local')->first();
    $superAdmin = User::where('email', 'admin@spion.local')->first();

    // Akses form edit ditolak 403
    $this->actingAs($adminSpion)
        ->get(route('users.edit', $superAdmin))
        ->assertStatus(403);

    // Kirim pembaruan data ditolak 403
    $this->actingAs($adminSpion)
        ->put(route('users.update', $superAdmin), [
            'name' => 'Nama Diretas',
            'email' => 'hacked@spion.local',
            'role' => UserRole::PETUGAS_P2U->value,
        ])
        ->assertStatus(403);
});

test('admin_spion tidak boleh menonaktifkan atau mereset sandi akun super_admin (403)', function () {
    $adminSpion = User::where('email', 'operator@spion.local')->first();
    $superAdmin = User::where('email', 'admin@spion.local')->first();

    // Toggle status ditolak 403
    $this->actingAs($adminSpion)
        ->patch(route('users.toggle-status', $superAdmin))
        ->assertStatus(403);

    expect($superAdmin->fresh()->is_active)->toBeTrue();

    // Reset password ditolak 403
    $this->actingAs($adminSpion)
        ->post(route('users.reset-password', $superAdmin))
        ->assertStatus(403);
});

test('pengguna tidak dapat menonaktifkan akun miliknya sendiri', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();

    $response = $this->actingAs($superAdmin)
        ->patch(route('users.toggle-status', $superAdmin));

    $response->assertSessionHas('error');
    expect($superAdmin->fresh()->is_active)->toBeTrue();
});

test('admin dapat menonaktifkan akun dan akun nonaktif ditolak saat login', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $targetUser = User::where('email', 'p2u@spion.local')->first();

    // Nonaktifkan akun target
    $this->actingAs($superAdmin)
        ->patch(route('users.toggle-status', $targetUser))
        ->assertSessionHas('status');

    expect($targetUser->fresh()->is_active)->toBeFalse();

    // Logout admin
    auth()->logout();

    // Upaya login akun yang nonaktif harus gagal
    $response = $this->post('/login', [
        'email' => 'p2u@spion.local',
        'password' => 'PasswordSPION2026!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors(['email']);
});

test('reset kata sandi menghasilkan sandi sementara dan mewajibkan ganti sandi saat login', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $targetUser = User::where('email', 'p2u@spion.local')->first();

    // Reset sandi
    $response = $this->actingAs($superAdmin)
        ->post(route('users.reset-password', $targetUser), [
            'temporary_password' => 'SandiBaruSementara2026!',
        ]);

    $response->assertSessionHas('temp_password', 'SandiBaruSementara2026!');
    expect($targetUser->fresh()->must_change_password)->toBeTrue();

    // Logout admin
    auth()->logout();

    // User login menggunakan sandi sementara
    $loginResponse = $this->post('/login', [
        'login' => 'p2u@spion.local',
        'password' => 'SandiBaruSementara2026!',
    ]);

    $this->assertAuthenticatedAs($targetUser);
    // Diarahkan langsung ke halaman profil untuk ganti kata sandi
    $loginResponse->assertRedirect(route('profile.edit'));
    $loginResponse->assertSessionHas('warning');

    // User memperbarui kata sandinya
    $this->put(route('password.update'), [
        'current_password' => 'SandiBaruSementara2026!',
        'password' => 'KataSandiTetapBaru2026!',
        'password_confirmation' => 'KataSandiTetapBaru2026!',
    ])->assertRedirect();

    expect($targetUser->fresh()->must_change_password)->toBeFalse();
});

test('log aktivitas kelola pengguna tidak pernah menyimpan kata sandi sementara maupun hash kata sandi', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $targetUser = User::where('email', 'p2u@spion.local')->first();

    $secretTemp = 'RahasiaSuperKetat2026!';

    // Reset sandi
    $this->actingAs($superAdmin)
        ->post(route('users.reset-password', $targetUser), [
            'temporary_password' => $secretTemp,
        ]);

    $allActivities = Activity::where('subject_id', $targetUser->id)->get();
    expect($allActivities)->not->toBeEmpty();

    foreach ($allActivities as $act) {
        $encoded = json_encode($act->toArray());
        // Tidak boleh memuat teks polos kata sandi
        expect($encoded)->not->toContain($secretTemp);
        // Tidak boleh memuat hash password baru di deskripsi atau properti log
        expect($act->description)->not->toContain('$2y$');
        if (isset($act->properties['attributes']['password'])) {
            throw new \Exception('Hash password terdeteksi disimpan di properti activity log!');
        }
    }
});

test('login dapat dilakukan menggunakan username atau NIP', function () {
    $targetUser = User::where('email', 'p2u@spion.local')->first();
    $targetUser->update([
        'username' => 'staf_p2u_custom',
        'nip' => '199506062018011006',
    ]);

    // 1. Login menggunakan username
    $this->post('/login', [
        'login' => 'staf_p2u_custom',
        'password' => 'PasswordSPION2026!',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($targetUser);
    auth()->logout();

    // 2. Login menggunakan NIP
    $this->post('/login', [
        'login' => '199506062018011006',
        'password' => 'PasswordSPION2026!',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($targetUser);
});
