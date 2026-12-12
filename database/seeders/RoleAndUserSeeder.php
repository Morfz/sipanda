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

        // 1. Buat seluruh 3 peran aktif sistem SIPANDA
        $roles = UserRole::allowedValues();

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 2. Buat akun demo HANYA di lingkungan non-production (local/testing/development)
        if (app()->isProduction()) {
            return;
        }

        $defaultPassword = Hash::make('PasswordSPION2026!');

        $demoUsers = [
            [
                'name' => 'Admin SIPANDA',
                'username' => 'admin',
                'nip' => '198001012005011001',
                'email' => 'admin@spion.local',
                'password' => $defaultPassword,
                'role' => UserRole::ADMIN_SPION->value,
            ],
            [
                'name' => 'Petugas Pos Jaga P2U',
                'username' => 'p2u',
                'nip' => '199003032012011003',
                'email' => 'p2u@spion.local',
                'password' => $defaultPassword,
                'role' => UserRole::PETUGAS_P2U->value,
            ],
            [
                'name' => 'Kasubsi Keamanan (Validator Harian)',
                'username' => 'validator',
                'nip' => '198804042010011004',
                'email' => 'validator@spion.local',
                'password' => $defaultPassword,
                'role' => UserRole::VALIDATOR->value,
            ],
        ];

        foreach ($demoUsers as $userData) {
            $role = $userData['role'];
            unset($userData['role']);

            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'email_verified_at' => now(),
                    'is_active' => true,
                    'must_change_password' => false,
                ])
            );

            $user->syncRoles([$role]);
        }
    }
}
