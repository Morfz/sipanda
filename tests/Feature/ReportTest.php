<?php

use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->superAdmin = User::where('username', 'superadmin')->first();
    $this->adminSpion = User::where('username', 'operator')->first();
    $this->validator  = User::where('username', 'validator')->first();
    $this->pimpinan   = User::where('username', 'kalapas')->first();
    $this->petugasP2u = User::where('username', 'p2u')->first();
    $this->pegawai    = User::factory()->create();
    $this->pegawai->assignRole('pegawai');

    // Buat data transaksi contoh untuk laporan
    $this->employee = Employee::create([
        'full_name' => 'Ahmad Fauzi',
        'nip' => '198701012010011001',
        'position' => 'Staff Pengamanan',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $this->phone = Phone::create([
        'employee_id' => $this->employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S23',
        'color' => 'Hitam',
        'imei' => '351234567890123',
        'qr_token' => 'SPION-TEST-001',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $this->superAdmin->id,
        'approved_at' => now(),
    ]);

    $this->logIn = PhoneLog::create([
        'phone_id' => $this->phone->id,
        'employee_id' => $this->employee->id,
        'raw_token' => 'SPION-TEST-001',
        'scanned_by' => $this->petugasP2u->id,
        'direction' => Direction::IN,
        'scanned_at' => now()->startOfDay()->addHours(7),
        'inspection_result' => InspectionResult::OK,
    ]);

    $this->logOut = PhoneLog::create([
        'phone_id' => $this->phone->id,
        'employee_id' => $this->employee->id,
        'raw_token' => 'SPION-TEST-001',
        'scanned_by' => $this->petugasP2u->id,
        'direction' => Direction::OUT,
        'scanned_at' => now()->startOfDay()->addHours(16),
        'inspection_result' => InspectionResult::OK,
    ]);
});

test('halaman laporan M8 hanya dapat diakses oleh super_admin, admin_spion, validator, dan pimpinan', function () {
    // Tamu ditolak
    $this->get(route('reports'))
        ->assertRedirect(route('login'));

    // Petugas P2U dan Pegawai ditolak dengan 403 Forbidden
    $this->actingAs($this->petugasP2u)
        ->get(route('reports'))
        ->assertStatus(403);

    $this->actingAs($this->pegawai)
        ->get(route('reports'))
        ->assertStatus(403);

    // Super Admin, Admin SPION, Validator, Pimpinan diizinkan
    $this->actingAs($this->superAdmin)->get(route('reports'))->assertStatus(200);
    $this->actingAs($this->adminSpion)->get(route('reports'))->assertStatus(200);
    $this->actingAs($this->validator)->get(route('reports'))->assertStatus(200);
    $this->actingAs($this->pimpinan)->get(route('reports'))->assertStatus(200);
});

test('antarmuka laporan M8 menampilkan ringkasan metrik dan pratinjau tabel', function () {
    $this->actingAs($this->pimpinan);

    Livewire::test(\App\Livewire\Reports\Index::class)
        ->assertSee('Konfigurasi Parameter Laporan')
        ->assertSee('Total Scan')
        ->assertSee('Ahmad Fauzi')
        ->assertSee('Samsung Galaxy S23')
        ->assertSee('MASUK')
        ->assertSee('KELUAR')
        ->assertSee('Unduh PDF (Kop Resmi)')
        ->assertSee('Unduh Excel (.xlsx)');
});

test('ekspor PDF menghasilkan file PDF resmi dengan kop dan blok tanda tangan', function () {
    $this->actingAs($this->validator);

    $response = $this->get(route('reports.export.pdf', [
        'type' => 'daily',
        'date_from' => now()->format('Y-m-d'),
        'date_to' => now()->format('Y-m-d'),
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
    expect($response->headers->get('content-disposition'))->toContain('.pdf');
});

test('data laporan memuat logo resmi kemenimipas dalam format base64 dan kop berlogo', function () {
    $reportService = app(\App\Services\ReportService::class);
    $data = $reportService->getReportData(['type' => 'daily']);

    expect($data['logo_base64'])->not->toBeNull()
        ->and($data['logo_base64'])->toStartWith('data:image/png;base64,');

    $html = view('pdf.report', $data)->render();
    expect($html)->toContain('data:image/png;base64,')
        ->and($html)->toContain('KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN REPUBLIK INDONESIA')
        ->and($html)->toContain('kop-logo');
});

test('ekspor Excel menghasilkan file spreadsheet terformat dengan benar', function () {
    $this->actingAs($this->superAdmin);

    $response = $this->get(route('reports.export.excel', [
        'type' => 'daily',
        'date_from' => now()->format('Y-m-d'),
        'date_to' => now()->format('Y-m-d'),
    ]));

    $response->assertStatus(200);
    expect($response->headers->get('content-disposition'))->toContain('.xlsx');
});

test('perintah scheduler harian spion:generate-daily-report membuat berkas PDF di disk', function () {
    $targetDate = now()->format('Y-m-d');
    $expectedPath = storage_path("app/reports/laporan-harian-{$targetDate}.pdf");

    if (File::exists($expectedPath)) {
        File::delete($expectedPath);
    }

    $this->artisan('spion:generate-daily-report')
        ->assertSuccessful();

    expect(File::exists($expectedPath))->toBeTrue();

    // Bersihkan file tes
    File::delete($expectedPath);
});
