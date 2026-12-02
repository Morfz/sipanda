<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Setting;
use Illuminate\Database\Seeder;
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

        // 2. Inisialisasi 6 peran resmi sesuai spesifikasi Brief Bagian 1.5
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

        // 3. Inisialisasi pengaturan default instansi jika belum ada
        $defaultSettings = [
            'institution_name' => 'Lapas Kelas II Banjarmasin',
            'institution_short_name' => 'Lapas Kelas II Banjarmasin',
            'institution_address' => 'Jl. Pangeran Drajat No. 59, Kesambi, Kota Banjarmasin, Kalimantan Selatan 45133',
            'institution_phone' => '(0231) 203875',
            'institution_email' => 'lapas.banjarmasin@kemenkumham.go.id',
            'institution_website' => 'lapasbanjarmasin.kemenkumham.go.id',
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
}
