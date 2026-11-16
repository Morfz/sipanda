<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Inti Aplikasi SIPANDA
    | Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
    |--------------------------------------------------------------------------
    |
    | Berkas konfigurasi terpusat untuk aplikasi SIPANDA (sebelumnya SPION).
    | Memuat nilai default operasional, nama instansi, pos pemeriksaan,
    | batasan handphone per pegawai, dan prefiks token QR.
    |
    */

    'app_name' => env('APP_NAME', 'SIPANDA'),

    'institution_name' => env('SIPANDA_INSTITUTION_NAME', env('SPION_INSTITUTION_NAME', 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin')),

    'post_name' => env('SIPANDA_POST_NAME', env('SPION_POST_NAME', 'P2U')),

    'max_phones_per_employee' => (int) env('SIPANDA_MAX_PHONES_PER_EMPLOYEE', env('SPION_MAX_PHONES_PER_EMPLOYEE', 2)),

    'qr_prefix' => env('SIPANDA_QR_PREFIX', 'SIPANDA-'),

    'backup_retention_days' => (int) env('SIPANDA_BACKUP_RETENTION_DAYS', 30),

    'version' => '1.0.0',
];
