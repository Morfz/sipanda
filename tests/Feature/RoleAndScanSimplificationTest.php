<?php

use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Livewire\Phones\Index as PhonesIndex;
use App\Livewire\Scan\Index as ScanIndex;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\Setting;
use App\Models\User;
use App\Services\DatabaseCleanupService;
use App\Services\ScanService;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->admin     = User::where('email', 'admin@spion.local')->firstOrFail();
    $this->p2u       = User::where('email', 'p2u@spion.local')->firstOrFail();
    $this->validator = User::where('email', 'validator@spion.local')->firstOrFail();
});

test('UserRole::allowedCases hanya memuat Admin, Petugas P2U, dan Kasubsi Keamanan', function () {
    $cases = UserRole::allowedCases();

    expect($cases)->toHaveCount(3)
        ->and(UserRole::allowedValues())->toBe(['admin_spion', 'petugas_p2u', 'validator'])
        ->and(UserRole::ADMIN_SPION->label())->toBe('Admin')
        ->and(UserRole::PETUGAS_P2U->label())->toBe('Petugas P2U')
        ->and(UserRole::VALIDATOR->label())->toBe('Kasubsi Keamanan');
});

test('ScanService dan Scan\\Index mendukung token huruf kecil / campuran (Caps Lock) dan memancarkan refocus', function () {
    $emp = Employee::factory()->create(['is_active' => true]);
    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy A35',
        'color' => 'Navy',
        'qr_token' => 'SIPANDA-0MD3XAVTFRCHD6P8',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    // 1. ScanService dengan huruf kecil + spasi + karakter kontrol
    $scanService = app(ScanService::class);
    $result = $scanService->processScan("  \rsipanda-0md3xavtfrchd6p8\n ", $this->p2u->id);

    expect($result->isSuccess())->toBeTrue()
        ->and($result->direction)->toBe(Direction::IN)
        ->and($result->phone->id)->toBe($phone->id);

    $this->travel(15)->seconds();

    // 2. Scan\Index dengan mixed case memancarkan event refocus-scan-input
    Livewire::actingAs($this->p2u)
        ->test(ScanIndex::class)
        ->call('submitScan', rawToken: 'SiPaNdA-0mD3xAvTfRcHd6P8')
        ->assertSet('screenState', 'SUCCESS')
        ->assertDispatched('refocus-scan-input')
        ->call('confirmOk')
        ->assertSet('screenState', 'STANDBY')
        ->assertDispatched('refocus-scan-input');
});

test('registrasi HP baru langsung berstatus APPROVED tanpa kolom atau tombol persetujuan', function () {
    $emp = Employee::factory()->create(['is_active' => true]);

    Livewire::actingAs($this->admin)
        ->test(PhonesIndex::class)
        ->assertDontSee('Menunggu Persetujuan')
        ->assertDontSee('>Persetujuan<', false)
        ->call('openCreateModal')
        ->set('employee_id', (string) $emp->id)
        ->set('brand', 'Vivo')
        ->set('model', 'V30')
        ->set('color', 'Hitam')
        ->call('savePhone')
        ->assertHasNoErrors();

    $phone = Phone::where('employee_id', $emp->id)->firstOrFail();
    expect($phone->status)->toBe(PhoneStatus::APPROVED)
        ->and($phone->approved_by)->toBe($this->admin->id)
        ->and($phone->approved_at)->not->toBeNull();

    // Langsung bisa dipindai di Pos P2U tanpa persetujuan terpisah
    $res = app(ScanService::class)->processScan($phone->qr_token, $this->p2u->id);
    expect($res->isSuccess())->toBeTrue()
        ->and($res->direction)->toBe(Direction::IN);
});

test('admin_spion memiliki akses penuh ke Settings, Audit, Backup, Users, Validations, dan Cleanup', function () {
    $this->actingAs($this->admin)->get(route('system.settings'))->assertOk();
    $this->actingAs($this->admin)->get(route('system.audit'))->assertOk();
    $this->actingAs($this->admin)->get(route('system.status'))->assertOk();
    $this->actingAs($this->admin)->get(route('users.index'))->assertOk();
    $this->actingAs($this->admin)->get(route('validations'))->assertOk();

    $cleanup = app(DatabaseCleanupService::class)->cleanDemoData(wipeUsers: true);
    expect(User::where('id', $this->admin->id)->exists())->toBeTrue()
        ->and($cleanup['deleted_users'])->toBe(2);
});

test('UserPolicy tidak crash dan menolak penghapusan Admin aktif terakhir', function () {
    expect($this->admin->can('delete', $this->admin))->toBeFalse();
    expect($this->p2u->can('delete', $this->admin))->toBeFalse();
});

test('skema baru dan ProductionSeeder menginisialisasi 3 peran aktif, default Kasubsi Keamanan, dan status HP default APPROVED', function () {
    Artisan::call('db:seed', ['--class' => ProductionSeeder::class]);

    $emp = Employee::factory()->create(['is_active' => true]);
    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Xiaomi',
        'model' => 'Poco X6',
        'color' => 'Kuning',
        'qr_token' => 'SIPANDA-FRESHDB0001',
        'registered_at' => now(),
    ]);

    expect($phone->fresh()->status)->toBe(PhoneStatus::APPROVED)
        ->and(Setting::kakplpTitle())->toBe('Kasubsi Keamanan')
        ->and(Role::pluck('name')->sort()->values()->all())->toBe(['admin_spion', 'petugas_p2u', 'validator'])
        ->and(User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'pimpinan']))->count())->toBe(0);
});

