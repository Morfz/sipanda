<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DatabaseCleanupService
{
    /**
     * Dapatkan ringkasan jumlah data operasional yang ada saat ini.
     *
     * @return array{employees: int, phones: int, logs: int, validations: int, violations: int, users: int}
     */
    public function getSummary(): array
    {
        return [
            'employees' => Employee::withTrashed()->count(),
            'phones' => Phone::withTrashed()->count(),
            'logs' => PhoneLog::count(),
            'validations' => DailyValidation::count(),
            'violations' => Violation::count(),
            'users' => User::count(),
        ];
    }

    /**
     * Bersihkan seluruh data demo/dummy agar basis data bersih 100%.
     * Mempertahankan peran, izin, pengaturan sistem, dan akun super_admin.
     *
     * @param bool $wipeUsers Hapus juga akun demo non-superadmin
     * @return array{deleted_employees: int, deleted_phones: int, deleted_logs: int, deleted_validations: int, deleted_violations: int, deleted_users: int}
     */
    public function cleanDemoData(bool $wipeUsers = false): array
    {
        return DB::transaction(function () use ($wipeUsers) {
            $summaryBefore = $this->getSummary();

            // 1. Hapus transaksi pemindaian & pelanggaran
            DB::table('violations')->delete();
            DB::table('phone_logs')->delete();
            DB::table('daily_validations')->delete();

            // 2. Hapus data perangkat & master pegawai
            DB::table('phones')->delete();
            DB::table('employees')->delete();

            // 3. Hapus akun pengguna demo jika diminta (pertahankan super_admin)
            $deletedUsersCount = 0;
            if ($wipeUsers) {
                $superAdminRole = UserRole::SUPER_ADMIN->value;
                $superAdminIds = User::role($superAdminRole)->pluck('id');

                $usersToDelete = User::whereNotIn('id', $superAdminIds)->get();
                $deletedUsersCount = $usersToDelete->count();

                foreach ($usersToDelete as $user) {
                    $user->roles()->detach();
                    $user->forceDelete();
                }
            }

            // 4. Bersihkan cache aplikasi & dashboard
            Cache::flush();

            // 5. Catat log aktivitas jika pengguna terautentikasi
            if (auth()->check()) {
                activity('system')
                    ->causedBy(auth()->user())
                    ->log("Pembersihan basis data demo: {$summaryBefore['employees']} pegawai, {$summaryBefore['phones']} HP, dan {$summaryBefore['logs']} log scan berhasil dibersihkan.");
            }

            return [
                'deleted_employees' => $summaryBefore['employees'],
                'deleted_phones' => $summaryBefore['phones'],
                'deleted_logs' => $summaryBefore['logs'],
                'deleted_validations' => $summaryBefore['validations'],
                'deleted_violations' => $summaryBefore['violations'],
                'deleted_users' => $deletedUsersCount,
            ];
        });
    }
}
