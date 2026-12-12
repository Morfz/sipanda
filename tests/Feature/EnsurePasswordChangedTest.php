<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }

    $this->userMustChange = User::factory()->create([
        'name' => 'Petugas Wajib Ganti Sandi',
        'email' => 'wajibganti@spion.test',
        'username' => 'wajib_ganti',
        'password' => Hash::make('OldPassword123!'),
        'is_active' => true,
        'must_change_password' => true,
    ]);
    $this->userMustChange->assignRole(UserRole::PETUGAS_P2U->value);
});

test('[T-05] pengguna dengan must_change_password=true dialihkan ke form profil saat mengakses dashboard dan scan', function () {
    $this->actingAs($this->userMustChange);

    // Coba akses /dashboard
    $responseDashboard = $this->get('/dashboard');
    $responseDashboard->assertRedirect(route('profile.edit'));
    $responseDashboard->assertSessionHas('warning');

    // Coba akses /scan
    $responseScan = $this->get('/scan');
    $responseScan->assertRedirect(route('profile.edit'));
});

test('[T-05] pengguna dengan must_change_password=true dapat mengakses form ganti sandi dan endpoint yang dikecualikan', function () {
    $this->actingAs($this->userMustChange);

    // Form ganti sandi / profile dapat dibuka
    $this->get('/profile')->assertStatus(200);

    // Endpoint healthcheck /up dapat diakses
    $this->get('/up')->assertStatus(200);

    // Aksi logout tetap dapat diakses
    $logoutResponse = $this->post('/logout');
    $logoutResponse->assertRedirect('/');
    $this->assertGuest();
});

test('[T-05] flag must_change_password menjadi false setelah pengguna berhasil memperbarui kata sandi', function () {
    $this->actingAs($this->userMustChange);

    // Kirim pembaruan kata sandi
    $response = $this->put(route('password.update'), [
        'current_password' => 'OldPassword123!',
        'password' => 'NewPasswordSecure123!',
        'password_confirmation' => 'NewPasswordSecure123!',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    // Verifikasi flag di basis data telah dihapus (false)
    $this->userMustChange->refresh();
    expect($this->userMustChange->must_change_password)->toBeFalse();
    expect(Hash::check('NewPasswordSecure123!', $this->userMustChange->password))->toBeTrue();

    // Setelah ganti kata sandi, akses ke /dashboard dan /scan kini diizinkan (200 OK)
    $this->get('/dashboard')->assertStatus(200);
    $this->get('/scan')->assertStatus(200);
});

test('[T-05] pengguna dengan must_change_password=true diblokir pada permintaan POST /livewire/update', function () {
    $this->actingAs($this->userMustChange)
        ->post('/livewire/update', ['components' => []])
        ->assertRedirect(route('profile.edit'));
});
