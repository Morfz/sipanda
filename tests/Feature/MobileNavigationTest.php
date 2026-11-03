<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->superAdmin = User::where('email', 'admin@spion.local')->first();
    $this->adminSpion = User::where('email', 'operator@spion.local')->first();
    $this->petugasP2u = User::where('email', 'p2u@spion.local')->first();
    $this->validator  = User::where('email', 'validator@spion.local')->first();
    $this->pimpinan   = User::where('email', 'kalapas@spion.local')->first();
});

test('meta viewport memuat viewport-fit=cover dan padding bawah safe-area', function () {
    $response = $this->actingAs($this->superAdmin)->get(route('dashboard'));
    $response->assertStatus(200);

    $content = $response->getContent();
    expect($content)->toContain('viewport-fit=cover');
    expect($content)->toContain('env(safe-area-inset-bottom');
});

test('super_admin melihat 4 slot utama di bilah bawah dan menu sisanya di panel lainnya', function () {
    $response = $this->actingAs($this->superAdmin)->get(route('dashboard'));
    $response->assertStatus(200);

    $content = $response->getContent();

    // Verifikasi bilah navigasi bawah ada
    expect($content)->toContain('aria-label="Navigasi Bawah Mobile"');

    // 4 slot utama super_admin: Dashboard, Scan, Pengguna, Status Sistem + Lainnya
    expect($content)->toContain('Dashboard');
    expect($content)->toContain('Scan');
    expect($content)->toContain('Pengguna');
    expect($content)->toContain('Status Sistem');
    expect($content)->toContain('Lainnya');

    // Warna palet resmi
    expect($content)->toContain('#002060');
    expect($content)->toContain('#F8A800');

    // Panel Lainnya memuat menu sisanya dan logout
    expect($content)->toContain('Menu Lainnya');
    expect($content)->toContain('Keluar (Logout)');
});

test('admin_spion melihat slot dashboard, scan, pegawai, dan registrasi hp, serta tidak melihat menu terlarang', function () {
    $response = $this->actingAs($this->adminSpion)->get(route('dashboard'));
    $response->assertStatus(200);

    $content = $response->getContent();

    // Primary slots
    expect($content)->toContain('Pegawai');
    expect($content)->toContain('Registrasi HP');

    // Menu terlarang bagi admin_spion: Validasi Ka.KPLP, Audit Trail, Pengaturan Instansi
    expect($content)->not->toContain('Validasi Ka.KPLP');
    expect($content)->not->toContain('Audit Trail (M9)');
    expect($content)->not->toContain('Pengaturan Instansi');
});

test('petugas_p2u melihat slot scan, riwayat, dan profil, serta tidak melihat menu terlarang', function () {
    $response = $this->actingAs($this->petugasP2u)->get(route('scan'));
    $response->assertStatus(200);

    $content = $response->getContent();

    expect($content)->toContain('Scan');
    expect($content)->toContain('Riwayat');
    expect($content)->toContain('Profil');
    expect($content)->toContain('Lainnya');

    // Menu terlarang bagi petugas_p2u: Kelola Pengguna, Data Pegawai, Registrasi HP, Validasi, Laporan, Status Sistem, Audit Trail, Pengaturan
    $forbidden = [
        'Kelola Pengguna',
        'Data Pegawai',
        'Registrasi &amp; QR HP',
        'Registrasi & QR HP',
        'Validasi Ka.KPLP',
        'Laporan Otomatis (M8)',
        'Status Sistem (M10)',
        'Audit Trail (M9)',
        'Pengaturan Instansi',
    ];

    foreach ($forbidden as $item) {
        expect($content)->not->toContain($item);
    }
});

test('validator melihat slot dashboard, validasi, log, dan laporan, serta tidak melihat menu terlarang', function () {
    $response = $this->actingAs($this->validator)->get(route('dashboard'));
    $response->assertStatus(200);

    $content = $response->getContent();

    expect($content)->toContain('Dashboard');
    expect($content)->toContain('Validasi');
    expect($content)->toContain('Log');
    expect($content)->toContain('Laporan');

    // Menu terlarang bagi validator: Scan, Pengguna, Pegawai, Registrasi HP, Status Sistem, Audit, Pengaturan
    $forbidden = [
        'Layar Scan P2U',
        'Kelola Pengguna',
        'Data Pegawai',
        'Registrasi &amp; QR HP',
        'Registrasi & QR HP',
        'Status Sistem (M10)',
        'Audit Trail (M9)',
        'Pengaturan Instansi',
    ];

    foreach ($forbidden as $item) {
        expect($content)->not->toContain($item);
    }
});

test('pimpinan melihat slot dashboard, laporan, log, dan profil, serta tidak melihat menu terlarang', function () {
    $response = $this->actingAs($this->pimpinan)->get(route('dashboard'));
    $response->assertStatus(200);

    $content = $response->getContent();

    expect($content)->toContain('Dashboard');
    expect($content)->toContain('Laporan');
    expect($content)->toContain('Log');
    expect($content)->toContain('Profil');

    // Menu terlarang bagi pimpinan
    $forbidden = [
        'Layar Scan P2U',
        'Kelola Pengguna',
        'Data Pegawai',
        'Registrasi &amp; QR HP',
        'Registrasi & QR HP',
        'Validasi Ka.KPLP',
        'Status Sistem (M10)',
        'Audit Trail (M9)',
        'Pengaturan Instansi',
    ];

    foreach ($forbidden as $item) {
        expect($content)->not->toContain($item);
    }
});

test('bilah navigasi bawah memiliki target sentuh minimal 44x44 px dan tipografi minimal 11px', function () {
    $response = $this->actingAs($this->superAdmin)->get(route('dashboard'));
    $content = $response->getContent();

    expect($content)->toContain('min-w-[44px]');
    expect($content)->toContain('min-h-[56px]');
    expect($content)->toContain('text-[11px]');
});

test('layout memuat kelas responsif yang benar untuk desktop dan mobile serta css terkompilasi', function () {
    $response = $this->actingAs($this->superAdmin)->get(route('dashboard'));
    $response->assertStatus(200);

    $content = $response->getContent();

    // 1. Sidebar tersembunyi di mobile dan tampil di desktop
    expect($content)->toMatch('/<aside[^>]*class="[^"]*hidden[^"]*md:flex[^"]*md:w-72[^"]*"/');

    // 2. Bilah bawah tampil di mobile (fixed inset-x-0 grid-cols-5) dan tersembunyi di desktop (md:hidden)
    expect($content)->toMatch('/<nav[^>]*class="[^"]*fixed[^"]*inset-x-0[^"]*grid-cols-5[^"]*md:hidden[^"]*min-h-\[56px\][^"]*"/');

    // 3. Padding konten utama di mobile dan desktop
    expect($content)->toMatch('/<main[^>]*class="[^"]*pb-\[calc\(4\.5rem\+env\(safe-area-inset-bottom\)\)\][^"]*md:pb-0[^"]*"/');

    // 4. Verifikasi berkas CSS hasil build memuat kelas responsif
    $manifestPath = public_path('build/manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $manifest = json_decode(file_get_contents($manifestPath), true);
    $cssFile = public_path('build/' . $manifest['resources/css/app.css']['file']);
    expect(file_exists($cssFile))->toBeTrue();

    $css = file_get_contents($cssFile);
    expect($css)->toContain('.md\\:hidden');
    expect($css)->toContain('.md\\:flex');
    expect($css)->toContain('.grid-cols-5');
    expect($css)->toContain('.inset-x-0');
});

