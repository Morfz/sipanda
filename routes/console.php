<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes & Task Scheduler SPION
| Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
|--------------------------------------------------------------------------
*/

// 1. Cadangan basis data dan berkas SPION otomatis harian tiap pukul 02:00 WIB (M9)
Schedule::command('spion:backup')->dailyAt('02:00');

// 2. Deteksi harian HP tertinggal di dalam area Lapas (STILL_INSIDE) tiap pukul 21:00 WIB (M5)
Schedule::command('spion:detect-still-inside')->dailyAt('21:00');

// 3. Pembuatan dan pengarsipan laporan harian otomatis PDF tiap pukul 23:55 WIB (M8)
Schedule::command('spion:generate-daily-report')->dailyAt('23:55');
