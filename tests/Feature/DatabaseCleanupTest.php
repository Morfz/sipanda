<?php

use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Livewire\System\Settings as SettingsComponent;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\Violation;
use App\Services\DatabaseCleanupService;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('DatabaseCleanupService accurately counts and deletes demo data', function () {
    $cleanupService = app(DatabaseCleanupService::class);

    // Buat data dummy
    $emp = Employee::create([
        'nip' => '199001012020011001',
        'full_name' => 'Pegawai Uji Bersih',
        'unit' => 'KPLP',
        'position' => 'Staf',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy',
        'color' => 'Hitam',
        'qr_token' => 'SIPANDA-TESTCLEAN01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
    ]);

    PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $emp->id,
        'raw_token' => 'SIPANDA-TESTCLEAN01',
        'direction' => Direction::IN,
        'inspection_result' => InspectionResult::OK,
        'scanned_at' => now(),
    ]);

    DailyValidation::create([
        'date' => now()->format('Y-m-d'),
        'status' => \App\Enums\ValidationStatus::PENDING,
    ]);

    $summary = $cleanupService->getSummary();
    expect($summary['employees'])->toBeGreaterThanOrEqual(1)
        ->and($summary['phones'])->toBeGreaterThanOrEqual(1)
        ->and($summary['logs'])->toBeGreaterThanOrEqual(1);

    // Bersihkan
    $result = $cleanupService->cleanDemoData(wipeUsers: false);

    expect($result['deleted_employees'])->toBeGreaterThanOrEqual(1)
        ->and(Employee::count())->toBe(0)
        ->and(Phone::count())->toBe(0)
        ->and(PhoneLog::count())->toBe(0)
        ->and(DailyValidation::count())->toBe(0);

    // Pengaturan dan peran harus tetap ada
    expect(Role::count())->toBe(6)
        ->and(Setting::institutionCity())->toBe('Banjarmasin');
});

test('artisan command sipanda:clean-demo-data successfully purges demo data', function () {
    Employee::create([
        'nip' => '199001012020011002',
        'full_name' => 'Pegawai Command Test',
        'unit' => 'Kamtib',
        'position' => 'Staf',
        'is_active' => true,
    ]);

    expect(Employee::count())->toBe(1);

    $exitCode = Artisan::call('sipanda:clean-demo-data', ['--force' => true, '--keep-users' => true]);

    expect($exitCode)->toBe(0)
        ->and(Employee::count())->toBe(0)
        ->and(Phone::count())->toBe(0);
});

test('super admin can purge demo data via livewire settings modal with confirmation', function () {
    $superAdmin = User::where('username', 'superadmin')->first();

    Employee::create([
        'nip' => '199001012020011003',
        'full_name' => 'Pegawai Livewire Test',
        'unit' => 'Binadik',
        'position' => 'Staf',
        'is_active' => true,
    ]);

    expect(Employee::count())->toBe(1);

    // Jika kata konfirmasi salah
    Livewire::actingAs($superAdmin)
        ->test(SettingsComponent::class)
        ->call('openCleanModal')
        ->assertSet('showCleanModal', true)
        ->set('cleanConfirmationText', 'SALAH')
        ->call('executeCleanDemoData')
        ->assertHasErrors(['cleanConfirmationText']);

    expect(Employee::count())->toBe(1);

    // Jika kata konfirmasi 'BERSIHKAN'
    Livewire::actingAs($superAdmin)
        ->test(SettingsComponent::class)
        ->set('cleanConfirmationText', 'BERSIHKAN')
        ->call('executeCleanDemoData')
        ->assertHasNoErrors()
        ->assertSet('showCleanModal', false);

    expect(Employee::count())->toBe(0);
});
