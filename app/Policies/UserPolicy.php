<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar pengguna.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::ADMIN_SPION->value]);
    }

    /**
     * Tentukan apakah pengguna dapat membuat pengguna baru.
     */
    public function create(User $actor): bool
    {
        return $actor->hasAnyRole([UserRole::SUPER_ADMIN->value, UserRole::ADMIN_SPION->value]);
    }

    /**
     * Tentukan apakah pengguna dapat mengedit data pengguna target.
     */
    public function update(User $actor, User $target): bool
    {
        if ($actor->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        if ($actor->hasRole(UserRole::ADMIN_SPION->value)) {
            return ! $target->hasRole(UserRole::SUPER_ADMIN->value);
        }

        return false;
    }

    /**
     * Tentukan apakah pengguna dapat menghapus atau mengarsipkan akun pengguna target.
     */
    public function delete(User $actor, User $target): Response
    {
        // 1. Tidak boleh menghapus akun sendiri
        if ($actor->id === $target->id) {
            return Response::deny('Anda tidak dapat menghapus atau mengarsipkan akun Anda sendiri.');
        }

        // 2. Tidak boleh menghapus super_admin aktif terakhir
        if ($target->hasRole(UserRole::SUPER_ADMIN->value)) {
            $activeSuperAdminCount = User::role(UserRole::SUPER_ADMIN->value)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->count();

            if ($target->is_active && $activeSuperAdminCount <= 1) {
                return Response::deny('Tidak dapat menghapus Super Administrator aktif terakhir pada sistem SIPANDA.');
            }
        }

        // 3. Super Admin berwenang menghapus semua peran lain
        if ($actor->hasRole(UserRole::SUPER_ADMIN->value)) {
            return Response::allow();
        }

        // 4. Admin SIPANDA hanya boleh menghapus petugas_p2u, validator, pimpinan
        // (TIDAK BOLEH menghapus super_admin maupun admin_spion)
        if ($actor->hasRole(UserRole::ADMIN_SPION->value)) {
            if ($target->hasRole(UserRole::SUPER_ADMIN->value)) {
                return Response::deny('Admin SIPANDA tidak diizinkan menghapus akun Super Administrator.');
            }

            if ($target->hasRole(UserRole::ADMIN_SPION->value)) {
                return Response::deny('Admin SIPANDA tidak diizinkan menghapus sesama akun Admin SIPANDA.');
            }

            $allowedRoles = [
                UserRole::PETUGAS_P2U->value,
                UserRole::VALIDATOR->value,
                UserRole::PIMPINAN->value,
            ];

            if ($target->hasAnyRole($allowedRoles)) {
                return Response::allow();
            }

            return Response::deny('Admin SIPANDA hanya diizinkan menghapus akun Petugas P2U, Validator, dan Pimpinan.');
        }

        return Response::deny('Anda tidak memiliki wewenang untuk menghapus akun pengguna.');
    }

    /**
     * Tentukan apakah pengguna dapat memulihkan (restore) akun pengguna yang diarsipkan.
     * Khusus super_admin.
     */
    public function restore(User $actor, User $target): Response
    {
        if (! $actor->hasRole(UserRole::SUPER_ADMIN->value)) {
            return Response::deny('Hanya Super Administrator yang berwenang memulihkan akun pengguna yang diarsipkan.');
        }

        if (! $target->trashed()) {
            return Response::deny('Akun ini tidak berada dalam status arsip.');
        }

        return Response::allow();
    }
}
