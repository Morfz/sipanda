<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }

    $this->user = User::factory()->create([
        'name' => 'Header Test User',
        'email' => 'headertest@spion.test',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->user->assignRole(UserRole::SUPER_ADMIN->value);
});

test('[T-06 / Butir 6] header string non-konstanta pada layout utama di-escape otomatis dengan {{ }} untuk mencegah XSS', function () {
    $this->actingAs($this->user);

    // Render view layout app dengan header berupa string tidak aman
    $rendered = view('layouts.app', [
        'header' => '<script>alert("XSS")</script>',
        'slot' => new HtmlString('<div>Content</div>'),
    ])->render();

    // Wajib di-escape, tidak boleh ada tag script mentah
    expect($rendered)->toContain('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;');
    expect($rendered)->not->toContain('<script>alert("XSS")</script>');
});

test('[T-06 / Butir 6] header terpercaya yang mengimplementasikan Htmlable dirender tanpa double-escaping', function () {
    $this->actingAs($this->user);

    $safeHtml = new HtmlString('<h1 class="text-xl">Judul Halaman Sah</h1>');

    $rendered = view('layouts.app', [
        'header' => $safeHtml,
        'slot' => new HtmlString('<div>Content</div>'),
    ])->render();

    expect($rendered)->toContain('<h1 class="text-xl">Judul Halaman Sah</h1>');
});

test('layout utama mendukung rendering header via parameter title dan subtitle secara aman', function () {
    $this->actingAs($this->user);

    $rendered = view('layouts.app', [
        'title' => 'Judul Halaman Pengujian',
        'subtitle' => 'Deskripsi Subtitle Pengujian',
        'slot' => new HtmlString('<div>Content</div>'),
    ])->render();

    expect($rendered)->toContain('<h1 class="text-xl font-bold text-slate-900 tracking-tight">Judul Halaman Pengujian</h1>');
    expect($rendered)->toContain('<p class="text-xs text-slate-500 mt-0.5">Deskripsi Subtitle Pengujian</p>');
    expect($rendered)->not->toContain('&lt;div&gt;');
    expect($rendered)->not->toContain('&lt;h1');
});

test('parameter title dan subtitle pada layout utama tetap di-escape untuk mencegah XSS', function () {
    $this->actingAs($this->user);

    $rendered = view('layouts.app', [
        'title' => '<img src=x onerror=alert(1)>',
        'subtitle' => '<script>alert(2)</script>',
        'slot' => new HtmlString('<div>Content</div>'),
    ])->render();

    expect($rendered)->toContain('&lt;img src=x onerror=alert(1)&gt;');
    expect($rendered)->toContain('&lt;script&gt;alert(2)&lt;/script&gt;');
    expect($rendered)->not->toContain('<img src=x onerror=alert(1)>');
    expect($rendered)->not->toContain('<script>alert(2)</script>');
});

test('halaman laporan, audit log, pengaturan, dan status sistem tidak menampilkan teks HTML mentah', function (string $route, string $expectedTitle) {
    $this->actingAs($this->user);

    $response = $this->get(route($route));
    $response->assertStatus(200);

    $content = $response->getContent();

    // Tidak boleh memuat tag HTML yang ter-escape (misalnya &lt;div&gt; atau &lt;h1 atau &lt;p class=)
    expect($content)->not->toContain('&lt;div&gt;');
    expect($content)->not->toContain('&lt;h1 class=');
    expect($content)->not->toContain('&lt;p class=');

    // Harus memuat elemen HTML asli judul (dengan entitas ampersand jika ada)
    expect($content)->toContain(e($expectedTitle));
})->with([
    ['reports', 'Laporan Rekapitulasi Otomatis (M8)'],
    ['system.audit', 'Audit Trail & Rekam Jejak Sistem (M9)'],
    ['system.settings', 'Pengaturan Instansi & Sistem'],
    ['system.status', 'Status Sistem & Diagnosa Mandiri (M10)'],
]);
