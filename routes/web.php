<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes SPION
| Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon
|--------------------------------------------------------------------------
*/

// Halaman Beranda / Landing Page Publik
Route::get('/', function () {
    return view('welcome');
});

// Dashboard Utama (Semua Role Terautentikasi)
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Rute Profil Pengguna & Ganti Password (Semua Role)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Rute Pos Jaga P2U: Scan Handphone (Role: super_admin, petugas_p2u)
Route::middleware(['auth', 'role:super_admin|petugas_p2u'])->group(function () {
    Route::get('/scan', function () {
        return view('placeholder', [
            'title' => 'Layar Pemindaian Barcode Pos P2U',
            'subtitle' => 'Pemeriksaan dan Pencatatan Keluar-Masuk HP Pegawai',
        ]);
    })->name('scan');
});

// Rute Data Master Pegawai & Registrasi HP (Role: super_admin, admin_spion)
Route::middleware(['auth', 'role:super_admin|admin_spion'])->group(function () {
    Route::get('/employees', function () {
        return view('placeholder', [
            'title' => 'Master Data Pegawai Lapas',
            'subtitle' => 'Manajemen Identitas Pegawai dan Impor Excel/CSV',
        ]);
    })->name('employees');

    Route::get('/phones', function () {
        return view('placeholder', [
            'title' => 'Registrasi & Cetak QR Stiker HP',
            'subtitle' => 'Persetujuan Kepemilikan HP dan Penerbitan Barcode',
        ]);
    })->name('phones');
});

// Rute Validasi Harian Ka.KPLP (Role: super_admin, validator)
Route::middleware(['auth', 'role:super_admin|validator'])->group(function () {
    Route::get('/validations', function () {
        return view('placeholder', [
            'title' => 'Validasi Harian Ka.KPLP',
            'subtitle' => 'Verifikasi dan Penguncian Berita Acara Rekapitulasi Harian',
        ]);
    })->name('validations');
});

// Rute Log & Deteksi Anomali (Role: super_admin, admin_spion, validator, pimpinan)
Route::middleware(['auth', 'role:super_admin|admin_spion|validator|pimpinan'])->group(function () {
    Route::get('/logs', function () {
        return view('placeholder', [
            'title' => 'Riwayat Log & Deteksi Anomali',
            'subtitle' => 'Audit Trail Keluar-Masuk dan Peringatan Keamanan',
        ]);
    })->name('logs');
});

// Rute Pemeliharaan Sistem & Diagnosa (M10) (Role: super_admin)
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/system/status', function () {
        return view('placeholder', [
            'title' => 'Status Sistem & Diagnosa Mandiri (M10)',
            'subtitle' => 'Kesehatan Basis Data SQLite WAL, Backup, dan Log Server',
        ]);
    })->name('system.status');
});

require __DIR__.'/auth.php';
