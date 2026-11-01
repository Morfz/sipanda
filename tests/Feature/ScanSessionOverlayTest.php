<?php

use App\Enums\UserRole;
use App\Livewire\Scan\Index as ScanIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }
});

test('session lifetime is configured to 720 minutes (12-hour guard shift)', function () {
    expect(config('session.lifetime'))->toBe(720);
});

test('scan screen view renders session expired full-screen overlay and hook', function () {
    $p2u = User::factory()->create();
    $p2u->assignRole(UserRole::PETUGAS_P2U->value);

    $component = Livewire::actingAs($p2u)->test(ScanIndex::class);

    $component->assertSee('Sesi berakhir, silakan masuk kembali')
        ->assertSee('Masuk Kembali')
        ->assertSee('x-show="sessionExpired"', false)
        ->assertSee('sessionExpired: false', false)
        ->assertSee('status === 419 || status === 401', false);
});
