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
