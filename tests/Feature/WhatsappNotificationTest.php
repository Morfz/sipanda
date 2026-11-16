<?php

namespace Tests\Feature;

use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\ScanResult;
use App\Services\ScanService;
use App\Services\WhatsappService;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->superAdmin = User::where('username', 'superadmin')->first();
    $this->p2uOfficer = User::where('username', 'p2u')->first();

    // Pastikan setting default WhatsApp bersih
    Setting::set('whatsapp_enabled', '0');
    Setting::set('whatsapp_node_url', 'http://127.0.0.1:3721');
    Setting::set('whatsapp_group_id', '');
    Setting::set('whatsapp_api_key', '');
    Setting::set('whatsapp_notify_scan', '1');
    Setting::set('whatsapp_notify_anomaly', '1');
});

test('whatsapp service tidak mengirim permintaan jika fitur dinonaktifkan', function () {
    Http::fake();

    Setting::set('whatsapp_enabled', '0');
    Setting::set('whatsapp_group_id', '12036304@g.us');

    $employee = Employee::create([
        'full_name' => 'Budi Santoso',
        'unit' => 'KAMTIB',
        'nip' => '198501012010011001',
        'position' => 'Staff',
        'phone_number' => '08123456789',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'SAMSUNG',
        'model' => 'Galaxy S21',
        'color' => 'Hitam',
        'qr_token' => 'SIPANDA-TEST-001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    $scanResult = new ScanResult(
        success: true,
        status: 'SUCCESS',
        message: 'Pemindaian Berhasil: MASUK',
        color: 'green',
        direction: Direction::IN,
        phone: $phone,
        employee: $employee,
    );

    $service = new WhatsappService();
    $service->sendScanNotification($scanResult, 'Erfan (Petugas P2U)');

    Http::assertNothingSent();
});

test('whatsapp service mengirim pesan dengan format yang sesuai saat aktif', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_node_url', 'http://127.0.0.1:3721');
    Setting::set('whatsapp_group_id', '12036304@g.us');
    Setting::set('whatsapp_api_key', 'rahasia123');

    $employee = Employee::create([
        'full_name' => 'WAWAN GUNAWAN',
        'unit' => 'BIMASWAT',
        'nip' => '199706252017121002',
        'position' => 'Staff',
        'phone_number' => '08123456781',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'IPHONE',
        'model' => '16',
        'color' => 'HITAM',
        'qr_token' => 'SIPANDA-TEST-002',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    $scanResult = new ScanResult(
        success: true,
        status: 'SUCCESS',
        message: 'Pemindaian Berhasil: MASUK',
        color: 'green',
        direction: Direction::IN,
        phone: $phone,
        employee: $employee,
    );

    $service = new WhatsappService();
    $service->sendScanNotification($scanResult, 'ERFAN HARFIANSYAH (P2U SATRIA) - PETUGAS JAGA');

    Http::assertSent(function ($request) {
        $data = $request->data();

        expect($request->url())->toBe('http://127.0.0.1:3721/send');
        expect($request->header('X-Api-Key')[0] ?? null)->toBe('rahasia123');
        expect($data['to'])->toBe('12036304@g.us');

        $msg = $data['message'];
        expect($msg)->toContain('Status : Cek In');
        expect($msg)->toContain('Nama : WAWAN GUNAWAN (BIMASWAT)');
        expect($msg)->toContain('NIP:199706252017121002');
        expect($msg)->toContain('HP : IPHONE 16');
        expect($msg)->toContain('Jenis : IOS');
        expect($msg)->toContain('Warna HITAM');
        expect($msg)->toContain('Di Cek Oleh : ERFAN HARFIANSYAH (P2U SATRIA) - PETUGAS JAGA');

        return true;
    });
});

test('scan service otomatis memicu notifikasi whatsapp saat pemindaian berhasil', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_group_id', 'group-spion-gintung@g.us');

    $employee = Employee::create([
        'full_name' => 'Dhiya Ulhaq Sholihah',
        'unit' => 'UMUM',
        'nip' => '200310142025062002',
        'position' => 'Staff',
        'phone_number' => '08123456782',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'ZTE',
        'model' => '8050',
        'color' => 'HITAM',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'qr_token' => 'SIPANDA-WA-TEST-001',
        'registered_at' => now(),
    ]);

    $scanService = app(ScanService::class);
    $result = $scanService->processScan('SIPANDA-WA-TEST-001', $this->p2uOfficer->id);

    expect($result->success)->toBeTrue();
    expect($result->direction)->toBe(Direction::IN);

    Http::assertSent(function ($request) {
        $msg = $request->data()['message'] ?? '';

        return str_contains($msg, 'Status : Cek In')
            && str_contains($msg, 'Dhiya Ulhaq Sholihah (UMUM)')
            && str_contains($msg, 'Jenis : ANDROID');
    });
});

test('pengaturan whatsapp dapat disimpan dan diuji melalui livewire', function () {
    Http::fake([
        'http://127.0.0.1:3721/status' => Http::response(['success' => true, 'status' => 'connected', 'has_qr' => false], 200),
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('whatsapp_enabled', true)
        ->set('whatsapp_node_url', 'http://127.0.0.1:3721')
        ->set('whatsapp_group_id', 'spion-gintung-group@g.us')
        ->set('whatsapp_api_key', 'secret-token-123')
        ->call('saveSettings')
        ->assertHasNoErrors()
        ->assertSee('Konfigurasi instansi, kop surat, dan batasan HP berhasil disimpan');

    expect(Setting::whatsappEnabled())->toBeTrue();
    expect(Setting::whatsappGroupId())->toBe('spion-gintung-group@g.us');
    expect(Setting::whatsappApiKey())->toBe('secret-token-123');

    // Uji cek status
    Livewire::test(\App\Livewire\System\Settings::class)
        ->call('checkWhatsappStatus')
        ->assertSeeHtml('WhatsApp <strong>terhubung</strong> dan siap mengirim pesan');

    // Uji kirim pesan
    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('whatsapp_group_id', 'spion-gintung-group@g.us')
        ->call('sendWhatsappTest')
        ->assertSee('Pesan uji berhasil dikirim');
});

test('pengaturan whatsapp dapat mengambil daftar grup dan memilih grup', function () {
    Http::fake([
        'http://127.0.0.1:3721/groups' => Http::response([
            'success' => true,
            'groups' => [
                [
                    'id' => '1203630412345678@g.us',
                    'name' => 'Spion Gintung',
                    'participants_count' => 15,
                ],
            ],
        ], 200),
    ]);

    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->call('fetchWhatsappGroups')
        ->assertSee('Spion Gintung')
        ->assertSee('1203630412345678@g.us')
        ->call('selectWhatsappGroup', '1203630412345678@g.us')
        ->assertSet('whatsapp_group_id', '1203630412345678@g.us');
});

test('whatsapp service memformat pesan rekapitulasi dengan benar dan menghasilkan link share whatsapp web', function () {
    $service = new WhatsappService();
    $reportData = [
        'institution' => [
            'name' => 'Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin',
            'post_name' => 'Pos Pintu Utama (P2U)',
        ],
        'type_name' => 'Laporan Harian',
        'period_label' => 'Senin, 16 November 2026',
        'stats' => [
            'total_scans' => 15,
            'total_in' => 10,
            'total_out' => 5,
            'total_anomalies' => 0,
            'validation_status' => 'VALIDATED',
        ],
        'logs' => collect([]),
        'printed_at' => '16/11/2026 17:00 WITA',
        'printed_by' => 'Ka.KPLP',
    ];

    $message = $service->formatRecapMessage($reportData);

    expect($message)->toContain('REKAPITULASI PENGAWASAN HP (SIPANDA)')
        ->and($message)->toContain('Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin')
        ->and($message)->toContain('Total Scan : *15*')
        ->and($message)->toContain('Total Masuk (IN) : *10*')
        ->and($message)->toContain('Total Keluar (OUT) : *5*')
        ->and($message)->toContain('Nihil (0)');

    $shareUrl = $service->getShareUrl($message);
    expect($shareUrl)->toStartWith('https://api.whatsapp.com/send?text=');
});

test('komponen livewire laporan dapat memicu kirim rekap ke whatsapp', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_node_url', 'http://127.0.0.1:3721');
    Setting::set('whatsapp_group_id', 'group-rekap@g.us');

    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\Reports\Index::class)
        ->assertSee('Kirim Rekap ke WA')
        ->call('sendWhatsAppRecap')
        ->assertSet('waFlashType', 'success')
        ->assertSee('Rekapitulasi berhasil dikirim otomatis ke grup WhatsApp')
        ->assertSee('Buka di WhatsApp Web');

    Http::assertSent(function ($request) {
        return $request->url() === 'http://127.0.0.1:3721/send'
            && str_contains($request['message'], 'REKAPITULASI PENGAWASAN HP')
            && !empty($request['file_base64'])
            && str_ends_with($request['file_name'], '.pdf')
            && $request['mimetype'] === 'application/pdf';
    });
});

test('komponen livewire validasi dapat mengirim rekap ke whatsapp', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_node_url', 'http://127.0.0.1:3721');
    Setting::set('whatsapp_group_id', 'group-validasi@g.us');

    $validator = User::where('username', 'validator')->first();
    $this->actingAs($validator);

    $validation = \App\Models\DailyValidation::create([
        'date' => now()->startOfDay(),
        'status' => \App\Enums\ValidationStatus::PENDING,
    ]);

    Livewire::test(\App\Livewire\Validations\Index::class)
        ->call('openReviewModal', $validation->id)
        ->assertSee('Kirim Rekap ke WA')
        ->assertSee('Kirim rekapitulasi harian ke WhatsApp')
        ->call('sendWhatsAppDailyRecap')
        ->assertSet('waFlashType', 'success')
        ->assertSee('berhasil dikirim ke grup WhatsApp');

    Http::assertSent(function ($request) {
        return $request->url() === 'http://127.0.0.1:3721/send'
            && !empty($request['file_base64'])
            && str_ends_with($request['file_name'], '.pdf');
    });
});