test('upgrade dari database v1.3 memigrasikan super_admin, pimpinan, HP PENDING, dan Ka. KPLP secara idempoten tanpa kehilangan data', function () {
    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $pimpinanRole = Role::firstOrCreate(['name' => 'pimpinan', 'guard_name' => 'web']);

    $legacyAdmin = User::factory()->create([
        'name' => 'Super Administrator',
        'email' => 'admin-legacy@sipanda.local',
        'is_active' => true,
    ]);
    $legacyAdmin->assignRole($superAdminRole);

    $legacyKalapas = User::factory()->create([
        'name' => 'Kepala Lapas',
        'email' => 'kalapas-legacy@sipanda.local',
        'is_active' => true,
    ]);
    $legacyKalapas->assignRole($pimpinanRole);

    $dualRoleUser = User::factory()->create([
        'name' => 'Admin Ganda',
        'email' => 'dual-legacy@sipanda.local',
        'is_active' => true,
    ]);
    $dualRoleUser->assignRole([$superAdminRole, 'admin_spion']);

    $emp = Employee::factory()->create(['is_active' => true]);

    $pendingPhone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Oppo',
        'model' => 'Reno 11',
        'color' => 'Biru',
        'qr_token' => 'SIPANDA-LEGACY0PEND1',
        'status' => PhoneStatus::PENDING,
        'current_location' => 'outside',
        'registered_at' => now()->subDays(5),
        'approved_at' => null,
    ]);

    $revokedPhone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Realme',
        'model' => 'C55',
        'color' => 'Hitam',
        'qr_token' => 'SIPANDA-LEGACY0REVK2',
        'status' => PhoneStatus::REVOKED,
        'current_location' => 'outside',
        'registered_at' => now()->subDays(10),
        'approved_at' => null,
    ]);

    Setting::set('kakplp_title', 'Ka. KPLP');

    // Jalankan helper dua kali + seeder produksi untuk memverifikasi idempotensi
    ProductionSeeder::migrateLegacyV13Data();
    ProductionSeeder::migrateLegacyV13Data();
    Artisan::call('db:seed', ['--class' => ProductionSeeder::class]);

    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    $legacyAdmin = $legacyAdmin->fresh();
    $legacyKalapas = $legacyKalapas->fresh();
    $dualRoleUser = $dualRoleUser->fresh();

    expect($legacyAdmin->name)->toBe('Administrator')
        ->and($legacyAdmin->hasRole('admin_spion'))->toBeTrue()
        ->and($legacyAdmin->hasRole('super_admin'))->toBeFalse()
        ->and($legacyKalapas->hasRole('validator'))->toBeTrue()
        ->and($legacyKalapas->hasRole('pimpinan'))->toBeFalse()
        ->and($dualRoleUser->hasRole('admin_spion'))->toBeTrue()
        ->and($dualRoleUser->hasRole('super_admin'))->toBeFalse()
        ->and(Role::whereIn('name', ['super_admin', 'pimpinan'])->count())->toBe(0);

    $this->actingAs($legacyAdmin)->get(route('dashboard'))->assertOk();
    $this->actingAs($legacyAdmin)->get(route('employees'))->assertOk();
    $this->actingAs($legacyAdmin)->get(route('phones'))->assertOk();
    $this->actingAs($legacyAdmin)->get(route('users.index'))->assertOk();
    $this->actingAs($legacyAdmin)->get(route('system.settings'))->assertOk();

    $this->actingAs($legacyKalapas)->get(route('dashboard'))->assertOk();
    $this->actingAs($legacyKalapas)->get(route('logs'))->assertOk();
    $this->actingAs($legacyKalapas)->get(route('reports'))->assertOk();
    $this->actingAs($legacyKalapas)->get(route('validations'))->assertOk();

    $pendingPhone = $pendingPhone->fresh();
    expect($pendingPhone->status)->toBe(PhoneStatus::APPROVED)
        ->and($pendingPhone->approved_at)->not->toBeNull()
        ->and($revokedPhone->fresh()->status)->toBe(PhoneStatus::REVOKED)
        ->and(Setting::kakplpTitle())->toBe('Kasubsi Keamanan');

    $scanResult = app(ScanService::class)->processScan($pendingPhone->qr_token, $this->p2u->id);
    expect($scanResult->isSuccess())->toBeTrue();
});

test('sipanda:deactivate-pegawai-accounts tetap sukses saat role pegawai tidak ada', function () {
    Role::where('name', UserRole::PEGAWAI->value)->delete();
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    $this->artisan('sipanda:deactivate-pegawai-accounts')
        ->assertExitCode(0);
});

test('admin dapat menurunkan peran akun admin nonaktif saat tersisa satu admin aktif dan SystemHealthService pakai URL relatif', function () {
    $inactiveAdmin = User::factory()->create(['is_active' => false]);
    $inactiveAdmin->assignRole(UserRole::ADMIN_SPION->value);

    $response = $this->actingAs($this->admin)->put(route('users.update', $inactiveAdmin), [
        'name' => $inactiveAdmin->name,
        'email' => $inactiveAdmin->email,
        'username' => 'inactive_adm',
        'role' => UserRole::PETUGAS_P2U->value,
    ]);
    $response->assertRedirect(route('users.index'));
    expect($inactiveAdmin->fresh()->hasRole(UserRole::PETUGAS_P2U->value))->toBeTrue();

    \Illuminate\Support\Facades\Cache::forget('sipanda.critical_warnings');
    $health = \Mockery::mock(\App\Services\SystemHealthService::class)->makePartial();
    $health->shouldReceive('getBackupHealth')->andReturn([
        'status' => 'critical',
        'description' => 'Simulasi belum ada cadangan.',
    ]);
    $warnings = $health->hasCriticalWarnings();
    expect($warnings)->not->toBeEmpty();
    foreach ($warnings as $w) {
        expect($w['action_url'])->toBe('/system/status');
    }
});
