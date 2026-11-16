<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes & Task Scheduler SIPANDA
| Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
|--------------------------------------------------------------------------
*/

// 1. Cadangan basis data dan berkas SIPANDA otomatis harian tiap pukul 02:00 WITA (M9)
Schedule::command('sipanda:backup')->dailyAt('02:00');

// 2. Deteksi harian HP tertinggal di dalam area Lapas (STILL_INSIDE) tiap pukul 21:00 WITA (M5)
Schedule::command('sipanda:detect-still-inside')->dailyAt('21:00');

// Ambil konfigurasi jam pengiriman reminder dan laporan dinamis
$reminderTime = '17:00';
$reportTime = '23:55';

try {
    $reminderTime = \App\Models\Setting::whatsappReminderTime();
    $reportTime = \App\Models\Setting::whatsappReportTime();
} catch (\Throwable $e) {
    // Fallback saat database belum siap atau saat proses build
}

// 3. Pengingat (Reminder) otomatis untuk Validator / Ka.KPLP via WhatsApp
Schedule::command('sipanda:send-validator-reminder')
    ->dailyAt($reminderTime)
    ->when(function () {
        try {
            return \App\Models\Setting::whatsappReminderEnabled();
        } catch (\Throwable $e) {
            return false;
        }
    });

// 4. Pembuatan, pengarsipan, dan pengiriman laporan harian otomatis PDF ke WhatsApp
Schedule::command('sipanda:generate-daily-report')
    ->dailyAt($reportTime);
