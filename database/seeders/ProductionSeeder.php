<?php

namespace Database\Seeders;

use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ProductionSeeder extends Seeder
{
    /**
     * Jalankan seeder basis data produksi bersih.
     * Menginisialisasi seluruh peran (roles) dan pengaturan instansi default.
     * BEBAS 100% DARI DATA DUMMY (tidak ada pengguna demo, pegawai, atau ponsel dummy).
     */
    public function run(): void
    {
        // 1. Reset cache izin dan peran Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Inisialisasi 3 peran aktif sistem SIPANDA
        foreach (UserRole::allowedValues() as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // 3. Normalisasi otomatis data warisan v1.3.x (idempoten, aman untuk upgrade)
        static::migrateLegacyV13Data();

        // 4. Inisialisasi pengaturan default instansi jika belum ada
        $defaultSettings = [
            'institution_name' => 'Lapas Kelas II Banjarmasin',
            'institution_short_name' => 'Lapas Kelas II Banjarmasin',
            'institution_address' => 'Jl. Pangeran Drajat No. 59, Kesambi, Kota Banjarmasin, Kalimantan Selatan 45133',
            'institution_phone' => '(0231) 203875',
            'institution_email' => 'lapas.banjarmasin@kemenkumham.go.id',
            'institution_website' => 'lapasbanjarmasin.kemenkumham.go.id',
            'kakplp_title' => 'Kasubsi Keamanan',
            'max_phones_per_employee' => 2,
            'backup_retention_days' => 30,
        ];

        foreach ($defaultSettings as $key => $value) {
            Setting::firstOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }

    /**
     * Migrasikan data warisan v1.3.x ke skema v1.4.x secara idempoten tanpa kehilangan data.
     */
    public static function migrateLegacyV13Data(): void
    {
        $now = now();

        DB::transaction(function () use ($now) {
            static::migrateLegacyRoles($now);
            static::approveLegacyPendingPhones($now);
            static::normalizeLegacyKakplpTitle($now);
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    private static function migrateLegacyRoles(\DateTimeInterface $now): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('model_has_roles')) {
            return;
        }

        $roleMap = [
            UserRole::SUPER_ADMIN->value => UserRole::ADMIN_SPION->value,
            UserRole::PIMPINAN->value => UserRole::VALIDATOR->value,
        ];

        $legacyRoles = DB::table('roles')
            ->whereIn('name', array_keys($roleMap))
            ->get();

        if ($legacyRoles->isEmpty()) {
            return;
        }

        $hasRoleHasPermissions = Schema::hasTable('role_has_permissions');
        $migratedSuperAdminIds = [];

        foreach ($legacyRoles as $legacyRole) {
            $targetName = $roleMap[$legacyRole->name];
            $guardName = $legacyRole->guard_name ?: 'web';

            $targetRoleId = DB::table('roles')
                ->where('name', $targetName)
                ->where('guard_name', $guardName)
                ->value('id');

            if (! $targetRoleId) {
                $targetRoleId = DB::table('roles')->insertGetId([
                    'name' => $targetName,
                    'guard_name' => $guardName,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $assignments = DB::table('model_has_roles')
                ->where('role_id', $legacyRole->id)
                ->get();

            foreach ($assignments as $assignment) {
                $exists = DB::table('model_has_roles')
                    ->where('role_id', $targetRoleId)
                    ->where('model_type', $assignment->model_type)
                    ->where('model_id', $assignment->model_id)
                    ->exists();

                if (! $exists) {
                    DB::table('model_has_roles')->insert([
                        'role_id' => $targetRoleId,
                        'model_type' => $assignment->model_type,
                        'model_id' => $assignment->model_id,
                    ]);
                }

                if ($legacyRole->name === UserRole::SUPER_ADMIN->value) {
                    $migratedSuperAdminIds[] = $assignment->model_id;
                }
            }

            DB::table('model_has_roles')->where('role_id', $legacyRole->id)->delete();

            if ($hasRoleHasPermissions) {
                DB::table('role_has_permissions')->where('role_id', $legacyRole->id)->delete();
            }

            DB::table('roles')->where('id', $legacyRole->id)->delete();
        }

        if ($migratedSuperAdminIds !== [] && Schema::hasTable('users')) {
            DB::table('users')
                ->whereIn('id', array_values(array_unique($migratedSuperAdminIds)))
                ->where('name', 'Super Administrator')
                ->update([
                    'name' => 'Administrator',
                    'updated_at' => $now,
                ]);
        }
    }

    private static function approveLegacyPendingPhones(\DateTimeInterface $now): void
    {
        if (! Schema::hasTable('phones')) {
            return;
        }

        DB::table('phones')
            ->where('status', PhoneStatus::PENDING->value)
            ->whereNull('approved_at')
            ->update([
                'status' => PhoneStatus::APPROVED->value,
                'approved_at' => $now,
                'updated_at' => $now,
            ]);

        DB::table('phones')
            ->where('status', PhoneStatus::PENDING->value)
            ->update([
                'status' => PhoneStatus::APPROVED->value,
                'updated_at' => $now,
            ]);
    }

    private static function normalizeLegacyKakplpTitle(\DateTimeInterface $now): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')
            ->where('key', 'kakplp_title')
            ->whereRaw('LOWER(TRIM(value)) IN (?, ?, ?, ?)', [
                'ka. kplp',
                'ka.kplp',
                'ka kplp',
                'kepala kplp',
            ])
            ->update([
                'value' => 'Kasubsi Keamanan',
                'updated_at' => $now,
            ]);
    }
}
