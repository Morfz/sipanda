<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN_SPION = 'admin_spion';
    case PETUGAS_P2U = 'petugas_p2u';
    case VALIDATOR = 'validator';
    case PIMPINAN = 'pimpinan';
    case PEGAWAI = 'pegawai';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Admin',
            self::ADMIN_SPION => 'Admin',
            self::PETUGAS_P2U => 'Petugas P2U',
            self::VALIDATOR => 'Kasubsi Keamanan',
            self::PIMPINAN => 'Pimpinan (Nonaktif)',
            self::PEGAWAI => 'Pegawai',
        };
    }

    /**
     * Daftar nama peran yang memiliki hak penuh Administrator.
     *
     * @return list<string>
     */
    public static function adminRoles(): array
    {
        return [
            self::ADMIN_SPION->value,
        ];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Role yang diizinkan untuk akun pengguna pada sistem SIPANDA (3 peran aktif).
     *
     * @return list<self>
     */
    public static function allowedCases(): array
    {
        return [
            self::ADMIN_SPION,
            self::PETUGAS_P2U,
            self::VALIDATOR,
        ];
    }

    /**
     * Nilai string role yang diizinkan untuk akun pengguna pada MVP SPION.
     *
     * @return list<string>
     */
    public static function allowedValues(): array
    {
        return array_map(fn (self $role) => $role->value, self::allowedCases());
    }
}
