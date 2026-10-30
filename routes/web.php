<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PhoneController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Livewire\Employees\Index as EmployeeIndex;
use App\Livewire\Phones\Index as PhoneIndex;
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
})->middleware('auth')->name('dashboard');

// Rute Profil Pengguna & Ganti Password (Semua Role)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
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
    // Kelola Pengguna Sistem (M1)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

    // Master Data Pegawai (M2)
    Route::get('/employees/template', [EmployeeController::class, 'downloadTemplate'])->name('employees.template');
    Route::get('/employees', EmployeeIndex::class)->name('employees');

    // Registrasi Handphone & Cetak QR (M3)
    Route::get('/phones/stickers/mass', [PhoneController::class, 'printMassStickers'])->name('phones.stickers.mass');
    Route::get('/phones/{phone}/sticker', [PhoneController::class, 'printSticker'])->name('phones.sticker');
    Route::get('/phones', PhoneIndex::class)->name('phones');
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

// Rute Pemeliharaan Sistem & Diagnosa (M10) (Role: super_admin, admin_spion)
Route::middleware(['auth', 'role:super_admin|admin_spion'])->group(function () {
    Route::get('/system/status', function () {
        return view('placeholder', [
            'title' => 'Status Sistem & Diagnosa Mandiri (M10)',
            'subtitle' => 'Kesehatan Basis Data SQLite WAL, Backup, dan Log Server',
        ]);
    })->name('system.status');
});

require __DIR__.'/auth.php';
