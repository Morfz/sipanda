<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes & Task Scheduler SPION
|--------------------------------------------------------------------------
*/

// Deteksi harian HP tertinggal di dalam area Lapas (STILL_INSIDE) tiap pukul 21:00 WIB
Schedule::command('spion:detect-still-inside')->dailyAt('21:00');
