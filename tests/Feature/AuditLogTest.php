<?php

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->admin     = User::where('username', 'admin')->first();
    $this->p2u       = User::where('username', 'p2u')->first();
    $this->validator = User::where('username', 'validator')->first();
});

test('halaman audit trail hanya dapat diakses oleh admin', function () {
    $this->get(route('system.audit'))
        ->assertRedirect(route('login'));

    $this->actingAs($this->p2u)
        ->get(route('system.audit'))
        ->assertStatus(403);

    $this->actingAs($this->validator)
        ->get(route('system.audit'))
        ->assertStatus(403);

    $this->actingAs($this->admin)
        ->get(route('system.audit'))
        ->assertStatus(200);
});

test('audit log menampilkan rekaman aktivitas dan filter berfungsi', function () {
    $this->actingAs($this->admin);

    // Buat beberapa log aktivitas buatan
    activity('settings')
        ->causedBy($this->admin)
        ->withProperties(['key' => 'institution_name', 'attributes' => ['value' => 'Lapas Baru']])
        ->log('Pengaturan nama instansi diubah');

    activity('employees')
        ->causedBy($this->admin)
        ->withProperties(['attributes' => ['name' => 'Budi Santoso']])
        ->log('Pegawai baru didaftarkan');

    Livewire::test(\App\Livewire\System\AuditLog::class)
        ->assertSee('Pengaturan nama instansi diubah')
        ->assertSee('Pegawai baru didaftarkan')
        ->set('logName', 'settings')
        ->assertSee('Pengaturan nama instansi diubah')
        ->assertDontSee('Pegawai baru didaftarkan');
});

test('modal rincian audit log menampilkan perbandingan nilai lama dan baru', function () {
    $this->actingAs($this->admin);

    $activity = activity('settings')
        ->causedBy($this->admin)
        ->withProperties([
            'old' => ['value' => 'Nilai Lama'],
            'attributes' => ['value' => 'Nilai Baru'],
        ])
        ->log('Perubahan nilai pengaturan');

    Livewire::test(\App\Livewire\System\AuditLog::class)
        ->call('viewDetails', $activity->id)
        ->assertSet('showDetailModal', true)
        ->assertSee('Rincian Perubahan Data Forensik')
        ->assertSee('Nilai Lama')
        ->assertSee('Nilai Baru')
        ->call('closeDetailModal')
        ->assertSet('showDetailModal', false);
});
