<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

class NavigationService
{
    /**
     * Definisi seluruh item menu sistem SIPANDA (Single Source of Truth).
     *
     * @return array<string, array{
     *     id: string,
     *     label: string,
     *     short_label: string,
     *     route: string,
     *     route_is: string,
     *     gate: string|null,
     *     group: string,
     *     icon: string
     * }>
     */
    public static function allMenuItems(): array
    {
        return [
            'dashboard' => [
                'id' => 'dashboard',
                'label' => 'Dashboard',
                'short_label' => 'Dashboard',
                'route' => 'dashboard',
                'route_is' => 'dashboard*',
                'gate' => null,
                'group' => 'Menu Utama',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>',
            ],
            'scan' => [
                'id' => 'scan',
                'label' => 'Layar Scan P2U',
                'short_label' => 'Scan',
                'route' => 'scan',
                'route_is' => 'scan*',
                'gate' => 'perform-scan',
                'group' => 'Pos Penjagaan P2U',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>',
            ],
            'users' => [
                'id' => 'users',
                'label' => 'Kelola Pengguna',
                'short_label' => 'Pengguna',
                'route' => 'users.index',
                'route_is' => 'users*',
                'gate' => 'manage-users',
                'group' => 'Data Master & HP',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>',
            ],
            'employees' => [
                'id' => 'employees',
                'label' => 'Data Pegawai',
                'short_label' => 'Pegawai',
                'route' => 'employees',
                'route_is' => 'employees*',
                'gate' => 'manage-employees',
                'group' => 'Data Master & HP',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>',
            ],
            'phones' => [
                'id' => 'phones',
                'label' => 'Registrasi & QR HP',
                'short_label' => 'Registrasi HP',
                'route' => 'phones',
                'route_is' => 'phones*',
                'gate' => 'manage-phones',
                'group' => 'Data Master & HP',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>',
            ],
            'validations' => [
                'id' => 'validations',
                'label' => 'Validasi Ka.KPLP',
                'short_label' => 'Validasi',
                'route' => 'validations',
                'route_is' => 'validations*',
                'gate' => 'validate-daily',
                'group' => 'Pengawasan & Log',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
            ],
            'logs' => [
                'id' => 'logs',
                'label' => 'Log & Anomali',
                'short_label' => 'Log',
                'route' => 'logs',
                'route_is' => 'logs*',
                'gate' => 'view-logs',
                'group' => 'Pengawasan & Log',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>',
            ],
            'reports' => [
                'id' => 'reports',
                'label' => 'Laporan Otomatis (M8)',
                'short_label' => 'Laporan',
                'route' => 'reports',
                'route_is' => 'reports*',
                'gate' => 'view-reports',
                'group' => 'Pengawasan & Log',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
            ],
            'status' => [
                'id' => 'status',
                'label' => 'Status Sistem (M10)',
                'short_label' => 'Status Sistem',
                'route' => 'system.status',
                'route_is' => 'system.status*',
                'gate' => 'manage-system',
                'group' => 'Sistem & Pemeliharaan',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>',
            ],
            'audit' => [
                'id' => 'audit',
                'label' => 'Audit Trail (M9)',
                'short_label' => 'Audit',
                'route' => 'system.audit',
                'route_is' => 'system.audit*',
                'gate' => 'view-audit-log',
                'group' => 'Sistem & Pemeliharaan',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
            ],
            'settings' => [
                'id' => 'settings',
                'label' => 'Pengaturan Instansi',
                'short_label' => 'Pengaturan',
                'route' => 'system.settings',
                'route_is' => 'system.settings*',
                'gate' => 'manage-system-settings',
                'group' => 'Sistem & Pemeliharaan',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>',
            ],
            'profile' => [
                'id' => 'profile',
                'label' => 'Profil Saya',
                'short_label' => 'Profil',
                'route' => 'profile.edit',
                'route_is' => 'profile.edit*',
                'gate' => null,
                'group' => 'Akun',
                'icon' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>',
            ],
        ];
    }

    /**
     * Periksa apakah pengguna memiliki hak akses terhadap item menu tertentu.
     */
    public static function userCanAccess(User $user, array $item): bool
    {
        if (empty($item['gate'])) {
            return true;
        }

        return Gate::forUser($user)->allows($item['gate']);
    }

    /**
     * Dapatkan daftar menu untuk sidebar desktop yang dikelompokkan berdasarkan kategori.
     *
     * @return array<string, array<int, array{id: string, label: string, short_label: string, route: string, route_is: string, icon: string}>>
     */
    public static function getSidebarGroups(User $user): array
    {
        $allItems = self::allMenuItems();
        $grouped = [];

        foreach ($allItems as $item) {
            if (self::userCanAccess($user, $item)) {
                $grouped[$item['group']][] = $item;
            }
        }

        return $grouped;
    }

    /**
     * Dapatkan urutan ID slot utama (slot 1-4) berdasarkan peran aktif pengguna.
     *
     * @return array<int, string>
     */
    public static function getPrimarySlotIdsForRole(string $role): array
    {
        return match ($role) {
            'super_admin' => ['dashboard', 'scan', 'users', 'status'],
            'admin_spion' => ['dashboard', 'scan', 'employees', 'phones'],
            'petugas_p2u' => ['scan', 'logs', 'profile'],
            'validator'   => ['dashboard', 'validations', 'logs', 'reports'],
            'pimpinan'    => ['dashboard', 'reports', 'logs', 'profile'],
            default       => ['dashboard', 'profile'],
        };
    }

    /**
     * Dapatkan konfigurasi navigasi bilah bawah mobile (slot utama 1-4 + menu lainnya).
     *
     * @return array{
     *     primary: array<int, array{id: string, label: string, short_label: string, route: string, route_is: string, icon: string}>,
     *     secondary: array<int, array{id: string, label: string, short_label: string, route: string, route_is: string, icon: string}>
     * }
     */
    public static function getMobileNavigation(User $user): array
    {
        $allItems = self::allMenuItems();
        $role = $user->roles->first()?->name ?? 'pegawai';

        // Khusus petugas_p2u, label pendek log adalah 'Riwayat'
        if ($role === 'petugas_p2u' && isset($allItems['logs'])) {
            $allItems['logs']['short_label'] = 'Riwayat';
        }

        $allowedItems = [];
        foreach ($allItems as $id => $item) {
            if (self::userCanAccess($user, $item)) {
                $allowedItems[$id] = $item;
            }
        }

        $slotIds = self::getPrimarySlotIdsForRole($role);

        $primary = [];
        foreach ($slotIds as $slotId) {
            if (isset($allowedItems[$slotId])) {
                $primary[] = $allowedItems[$slotId];
            }
        }

        // Batasi maksimal 4 slot utama untuk bilah bawah (slot ke-5 adalah 'Lainnya')
        $primary = array_slice($primary, 0, 4);
        $primaryIds = array_column($primary, 'id');

        // Menu sisanya yang diizinkan masuk ke panel 'Lainnya'
        $secondary = [];
        foreach ($allowedItems as $id => $item) {
            if (!in_array($id, $primaryIds, true)) {
                $secondary[] = $item;
            }
        }

        // Pastikan Profil selalu tersedia di panel 'Lainnya' jika belum ada
        if (!in_array('profile', array_column($secondary, 'id'), true) && isset($allowedItems['profile'])) {
            $secondary[] = $allowedItems['profile'];
        }

        return [
            'primary' => $primary,
            'secondary' => $secondary,
        ];
    }
}
