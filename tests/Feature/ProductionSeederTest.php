<?php

use App\Console\Commands\InitAdminCommand;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Role;

test('production seeder menginisialisasi seluruh 3 peran aktif dan pengaturan instansi default', function () {
    Artisan::call('db:seed', ['--class' => ProductionSeeder::class]);

    // Verifikasi 3 peran aktif
    foreach (UserRole::allowedCases() as $role) {
        expect(Role::where('name', $role->value)->exists())->toBeTrue();
    }

    // Verifikasi pengaturan default
    expect(Setting::get('institution_name'))->toBe('Lapas Kelas II Banjarmasin')
        ->and(Setting::get('kakplp_title'))->toBe('Kasubsi Keamanan')
        ->and((int) Setting::get('max_phones_per_employee', 2))->toBe(2)
        ->and((int) Setting::get('backup_retention_days', 30))->toBe(30);
});

test('production seeder bersih 100% dari data dummy pengguna, pegawai, dan handphone', function () {
    // Kosongkan tabel operasional jika ada
    User::query()->forceDelete();
    Employee::query()->forceDelete();
    Phone::query()->forceDelete();
    PhoneLog::query()->delete();

    Artisan::call('db:seed', ['--class' => ProductionSeeder::class]);

    // Verifikasi tidak ada data dummy operasional
    expect(User::count())->toBe(0)
        ->and(Employee::count())->toBe(0)
        ->and(Phone::count())->toBe(0)
        ->and(PhoneLog::count())->toBe(0);
});

test('perintah init-admin mengintegrasikan production seeder dan membuat akun admin', function () {
    $exitCode = Artisan::call('spion:init-admin', [
        '--password' => 'SandiKuatLapas2026!',
        '--institution' => 'Lapas Kelas II Banjarmasin',
        '--email' => 'admin@spion.local',
    ]);

    expect($exitCode)->toBe(0);

    $admin = User::where('email', 'admin@spion.local')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->hasRole(UserRole::ADMIN_SPION->value))->toBeTrue()
        ->and($admin->is_active)->toBeTrue();

    // Pastikan 3 peran aktif juga telah siap
    expect(Role::count())->toBe(3);
});
