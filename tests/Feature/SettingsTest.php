<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->superAdmin = User::where('username', 'superadmin')->first();
    $this->adminSpion = User::where('username', 'operator')->first();
});

test('halaman pengaturan instansi hanya dapat diakses oleh super_admin', function () {
    $this->get(route('system.settings'))
        ->assertRedirect(route('login'));

    $this->actingAs($this->adminSpion)
        ->get(route('system.settings'))
        ->assertStatus(403);

    $this->actingAs($this->superAdmin)
        ->get(route('system.settings'))
        ->assertStatus(200);
});

test('pengaturan berhasil diperbarui dan divalidasi dengan benar', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('institution_name', 'Lapas Narkotika Banjarmasin Updated')
        ->set('max_phones_per_employee', 3)
        ->set('kalapas_name', 'Nama Kalapas Baru, S.H.')
        ->call('saveSettings')
        ->assertSee('Konfigurasi instansi, kop surat, dan batasan HP berhasil disimpan');

    expect(Setting::institutionName())->toBe('Lapas Narkotika Banjarmasin Updated');
    expect(Setting::maxPhonesPerEmployee())->toBe(3);
    expect(Setting::kalapasName())->toBe('Nama Kalapas Baru, S.H.');
});

test('validasi batas maksimal HP per pegawai ditegakkan antara 1 dan 5', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('max_phones_per_employee', 0)
        ->call('saveSettings')
        ->assertHasErrors(['max_phones_per_employee'])
        ->set('max_phones_per_employee', 10)
        ->call('saveSettings')
        ->assertHasErrors(['max_phones_per_employee']);
});
