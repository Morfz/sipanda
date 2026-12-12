<?php

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Enums\ValidationStatus;
use App\Exports\PhoneReportExport;
use App\Http\Controllers\DashboardChartController;
use App\Livewire\Employees\Index as EmployeesIndex;
use App\Livewire\Phones\Index as PhonesIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\System\Status as SystemStatus;
use App\Livewire\Validations\Index as ValidationsIndex;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\ScanResult;
use App\Services\WhatsappService;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('modal edit registrasi hp terbuka tanpa error Employee::find dan menampilkan pemilik', function () {
    $admin = User::where('email', 'admin@spion.local')->firstOrFail();

    $employee = Employee::create([
        'nip' => '198801012012011001',
        'full_name' => 'Ahmad Fauzi',
        'position' => 'Staff KPLP',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
        'color' => 'Biru',
        'qr_token' => 'SPION-EDIT-001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(PhonesIndex::class)
        ->call('openEditModal', $phone->id)
        ->assertOk()
        ->assertSet('showFormModal', true)
        ->assertSee('Ahmad Fauzi');
});

test('selectAll di halaman registrasi hp mendukung filterStatus huruf kapital APPROVED', function () {
    $admin = User::where('email', 'admin@spion.local')->firstOrFail();

    $employee = Employee::create([
        'nip' => '198801012012011002',
        'full_name' => 'Rudi Hartono',
        'position' => 'Staff Kamtib',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Oppo',
        'model' => 'Reno 8',
        'color' => 'Hitam',
        'qr_token' => 'SPION-APPR-001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(PhonesIndex::class)
        ->set('filterStatus', 'APPROVED')
        ->set('selectAll', true)
        ->assertSet('selectedPhones', [(string) $phone->id]);
});

test('laporan tipe pegawai tidak gagal karena kolom nama salah', function () {
    $admin = User::where('email', 'admin@spion.local')->firstOrFail();

    $employee = Employee::create([
        'nip' => '198801012012011003',
        'full_name' => 'Dedi Kurniawan',
        'position' => 'Staff Binadik',
        'unit' => 'Binadik',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(ReportsIndex::class)
        ->set('reportType', 'employee')
        ->set('employeeId', (string) $employee->id)
        ->assertOk()
        ->assertSee('Dedi Kurniawan');
});

test('rejectDaily menolak perubahan jika validasi harian sudah VALIDATED dan terkunci', function () {
    $validator = User::where('email', 'validator@spion.local')->firstOrFail();

    $validation = DailyValidation::create([
        'date' => today()->toDateString(),
        'status' => ValidationStatus::VALIDATED,
        'validated_by' => $validator->id,
        'validated_at' => now(),
        'notes' => 'Sudah sah',
    ]);

    Livewire::actingAs($validator)
        ->test(ValidationsIndex::class)
        ->call('openReviewModal', $validation->id)
        ->set('rejectionNotes', 'Alasan pembatalan yang seharusnya ditolak')
        ->call('rejectDaily')
        ->assertSet('showReviewModal', false);

    expect($validation->fresh()->status)->toBe(ValidationStatus::VALIDATED);
});

test('PhoneReportExport memetakan direction null menjadi strip bukan KELUAR', function () {
    $log = new PhoneLog([
        'scanned_at' => now(),
        'direction' => null,
        'inspection_result' => null,
        'post' => 'P2U',
    ]);

    $export = new PhoneReportExport(['logs' => collect([$log])]);
    $row = $export->map($log);

    expect($row[6])->toBe('-');
});

test('Phone::generateUniqueToken memakai prefiks pengaturan qr_prefix', function () {
    Setting::set('qr_prefix', 'LAPASBJM-');

    $token = Phone::generateUniqueToken();

    expect($token)->toStartWith('LAPASBJM-');
});

test('WhatsappService tetap mengirim notifikasi anomali meski notify_scan nonaktif', function () {
    Http::fake([
        'http://127.0.0.1:3721/send' => Http::response(['success' => true], 200),
    ]);

    Setting::set('whatsapp_enabled', '1');
    Setting::set('whatsapp_node_url', 'http://127.0.0.1:3721');
    Setting::set('whatsapp_group_id', '12036304@g.us');
    Setting::set('whatsapp_notify_scan', '0');
    Setting::set('whatsapp_notify_anomaly', '1');

    $employee = Employee::create([
        'nip' => '198801012012011004',
        'full_name' => 'Hendra Wijaya',
        'position' => 'Staff',
        'unit' => 'Giatja',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy A54',
        'color' => 'Hitam',
        'qr_token' => 'SPION-WA-001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'inside',
        'registered_at' => now(),
    ]);

    $scanResult = new ScanResult(
        success: true,
        status: 'FLAGGED',
        message: 'HP masih tercatat di dalam',
        color: 'yellow',
        direction: Direction::IN,
        anomalyType: AnomalyType::STILL_INSIDE,
        phone: $phone,
        employee: $employee,
    );

    $service = new WhatsappService();
    $service->sendScanNotification($scanResult, 'Petugas P2U');

    Http::assertSentCount(1);
});

test('System\Status downloadBackup file tidak ditemukan tidak memicu error 500', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->firstOrFail();

    Livewire::actingAs($superAdmin)
        ->test(SystemStatus::class)
        ->call('downloadBackup', 'does-not-exist.zip')
        ->assertOk()
        ->assertSee('Berkas cadangan tidak ditemukan di server.');
});

test('Employees\Index pratinjau foto edit memakai route private employees.photo', function () {
    $admin = User::where('email', 'admin@spion.local')->firstOrFail();

    $employee = Employee::create([
        'nip' => '198801012012011005',
        'full_name' => 'Siti Aminah',
        'position' => 'Staff TU',
        'unit' => 'Tata Usaha',
        'photo_path' => 'employees/dummy.jpg',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(EmployeesIndex::class)
        ->call('openEditModal', $employee->id)
        ->assertOk()
        ->assertSee(route('employees.photo', $employee->id));
});

test('DashboardChartController::unitDistributionData menjumlahkan bucket Lainnya bukan menimpa', function () {
    $empA = Employee::create([
        'nip' => '198801012012011006',
        'full_name' => 'Pegawai Lainnya Satu',
        'position' => 'Staff',
        'unit' => 'Lainnya',
        'is_active' => true,
    ]);

    $empB = Employee::create([
        'nip' => '198801012012011007',
        'full_name' => 'Pegawai Unit Kosong',
        'position' => 'Staff',
        'unit' => '',
        'is_active' => true,
    ]);

    foreach ([$empA, $empB] as $idx => $emp) {
        Phone::create([
            'employee_id' => $emp->id,
            'brand' => 'Samsung',
            'model' => 'A54',
            'color' => 'Hitam',
            'qr_token' => 'SPION-UNIT-' . $idx,
            'status' => PhoneStatus::APPROVED,
            'current_location' => 'outside',
            'registered_at' => now(),
        ]);
    }

    Cache::forget('dashboard.unit_distribution');
    $chart = DashboardChartController::unitDistributionData();
    $lainnyaIdx = array_search('Lainnya', $chart['labels'], true);

    expect($lainnyaIdx)->not->toBeFalse();
    expect($chart['data'][$lainnyaIdx])->toBe(2);
});
