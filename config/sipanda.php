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

    'timezone' => env('APP_TIMEZONE', 'Asia/Makassar'),

    'institution_ministry' => env('SIPANDA_INSTITUTION_MINISTRY', 'KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA'),

    'institution_regional_office' => env('SIPANDA_INSTITUTION_REGIONAL_OFFICE', 'KANTOR WILAYAH KALIMANTAN SELATAN'),

    'institution_name' => env('SIPANDA_INSTITUTION_NAME', env('SPION_INSTITUTION_NAME', 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin')),

    'institution_short_name' => env('SIPANDA_INSTITUTION_SHORT_NAME', 'Lapas Narkotika Banjarmasin'),

    'institution_city' => env('SIPANDA_INSTITUTION_CITY', 'Banjarmasin'),

    'institution_address' => env('SIPANDA_INSTITUTION_ADDRESS', 'Jl. Pangeran Drajat No. 59, Kesambi, Kota Banjarmasin, Kalimantan Selatan 45133'),

    'institution_phone' => env('SIPANDA_INSTITUTION_PHONE', '(0231) 203875'),

    'institution_email' => env('SIPANDA_INSTITUTION_EMAIL', 'lapasnarkotika.banjarmasin@kemenkumham.go.id'),

    'institution_website' => env('SIPANDA_INSTITUTION_WEBSITE', 'lapasbanjarmasin.kemenkumham.go.id'),

    'post_name' => env('SIPANDA_POST_NAME', env('SPION_POST_NAME', 'Pos Pintu Utama (P2U)')),

    'kakplp_title' => env('SIPANDA_KAKPLP_TITLE', 'Kepala Kesatuan Pengamanan Lapas (Ka.KPLP)'),

    'kalapas_title' => env('SIPANDA_KALAPAS_TITLE', 'Kepala Lembaga Pemasyarakatan'),

    'max_phones_per_employee' => (int) env('SIPANDA_MAX_PHONES_PER_EMPLOYEE', env('SPION_MAX_PHONES_PER_EMPLOYEE', 2)),

    'qr_prefix' => env('SIPANDA_QR_PREFIX', 'SIPANDA-'),

    'backup_retention_days' => (int) env('SIPANDA_BACKUP_RETENTION_DAYS', 30),

    'whatsapp_reminder_enabled' => env('SIPANDA_WA_REMINDER_ENABLED', true),

    'whatsapp_reminder_time' => env('SIPANDA_WA_REMINDER_TIME', '17:00'),

    'whatsapp_reminder_target' => env('SIPANDA_WA_REMINDER_TARGET', ''),

    'whatsapp_report_enabled' => env('SIPANDA_WA_REPORT_ENABLED', true),

    'whatsapp_report_time' => env('SIPANDA_WA_REPORT_TIME', '23:55'),

    'whatsapp_report_target' => env('SIPANDA_WA_REPORT_TARGET', ''),

    'version' => '1.0.0',
];
