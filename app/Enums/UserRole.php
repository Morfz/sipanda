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
            self::SUPER_ADMIN => 'Super Administrator',
            self::ADMIN_SPION => 'Administrator SIPANDA',
            self::PETUGAS_P2U => 'Petugas Pintu Utama (P2U)',
            self::VALIDATOR => 'Validator (Ka.KPLP)',
            self::PIMPINAN => 'Pimpinan (Kalapas)',
            self::PEGAWAI => 'Pegawai Lapas',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Role yang diizinkan untuk akun pengguna pada MVP SPION.
     * Peran 'pegawai' dicadangkan untuk fase 2 dan tidak boleh dibuat sebagai akun.
     *
     * @return list<self>
     */
    public static function allowedCases(): array
    {
        return [
            self::SUPER_ADMIN,
            self::ADMIN_SPION,
            self::PETUGAS_P2U,
            self::VALIDATOR,
            self::PIMPINAN,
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
