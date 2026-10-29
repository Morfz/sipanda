<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Buat seluruh 6 role sesuai spesifikasi Brief Bagian 1.5
        $roles = [
            UserRole::SUPER_ADMIN->value,
            UserRole::ADMIN_SPION->value,
            UserRole::PETUGAS_P2U->value,
            UserRole::VALIDATOR->value,
            UserRole::PIMPINAN->value,
            UserRole::PEGAWAI->value,
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 2. Buat 1 user demo per role
        $demoUsers = [
            [
                'name' => 'Super Administrator (IT)',
                'email' => 'admin@spion.local',
                'password' => 'PasswordSPION2026!',
                'role' => UserRole::SUPER_ADMIN->value,
            ],
            [
                'name' => 'Admin Operator SPION',
                'email' => 'operator@spion.local',
                'password' => 'PasswordSPION2026!',
                'role' => UserRole::ADMIN_SPION->value,
            ],
            [
                'name' => 'Petugas Pos Jaga P2U',
                'email' => 'p2u@spion.local',
                'password' => 'PasswordSPION2026!',
                'role' => UserRole::PETUGAS_P2U->value,
            ],
            [
                'name' => 'Ka. KPLP (Validator Harian)',
                'email' => 'validator@spion.local',
                'password' => 'PasswordSPION2026!',
                'role' => UserRole::VALIDATOR->value,
            ],
            [
                'name' => 'Kalapas Cirebon (Pimpinan)',
                'email' => 'kalapas@spion.local',
                'password' => 'PasswordSPION2026!',
                'role' => UserRole::PIMPINAN->value,
            ],
            [
                'name' => 'Pegawai Lapas Contoh',
                'email' => 'pegawai@spion.local',
                'password' => 'PasswordSPION2026!',
                'role' => UserRole::PEGAWAI->value,
            ],
        ];

        foreach ($demoUsers as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make($userData['password']),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$userData['role']]);
        }
    }
}
