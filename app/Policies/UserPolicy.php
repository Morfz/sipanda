<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Tentukan apakah pengguna dapat menghapus atau mengarsipkan akun pengguna target.
     */
    public function delete(User $actor, User $target): Response
    {
        // 1. Tidak boleh menghapus akun sendiri
        if ($actor->id === $target->id) {
            return Response::deny('Anda tidak dapat menghapus atau mengarsipkan akun Anda sendiri.');
        }

        // 2. Tidak boleh menghapus akun Admin aktif terakhir
        if ($target->hasAnyRole(UserRole::adminRoles())) {
            $activeAdminCount = User::whereHas('roles', fn ($q) => $q->whereIn('name', UserRole::adminRoles()))
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->count();

            if ($target->is_active && $activeAdminCount <= 1) {
                return Response::deny('Tidak dapat menghapus Admin aktif terakhir pada sistem SIPANDA.');
            }
        }

        // 3. Admin berwenang menghapus akun pengguna lain (selama bukan diri sendiri atau Admin aktif terakhir)
        if ($actor->hasAnyRole(UserRole::adminRoles())) {
            return Response::allow();
        }

        return Response::deny('Anda tidak memiliki wewenang untuk menghapus akun pengguna.');
    }

    /**
     * Tentukan apakah pengguna dapat memulihkan (restore) akun pengguna yang diarsipkan.
     */
    public function restore(User $actor, User $target): Response
    {
        if (! $actor->hasAnyRole(UserRole::adminRoles())) {
            return Response::deny('Hanya Admin yang berwenang memulihkan akun pengguna yang diarsipkan.');
        }

        if (! $target->trashed()) {
            return Response::deny('Akun ini tidak berada dalam status arsip.');
        }

        return Response::allow();
    }
}
