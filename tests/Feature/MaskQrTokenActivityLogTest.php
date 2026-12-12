<?php

use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

test('[T-06] qr_token is masked in activity_log with first 10 chars + **** and not logged in properties', function () {
    $emp = Employee::create([
        'nip' => '199001012015011009',
        'full_name' => 'Samsul Arifin',
        'unit' => 'KPLP',
        'position' => 'Staff',
        'is_active' => true,
    ]);

    $fullToken = 'SPION-20261101-SECRET-TOKEN-999';

    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy A54',
        'color' => 'Hitam',
        'imei' => '352999081234567',
        'qr_token' => $fullToken,
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
    ]);

    $activity = Activity::where('subject_type', Phone::class)
        ->where('subject_id', $phone->id)
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();

    // 10 karakter pertama: 'SPION-2026' + '****'
    $expectedMasked = substr($fullToken, 0, 10) . '****';
    expect($activity->description)->toContain($expectedMasked);
    expect($activity->description)->not->toContain($fullToken);

    // Pastikan properties tidak mencatat token utuh
    $properties = $activity->properties->toArray();
    $attributes = $properties['attributes'] ?? [];
    expect(array_key_exists('qr_token', $attributes))->toBeFalse();
});

test('[T-06] whatsapp_api_key dan token reissue QR disensor dalam activity_log', function () {
    $user = \App\Models\User::factory()->create(['is_active' => true]);
    foreach (['admin_spion', 'petugas_p2u', 'validator'] as $r) {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
    }
    $user->assignRole('admin_spion');

    \App\Models\Setting::set('whatsapp_api_key', 'RAHASIA-WA-KEY-9999');

    $settingAct = Activity::where('log_name', 'settings')->latest('id')->firstOrFail();
    expect(json_encode($settingAct->toArray()))->not->toContain('RAHASIA-WA-KEY-9999')
        ->and($settingAct->properties['attributes']['value'] ?? null)->toBe('********');

    $emp = Employee::create([
        'nip' => '199103032020011777',
        'full_name' => 'Rahmat Hidayat',
        'unit' => 'KPLP',
        'position' => 'Staff',
        'is_active' => true,
    ]);

    $oldToken = 'SIPANDA-OLD-SECRET-1111';
    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Oppo',
        'model' => 'A78',
        'color' => 'Hitam',
        'qr_token' => $oldToken,
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
    ]);

    \Livewire\Livewire::actingAs($user)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('confirmAction', $phone->id, 'reissue')
        ->call('executeAction');

    $freshPhone = $phone->fresh();
    $phoneAct = Activity::where('log_name', 'phones')
        ->where('subject_id', $phone->id)
        ->latest('id')
        ->firstOrFail();

    $encoded = json_encode($phoneAct->toArray());
    expect($encoded)->not->toContain($oldToken)
        ->and($encoded)->not->toContain($freshPhone->qr_token);
});
