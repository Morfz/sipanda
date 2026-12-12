<?php

use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Livewire\Employees\Index as EmployeesIndex;
use App\Livewire\Phones\Index as PhonesIndex;
use App\Livewire\Scan\Index as ScanIndex;
use App\Livewire\System\AuditLog as SystemAuditLog;
use App\Livewire\System\Settings as SystemSettings;
use App\Livewire\System\Status as SystemStatus;
use App\Livewire\Validations\Index as ValidationsIndex;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    foreach (UserRole::allowedCases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }

    $this->admin = User::factory()->create([
        'name' => 'Admin Test',
        'email' => 'admin@spion.test',
        'username' => 'admin_auth',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->admin->assignRole(UserRole::ADMIN_SPION->value);

    $this->petugasP2u = User::factory()->create([
        'name' => 'Petugas P2U Test',
        'email' => 'petugas@spion.test',
        'username' => 'petugas_auth',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->petugasP2u->assignRole(UserRole::PETUGAS_P2U->value);

    $this->validator = User::factory()->create([
        'name' => 'Validator Test',
        'email' => 'validator@spion.test',
        'username' => 'validator_auth',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->validator->assignRole(UserRole::VALIDATOR->value);
});

test('[T-01] petugas_p2u ditolak 403 saat memanggil aksi pada komponen Employees', function () {
    $employee = Employee::factory()->create();

    // 1. Mount ditolak 403
    Livewire::actingAs($this->petugasP2u)
        ->test(EmployeesIndex::class)
        ->assertForbidden();

    // 2. Pemanggilan aksi langsung via Livewire harness memicu 403 AuthorizationException
    $this->actingAs($this->petugasP2u);
    expect(function () use ($employee) {
        $component = new EmployeesIndex();
        $component->deletingEmployeeId = $employee->id;
        $component->deleteEmployee();
    })->toThrow(AuthorizationException::class);
});

test('[T-01] validator ditolak 403 saat memanggil aksi pada komponen Phones', function () {
    $employee = Employee::factory()->create();
    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy A54',
        'color' => 'Hitam',
        'qr_token' => 'SPION-TEST-AUTH-001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($this->validator)
        ->test(PhonesIndex::class)
        ->assertForbidden();

    $this->actingAs($this->validator);
    expect(function () use ($phone) {
        $component = new PhonesIndex();
        $component->actionTargetId = $phone->id;
        $component->actionType = 'revoke';
        $component->executeAction();
    })->toThrow(AuthorizationException::class);
});

test('[T-01] validator ditolak 403 saat memanggil submitScan pada Scan P2U', function () {
    Livewire::actingAs($this->validator)
        ->test(ScanIndex::class)
        ->assertForbidden();

    $this->actingAs($this->validator);
    expect(function () {
        $component = new ScanIndex();
        $component->scanInput = 'SPION-FAKE-TOKEN';
        $component->submitScan(app(\App\Services\ScanService::class));
    })->toThrow(AuthorizationException::class);
});

test('[T-01] petugas_p2u ditolak 403 saat memvalidasi harian', function () {
    $validation = DailyValidation::create([
        'date' => today(),
        'status' => \App\Enums\ValidationStatus::PENDING,
    ]);

    Livewire::actingAs($this->petugasP2u)
        ->test(ValidationsIndex::class)
        ->assertForbidden();

    $this->actingAs($this->petugasP2u);
    expect(function () use ($validation) {
        $component = new ValidationsIndex();
        $component->selectedValidation = $validation;
        $component->validateDaily();
    })->toThrow(AuthorizationException::class);
});

test('[T-01] validator dan petugas_p2u ditolak 403 saat mengakses pengaturan sistem dan audit log, admin diizinkan', function () {
    Livewire::actingAs($this->validator)
        ->test(SystemSettings::class)
        ->assertForbidden();

    Livewire::actingAs($this->petugasP2u)
        ->test(SystemAuditLog::class)
        ->assertForbidden();

    Livewire::actingAs($this->admin)
        ->test(SystemSettings::class)
        ->assertOk();

    Livewire::actingAs($this->admin)
        ->test(SystemAuditLog::class)
        ->assertOk();
});

test('[T-01] POST /livewire/update dengan sesi nyata ditolak 403 untuk role tidak berhak', function () {
    $employee = Employee::factory()->create();

    // Dapatkan snapshot komponen resmi dari admin yang berhak
    $testComponent = Livewire::actingAs($this->admin)->test(EmployeesIndex::class);
    $snapshot = $testComponent->snapshot;
    $snapshotString = is_string($snapshot) ? $snapshot : json_encode($snapshot);

    // Logout dulu dari superAdmin
    auth()->logout();

    // Sekarang login sebagai petugas_p2u dengan sesi HTTP nyata (POST /login)
    $this->post('/login', [
        'email' => $this->petugasP2u->email,
        'password' => 'Password123!',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($this->petugasP2u);

    // Kirim request POST nyata ke endpoint /livewire/update dengan sesi petugas_p2u
    $response = $this->withHeaders(['X-Livewire' => 'true'])
        ->postJson('/livewire/update', [
            '_token' => csrf_token(),
            'components' => [
                [
                    'snapshot' => $snapshotString,
                    'updates' => [
                        'deletingEmployeeId' => $employee->id,
                    ],
                    'calls' => [
                        [
                            'path' => '',
                            'method' => 'deleteEmployee',
                            'params' => [],
                        ],
                    ],
                ],
            ],
        ]);

    // Request wajib ditolak dengan HTTP 403 Forbidden
    $response->assertStatus(403);

    // Pastikan pegawai tidak terhapus di database
    expect(Employee::find($employee->id))->not->toBeNull();
});

test('[T-01] Role yang berhak dapat mengakses aksi masing-masing', function () {
    // Admin dapat mengakses Employees
    Livewire::actingAs($this->admin)
        ->test(EmployeesIndex::class)
        ->assertOk();

    // Petugas P2U dapat mengakses Scan
    Livewire::actingAs($this->petugasP2u)
        ->test(ScanIndex::class)
        ->assertOk();

    // Validator dapat mengakses Validations
    Livewire::actingAs($this->validator)
        ->test(ValidationsIndex::class)
        ->assertOk();
});
