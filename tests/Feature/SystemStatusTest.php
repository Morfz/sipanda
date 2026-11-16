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

    // Tulis baris log dengan format JSON, array, bearer, dan query string untuk menguji sanitasi log
    $logPath = storage_path('logs/laravel.log');
    File::ensureDirectoryExists(dirname($logPath));
    File::append($logPath, "\n[2026-10-31 09:00:00] local.INFO: Test log key=val: password=RahasiaSuper123&token=xyz987\n");
    File::append($logPath, "[2026-10-31 09:00:01] local.INFO: Test log json: {\"password\": \"RahasiaJSON456\", \"token\": \"tok789\"}\n");
    File::append($logPath, "[2026-10-31 09:00:02] local.INFO: Test log array: ['password' => 'RahasiaArray', 'secret' => 'Sec123']\n");
    File::append($logPath, "[2026-10-31 09:00:03] local.INFO: Test log bearer: Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9\n");

    $backupService = app(BackupService::class);
    $zipPath = $backupService->createDiagnosticZip();

    expect(File::exists($zipPath))->toBeTrue();

    // Buka ZIP diagnosa dan periksa isinya
    $zip = new \ZipArchive();
    expect($zip->open($zipPath))->toBeTrue();

    $systemInfo = $zip->getFromName('system-info.txt');
    expect($systemInfo)->not->toBeFalse();

    // Harus memuat agregasi dan status sistem
    expect($systemInfo)->toContain('LAPORAN DIAGNOSA MANDIRI SISTEM SIPANDA');
    expect($systemInfo)->toContain('Versi SIPANDA');
    expect($systemInfo)->toContain('Total Pegawai Terdaftar');

    // Wajib TIDAK MEMUAT data sensitif
    expect($systemInfo)->not->toContain('Data Rahasia Pegawai Contoh');
    expect($systemInfo)->not->toContain('199999999999999999');
    expect($systemInfo)->not->toContain('081299999999');

    // Verifikasi sanitasi pada laravel-error.log
    $errorLogContent = $zip->getFromName('laravel-error.log');
    if ($errorLogContent !== false) {
        expect($errorLogContent)->not->toContain('RahasiaSuper123');
        expect($errorLogContent)->not->toContain('RahasiaJSON456');
        expect($errorLogContent)->not->toContain('RahasiaArray');
        expect($errorLogContent)->not->toContain('Sec123');
        expect($errorLogContent)->not->toContain('eyJhbGciOi');
        expect($errorLogContent)->toContain('***DISANITASI***');
    }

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

test('komponen status sistem menampilkan banner cloudflare tunnel dan dapat mengirim ke whatsapp', function () {
    $this->actingAs($this->superAdmin);

    $tunnelPath = storage_path('app/tunnel.json');
    File::put($tunnelPath, json_encode([
        'active' => true,
        'public_url' => 'https://sipanda-demo.trycloudflare.com',
        'scan_url' => 'https://sipanda-demo.trycloudflare.com/scan',
        'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=https%3A%2F%2Fsipanda-demo.trycloudflare.com',
        'created_at' => now()->format('Y-m-d H:i:s'),
    ]));

    // Mock Http call to Whatsapp service
    \Illuminate\Support\Facades\Http::fake([
        'http://127.0.0.1:3721/send' => \Illuminate\Support\Facades\Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_group_id', '628123456789-123456');

    try {
        Livewire::test(\App\Livewire\System\Status::class)
            ->assertSee('https://sipanda-demo.trycloudflare.com')
            ->assertSee('ONLINE AKTIF')
            ->assertSee('Kirim Tautan ke WA')
            ->call('sendTunnelToWhatsapp')
            ->assertSee('Tautan akses online & QR Code berhasil dikirim ke WhatsApp!');
    } finally {
        if (File::exists($tunnelPath)) {
            File::delete($tunnelPath);
        }
    }
});