test('perintah artisan sipanda:send-validator-reminder mengirimkan pesan pengingat jika belum divalidasi', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_reminder_enabled', '1');
    Setting::set('whatsapp_reminder_time', '17:00');
    Setting::set('whatsapp_group_id', 'group-validator@g.us');

    $today = now()->format('Y-m-d');

    // Buat data validasi status PENDING
    \App\Models\DailyValidation::create([
        'date' => $today,
        'status' => \App\Enums\ValidationStatus::PENDING,
    ]);

    $exitCode = \Illuminate\Support\Facades\Artisan::call('sipanda:send-validator-reminder', [
        '--date' => $today,
    ]);

    expect($exitCode)->toBe(0);

    Http::assertSent(function ($request) {
        return $request->url() === 'http://127.0.0.1:3721/send'
            && str_contains($request['message'], 'PENGINGAT VALIDASI REKAPITULASI POS P2U')
            && str_contains($request['message'], 'Menunggu Validasi');
    });
});

test('perintah artisan sipanda:send-validator-reminder tidak mengirim jika rekap sudah disahkan', function () {
    Http::fake();

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_reminder_enabled', '1');
    Setting::set('whatsapp_group_id', 'group-validator@g.us');

    $today = now()->format('Y-m-d');
    $validator = User::where('username', 'validator')->first();

    // Rekap sudah VALIDATED
    \App\Models\DailyValidation::create([
        'date' => $today,
        'status' => \App\Enums\ValidationStatus::VALIDATED,
        'validated_by' => $validator->id,
        'validated_at' => now(),
    ]);

    $exitCode = \Illuminate\Support\Facades\Artisan::call('sipanda:send-validator-reminder', [
        '--date' => $today,
    ]);

    expect($exitCode)->toBe(0);

    Http::assertNothingSent();
});

