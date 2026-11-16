<?php

use App\Http\Controllers\DashboardChartController;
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
| Web Routes SIPANDA
| Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
|--------------------------------------------------------------------------
*/

// Halaman Beranda / Landing Page Publik
Route::get('/', function () {
    return view('welcome');
});

// Dashboard Utama (Semua Role Terautentikasi)
Route::get('/dashboard', DashboardIndex::class)->middleware('auth')->name('dashboard');
Route::get('/dashboard/charts-data', [DashboardChartController::class, 'data'])->middleware('auth')->name('dashboard.charts.data');

// Sajian Foto Pegawai Terotorisasi dari Disk Private (Semua Role Berwenang SIPANDA)
Route::get('/employees/{employee}/photo', [EmployeeController::class, 'showPhoto'])
    ->middleware('auth')
    ->name('employees.photo');

// Rute Profil Pengguna & Ganti Password (Semua Role)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// Rute Pos Jaga P2U: Scan Handphone (Gate: perform-scan)
Route::middleware(['auth', 'can:perform-scan'])->group(function () {
    Route::get('/scan', ScanIndex::class)->name('scan');
});

// Rute Kelola Pengguna Sistem (M1) (Gate: manage-users)
Route::middleware(['auth', 'can:manage-users'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::patch('/users/{id}/restore', [UserController::class, 'restore'])->name('users.restore');
});

// Master Data Pegawai (M2) (Gate: manage-employees)
Route::middleware(['auth', 'can:manage-employees'])->group(function () {
    Route::get('/employees/template', [EmployeeController::class, 'downloadTemplate'])->name('employees.template');
    Route::get('/employees', EmployeeIndex::class)->name('employees');
});

// Registrasi Handphone & Cetak QR (M3) (Gate: manage-phones)
Route::middleware(['auth', 'can:manage-phones'])->group(function () {
    Route::get('/phones/stickers/mass', [PhoneController::class, 'printMassStickers'])->name('phones.stickers.mass');
    Route::get('/phones/{phone}/sticker', [PhoneController::class, 'printSticker'])->name('phones.sticker');
    Route::get('/phones', PhoneIndex::class)->name('phones');
});

// Rute Validasi Harian Ka.KPLP (Gate: validate-daily)
Route::middleware(['auth', 'can:validate-daily'])->group(function () {
    Route::get('/validations', ValidationIndex::class)->name('validations');
});

// Rute Log & Deteksi Anomali (Gate: view-logs)
Route::middleware(['auth', 'can:view-logs'])->group(function () {
    Route::get('/logs', LogIndex::class)->name('logs');
});

// Rute Laporan Otomatis (M8) (Gate: view-reports)
Route::middleware(['auth', 'can:view-reports'])->group(function () {
    Route::get('/reports', ReportIndex::class)->name('reports');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
});

// Rute Pemeliharaan Sistem & Diagnosa (M10) (Gate: manage-system)
Route::middleware(['auth', 'can:manage-system'])->group(function () {
    Route::get('/system/status', SystemStatus::class)->name('system.status');
});

// Rute Tingkat Lanjut Administrator: Pengaturan & Audit Trail (Gate: manage-system-settings & view-audit-log)
Route::middleware(['auth', 'can:manage-system-settings'])->group(function () {
    Route::get('/system/settings', SystemSettings::class)->name('system.settings');
});

Route::middleware(['auth', 'can:view-audit-log'])->group(function () {
    Route::get('/system/audit', SystemAuditLog::class)->name('system.audit');
});

require __DIR__.'/auth.php';
