<?php

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }
});

function createRealUser(UserRole $role, string $password = 'Password123!'): User
{
    $user = User::factory()->create([
        'password' => Hash::make($password),
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);

    return $user;
}

function loginSession($test, User $user, string $password = 'Password123!')
{
    return $test->post('/login', [
        'email' => $user->email,
        'password' => $password,
    ]);
}

test('guest unauthenticated users are redirected to login for all protected routes', function () {
    $protectedRoutes = [
        '/dashboard',
        '/scan',
        '/users',
        '/employees',
        '/phones',
        '/validations',
        '/logs',
        '/reports',
        '/system/status',
        '/system/settings',
        '/system/audit',
        '/profile',
    ];

    foreach ($protectedRoutes as $uri) {
        $response = $this->get($uri);
        $response->assertRedirect('/login');
    }
});

test('petugas_p2u access matrix with real session allows scan, dashboard, logs; denies admin and validator routes', function () {
    $p2u = createRealUser(UserRole::PETUGAS_P2U);
    loginSession($this, $p2u)->assertRedirect('/dashboard');

    // Rute yang diizinkan (200)
    $this->get('/scan')->assertStatus(200);
    $this->get('/dashboard')->assertStatus(200);
    $this->get('/logs')->assertStatus(200);
    $this->get('/profile')->assertStatus(200);

    // Rute yang ditolak 403
    $forbiddenGetRoutes = [
        '/users',
        '/users/create',
        '/employees',
        '/employees/template',
        '/phones',
        '/validations',
        '/reports',
        '/reports/export/pdf',
        '/reports/export/excel',
        '/system/status',
        '/system/settings',
        '/system/audit',
    ];

    foreach ($forbiddenGetRoutes as $uri) {
        $this->get($uri)->assertStatus(403);
    }

    // Aksi mutasi yang ditolak 403
    $targetUser = createRealUser(UserRole::PETUGAS_P2U);
    $this->post('/users', ['name' => 'Bad User'])->assertStatus(403);
    $this->put("/users/{$targetUser->id}", ['name' => 'Bad User'])->assertStatus(403);
    $this->delete("/users/{$targetUser->id}")->assertStatus(403);
});

test('validator (Ka.KPLP) access matrix with real session allows validations, reports, logs; denies scan and admin routes', function () {
    $validator = createRealUser(UserRole::VALIDATOR);
    loginSession($this, $validator)->assertRedirect('/dashboard');

    // Rute yang diizinkan (200)
    $this->get('/validations')->assertStatus(200);
    $this->get('/reports')->assertStatus(200);
    $this->get('/reports/export/pdf')->assertStatus(200);
    $this->get('/reports/export/excel')->assertStatus(200);
    $this->get('/logs')->assertStatus(200);
    $this->get('/dashboard')->assertStatus(200);

    // Rute yang ditolak 403
    $forbiddenRoutes = [
        '/scan',
        '/users',
        '/employees',
        '/phones',
        '/system/status',
        '/system/settings',
        '/system/audit',
    ];

    foreach ($forbiddenRoutes as $uri) {
        $this->get($uri)->assertStatus(403);
    }
});

test('pimpinan (Kalapas) access matrix with real session allows dashboard, logs, reports; denies scan and admin routes', function () {
    $pimpinan = createRealUser(UserRole::PIMPINAN);
    loginSession($this, $pimpinan)->assertRedirect('/dashboard');

    // Rute yang diizinkan (200)
    $this->get('/dashboard')->assertStatus(200);
    $this->get('/logs')->assertStatus(200);
    $this->get('/reports')->assertStatus(200);
    $this->get('/reports/export/pdf')->assertStatus(200);
    $this->get('/reports/export/excel')->assertStatus(200);

    // Rute yang ditolak 403
    $forbiddenRoutes = [
        '/scan',
        '/users',
        '/employees',
        '/phones',
        '/validations',
        '/system/status',
        '/system/settings',
        '/system/audit',
    ];

    foreach ($forbiddenRoutes as $uri) {
        $this->get($uri)->assertStatus(403);
    }
});

test('admin_spion access matrix with real session allows employee/phone/system management; denies validation', function () {
    $admin = createRealUser(UserRole::ADMIN_SPION);
    loginSession($this, $admin)->assertRedirect('/dashboard');

    // Rute yang diizinkan (200)
    $this->get('/dashboard')->assertStatus(200);
    $this->get('/scan')->assertStatus(200);
    $this->get('/employees')->assertStatus(200);
    $this->get('/employees/template')->assertStatus(200);
    $this->get('/phones')->assertStatus(200);
    $this->get('/logs')->assertStatus(200);
    $this->get('/reports')->assertStatus(200);
    $this->get('/reports/export/pdf')->assertStatus(200);
    $this->get('/reports/export/excel')->assertStatus(200);
    $this->get('/users')->assertStatus(200);
    $this->get('/system/status')->assertStatus(200);

    // Rute tingkat lanjut yang hanya boleh diakses super_admin (ditolak 403 untuk admin_spion)
    $this->get('/system/settings')->assertStatus(403);
    $this->get('/system/audit')->assertStatus(403);

    // Rute yang ditolak 403: validasi harian adalah hak prerogatif Ka.KPLP
    $this->get('/validations')->assertStatus(403);

    // admin_spion TIDAK boleh menghapus akun super_admin (ditolak 403)
    $superAdmin = createRealUser(UserRole::SUPER_ADMIN);
    $this->delete("/users/{$superAdmin->id}", ['password' => 'Password123!'])->assertStatus(403);
});

test('super_admin access matrix with real session allows access to all system routes', function () {
    $superAdmin = createRealUser(UserRole::SUPER_ADMIN);
    loginSession($this, $superAdmin)->assertRedirect('/dashboard');

    $allRoutes = [
        '/dashboard',
        '/scan',
        '/employees',
        '/employees/template',
        '/phones',
        '/validations',
        '/logs',
        '/reports',
        '/reports/export/pdf',
        '/reports/export/excel',
        '/users',
        '/system/status',
        '/system/settings',
        '/system/audit',
    ];

    foreach ($allRoutes as $uri) {
        $this->get($uri)->assertStatus(200);
    }
});