test('pengaturan jadwal jam pengingat dan laporan dapat disimpan dan diuji melalui livewire settings', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    $this->actingAs($this->superAdmin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('whatsapp_enabled', true)
        ->set('whatsapp_group_id', 'group-utama@g.us')
        ->set('whatsapp_reminder_enabled', true)
        ->set('whatsapp_reminder_time', '16:30')
        ->set('whatsapp_reminder_target', '628111222333')
        ->set('whatsapp_report_enabled', true)
        ->set('whatsapp_report_time', '23:30')
        ->set('whatsapp_report_target', 'group-pimpinan@g.us')
        ->call('saveSettings')
        ->assertHasNoErrors()
        ->assertSee('berhasil disimpan');

    expect(Setting::whatsappReminderTime())->toBe('16:30');
    expect(Setting::whatsappReminderTarget())->toBe('628111222333');
    expect(Setting::whatsappReportTime())->toBe('23:30');
    expect(Setting::whatsappReportTarget())->toBe('group-pimpinan@g.us');

    // Uji coba kirim pengingat dan kirim laporan langsung dari komponen Settings
    Livewire::test(\App\Livewire\System\Settings::class)
        ->call('sendValidatorReminderTest')
        ->assertSet('waReminderTestResult.success', true)
        ->call('sendDailyReportTest')
        ->assertSet('waReportTestResult.success', true);

    Http::assertSent(function ($request) {
        return $request['to'] === '628111222333'
            && str_contains($request['message'], 'PENGINGAT VALIDASI');
    });

    Http::assertSent(function ($request) {
        return $request['to'] === 'group-pimpinan@g.us'
            && !empty($request['file_base64']);
    });
});

test('komponen livewire validasi dapat mengirim pengingat ke wa validator langsung dari modal', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_node_url', 'http://127.0.0.1:3721');
    Setting::set('whatsapp_group_id', 'group-validasi@g.us');

    $validator = User::where('username', 'validator')->first();
    $this->actingAs($validator);

    $validation = \App\Models\DailyValidation::create([
        'date' => now()->startOfDay(),
        'status' => \App\Enums\ValidationStatus::PENDING,
    ]);

    Livewire::test(\App\Livewire\Validations\Index::class)
        ->call('openReviewModal', $validation->id)
        ->assertSee('Kirim Pengingat ke WA')
        ->call('sendWhatsAppValidatorReminder')
        ->assertSet('waFlashType', 'success')
        ->assertSee('Pengingat validasi tanggal');

    Http::assertSent(function ($request) {
        return $request->url() === 'http://127.0.0.1:3721/send'
            && str_contains($request['message'], 'PENGINGAT VALIDASI REKAPITULASI POS P2U');
    });
});
