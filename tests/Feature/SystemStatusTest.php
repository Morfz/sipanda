<?php

use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use App\Services\BackupService;
use App\Services\SystemHealthService;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->superAdmin = User::where('username', 'superadmin')->first();
    $this->adminSpion = User::where('username', 'operator')->first();
    $this->petugasP2u = User::where('username', 'p2u')->first();
    $this->validator  = User::where('username', 'validator')->first();
});

test('halaman status sistem M10 hanya dapat diakses oleh super_admin dan admin_spion', function () {
    // Tamu tanpa login ditolak ke login
    $this->get(route('system.status'))
        ->assertRedirect(route('login'));

    // Petugas P2U dan Validator ditolak dengan 403 Forbidden
    $this->actingAs($this->petugasP2u)
        ->get(route('system.status'))
        ->assertStatus(403);

    $this->actingAs($this->validator)
        ->get(route('system.status'))
        ->assertStatus(403);

    // Super Admin dan Admin SPION diizinkan (200 OK)
    $this->actingAs($this->superAdmin)
        ->get(route('system.status'))
        ->assertStatus(200);

    $this->actingAs($this->adminSpion)
        ->get(route('system.status'))
        ->assertStatus(200);
});

test('komponen status sistem menampilkan 4 indikator visual kesehatan sistem', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\System\Status::class)
        ->assertSee('Kesehatan Basis Data')
        ->assertSee('Cadangan Data Otomatis')
        ->assertSee('Ruang Bebas Penyimpanan')
        ->assertSee('Waktu Server')
        ->assertSee('Pusat Diagnosa')
        ->assertSee('Petunjuk Pemulihan Cadangan Data (Restore)');
});

test('super admin dapat memicu pencadangan data manual', function () {
    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\System\Status::class)
        ->call('triggerBackup')
        ->assertSee('Cadangan data berhasil dibuat');

    expect(Setting::lastBackupStatus())->toBe('success');
    expect(Setting::lastBackupAt())->not->toBeNull();
});

test('admin spion tidak dapat memicu pencadangan manual', function () {
    $this->actingAs($this->adminSpion);

    Livewire::test(\App\Livewire\System\Status::class)
        ->call('triggerBackup')
        ->assertSee('Hanya Super Admin yang berwenang');
});

test('berkas diagnosa mandiri M10 yang dihasilkan bebas dari data pribadi pegawai', function () {
    // Buat pegawai dummy dengan data rahasia
    Employee::create([
        'full_name' => 'Data Rahasia Pegawai Contoh',
        'nip' => '199999999999999999',
        'position' => 'Staff Pengamanan',
        'unit' => 'KPLP',
        'phone_number' => '081299999999',
        'is_active' => true,
    ]);

    $backupService = app(BackupService::class);
    $zipPath = $backupService->createDiagnosticZip();

    expect(File::exists($zipPath))->toBeTrue();

    // Buka ZIP diagnosa dan periksa isinya
    $zip = new \ZipArchive();
    expect($zip->open($zipPath))->toBeTrue();

    $systemInfo = $zip->getFromName('system-info.txt');
    expect($systemInfo)->not->toBeFalse();

    // Harus memuat agregasi dan status sistem
    expect($systemInfo)->toContain('LAPORAN DIAGNOSA MANDIRI SISTEM SPION');
    expect($systemInfo)->toContain('Versi SPION');
    expect($systemInfo)->toContain('Total Pegawai Terdaftar');

    // Wajib TIDAK MEMUAT data sensitif
    expect($systemInfo)->not->toContain('Data Rahasia Pegawai Contoh');
    expect($systemInfo)->not->toContain('199999999999999999');
    expect($systemInfo)->not->toContain('081299999999');

    $zip->close();

    // Bersihkan file zip
    File::delete($zipPath);
});

test('kondisi kegagalan cadangan disimulasikan tampil merah dengan saran tindakan jelas', function () {
    $this->actingAs($this->superAdmin);

    // Simulasikan status cadangan failed dan waktu lampau > 48 jam
    Setting::set('last_backup_status', 'failed');
    Setting::set('last_backup_at', now()->subHours(50)->toDateTimeString());

    Livewire::test(\App\Livewire\System\Status::class)
        ->assertSee('Pencadangan Terakhir Gagal')
        ->assertSee('Merah')
        ->assertSee('Periksa ruang disk yang tersisa');
});
