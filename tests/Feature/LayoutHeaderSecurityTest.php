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
        'slot' => '<div>Content</div>',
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
        'slot' => '<div>Content</div>',
    ])->render();

    expect($rendered)->toContain('<h1 class="text-xl">Judul Halaman Sah</h1>');
});
