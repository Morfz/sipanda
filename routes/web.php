<?php

use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PhoneController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Employees\Index as EmployeeIndex;
use App\Livewire\Logs\Index as LogIndex;
use App\Livewire\Phones\Index as PhoneIndex;
use App\Livewire\Reports\Index as ReportIndex;
use App\Livewire\Scan\Index as ScanIndex;
use App\Livewire\System\AuditLog as SystemAuditLog;
use App\Livewire\System\Settings as SystemSettings;
use App\Livewire\System\Status as SystemStatus;
use App\Livewire\Validations\Index as ValidationIndex;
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
Route::get('/dashboard', DashboardIndex::class)->middleware('auth')->name('dashboard');

// Rute Profil Pengguna & Ganti Password (Semua Role)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Rute Pos Jaga P2U: Scan Handphone (Role: super_admin, admin_spion, petugas_p2u)
Route::middleware(['auth', 'role:super_admin|admin_spion|petugas_p2u'])->group(function () {
    Route::get('/scan', ScanIndex::class)->name('scan');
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
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::patch('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');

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
    Route::get('/validations', ValidationIndex::class)->name('validations');
});

// Rute Log & Deteksi Anomali (Role: super_admin, admin_spion, validator, pimpinan, petugas_p2u)
Route::middleware(['auth', 'role:super_admin|admin_spion|validator|pimpinan|petugas_p2u'])->group(function () {
    Route::get('/logs', LogIndex::class)->name('logs');
});

// Rute Laporan Otomatis (M8) (Role: super_admin, admin_spion, validator, pimpinan)
Route::middleware(['auth', 'role:super_admin|admin_spion|validator|pimpinan'])->group(function () {
    Route::get('/reports', ReportIndex::class)->name('reports');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
});

// Rute Pemeliharaan Sistem & Diagnosa (M10) (Role: super_admin, admin_spion)
Route::middleware(['auth', 'role:super_admin|admin_spion'])->group(function () {
    Route::get('/system/status', SystemStatus::class)->name('system.status');
});

// Rute Tingkat Lanjut Administrator: Pengaturan & Audit Trail (Role: super_admin)
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/system/settings', SystemSettings::class)->name('system.settings');
    Route::get('/system/audit', SystemAuditLog::class)->name('system.audit');
});

require __DIR__.'/auth.php';
