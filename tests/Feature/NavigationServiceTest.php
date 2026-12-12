<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RoleAndUserSeeder;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('admin mendapatkan 4 slot utama dan seluruh menu sistem termasuk audit, pengaturan, dan validasi', function () {
    $user = User::where('email', 'admin@spion.local')->first();
    $nav = NavigationService::getMobileNavigation($user);

    $primaryIds = array_column($nav['primary'], 'id');
    expect($primaryIds)->toEqual(['dashboard', 'scan', 'users', 'status']);

    $secondaryIds = array_column($nav['secondary'], 'id');
    expect($secondaryIds)->toContain('employees', 'phones', 'validations', 'logs', 'reports', 'audit', 'settings', 'profile');
});

test('petugas_p2u mendapatkan slot scan, riwayat (logs), dan profil, serta tidak memuat menu terlarang', function () {
    $user = User::where('email', 'p2u@spion.local')->first();
    $nav = NavigationService::getMobileNavigation($user);

    $primaryIds = array_column($nav['primary'], 'id');
    expect($primaryIds)->toEqual(['scan', 'logs', 'profile']);

    // Pastikan short_label logs khusus petugas_p2u adalah 'Riwayat'
    $logItem = collect($nav['primary'])->firstWhere('id', 'logs');
    expect($logItem['short_label'])->toBe('Riwayat');

    $secondaryIds = array_column($nav['secondary'], 'id');
    expect($secondaryIds)->toContain('dashboard');

    // Wajib TIDAK memuat menu administrasi dan pengawasan tinggi
    $forbidden = ['users', 'employees', 'phones', 'validations', 'reports', 'status', 'audit', 'settings'];
    foreach ($forbidden as $item) {
        expect($primaryIds)->not->toContain($item);
        expect($secondaryIds)->not->toContain($item);
    }
});

test('validator mendapatkan dashboard, validasi, log, dan laporan pada bilah bawah', function () {
    $user = User::where('email', 'validator@spion.local')->first();
    $nav = NavigationService::getMobileNavigation($user);

    $primaryIds = array_column($nav['primary'], 'id');
    expect($primaryIds)->toEqual(['dashboard', 'validations', 'logs', 'reports']);

    $secondaryIds = array_column($nav['secondary'], 'id');
    expect($secondaryIds)->toContain('profile');

    // Wajib TIDAK memuat scan atau data master
    $forbidden = ['scan', 'users', 'employees', 'phones', 'status', 'audit', 'settings'];
    foreach ($forbidden as $item) {
        expect($primaryIds)->not->toContain($item);
        expect($secondaryIds)->not->toContain($item);
    }
});

test('getSidebarGroups menyajikan menu terkelompok sesuai izin pengguna', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $sidebar = NavigationService::getSidebarGroups($admin);

    expect(array_keys($sidebar))->toContain('Menu Utama', 'Pos Penjagaan P2U', 'Data Master & HP', 'Pengawasan & Log', 'Sistem & Pemeliharaan', 'Akun');
});
