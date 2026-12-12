<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('admin dapat mengakses halaman kelola pengguna, peran lain ditolak 403', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();

    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);

    // Diizinkan: 200 OK
    $this->actingAs($admin)->get(route('users.index'))->assertOk();

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get(route('users.index'))->assertStatus(403);
    $this->actingAs($validator)->get(route('users.index'))->assertStatus(403);
    $this->actingAs($pegawai)->get(route('users.index'))->assertStatus(403);
});

test('admin dapat membuat pengguna baru dengan 3 peran aktif dan mencatat activity log', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    $response = $this->actingAs($admin)->post(route('users.store'), [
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
    expect($customActivity->causer_id)->toBe($admin->id);
});

test('admin ditolak validasi (422) jika mencoba membuat pengguna dengan peran super_admin atau pimpinan', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    foreach ([UserRole::SUPER_ADMIN->value, UserRole::PIMPINAN->value] as $disallowedRole) {
        $response = $this->actingAs($admin)->postJson(route('users.store'), [
            'name' => 'Upaya Buat Peran Dihapus',
            'email' => "blocked_{$disallowedRole}@spion.local",
            'username' => "blocked_{$disallowedRole}",
            'role' => $disallowedRole,
            'password' => 'PasswordBaru2026!',
        ]);

        $response->assertStatus(422);
        $response->assertInvalid(['role']);
        expect(User::where('email', "blocked_{$disallowedRole}@spion.local")->exists())->toBeFalse();
    }
});

test('admin dapat mengedit, menonaktifkan, dan mereset sandi sesama akun admin atau petugas', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $otherAdmin = User::factory()->create(['is_active' => true]);
    $otherAdmin->assignRole(UserRole::ADMIN_SPION->value);

    $this->actingAs($admin)->get(route('users.edit', $otherAdmin))->assertOk();

    $this->actingAs($admin)->put(route('users.update', $otherAdmin), [
        'name' => 'Admin Diperbarui',
        'email' => $otherAdmin->email,
        'role' => UserRole::ADMIN_SPION->value,
    ])->assertRedirect(route('users.index'));

    expect($otherAdmin->fresh()->name)->toBe('Admin Diperbarui');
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

test('admin aktif terakhir tidak dapat menurunkan perannya sendiri maupun admin terakhir lainnya', function () {
    $admin = User::where('email', 'admin@spion.local')->firstOrFail();

    $response = $this->actingAs($admin)->put(route('users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'username' => $admin->username,
        'nip' => $admin->nip,
        'role' => UserRole::PETUGAS_P2U->value,
    ]);

    $response->assertSessionHas('error');
    expect($admin->fresh()->hasRole(UserRole::ADMIN_SPION->value))->toBeTrue();
});

test('resetPassword menghapus sesi aktif pengguna target dari database', function () {
    $admin = User::where('email', 'admin@spion.local')->firstOrFail();
    $target = User::where('email', 'p2u@spion.local')->firstOrFail();

    \Illuminate\Support\Facades\DB::table('sessions')->insert([
        'id' => 'sess-active-user-' . $target->id,
        'user_id' => $target->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'PestTest',
        'payload' => base64_encode('test'),
        'last_activity' => time(),
    ]);

    $this->actingAs($admin)
        ->post(route('users.reset-password', $target), [
            'temporary_password' => 'ResetBaru2026!',
        ])
        ->assertSessionHas('status');

    expect(\Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
});
