<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->admin = User::where('username', 'admin')->first();
    $this->petugasP2u = User::where('username', 'p2u')->first();
    $this->validator = User::where('username', 'validator')->first();
});

test('halaman pengaturan instansi hanya dapat diakses oleh admin', function () {
    $this->get(route('system.settings'))
        ->assertRedirect(route('login'));

    $this->actingAs($this->petugasP2u)
        ->get(route('system.settings'))
        ->assertStatus(403);

    $this->actingAs($this->validator)
        ->get(route('system.settings'))
        ->assertStatus(403);

    $this->actingAs($this->admin)
        ->get(route('system.settings'))
        ->assertStatus(200);
});

test('pengaturan instansi lengkap (kementerian, kanwil, satker, kontak, pejabat, batasan) berhasil diperbarui dan divalidasi', function () {
    $this->actingAs($this->admin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('institution_ministry', 'KEMENTERIAN HUKUM DAN HAM RI')
        ->set('institution_regional_office', 'KANTOR WILAYAH JAWA BARAT')
        ->set('institution_name', 'Lembaga Pemasyarakatan Kelas I Cirebon')
        ->set('institution_short_name', 'Lapas Kesambi')
        ->set('institution_city', 'Cirebon')
        ->set('institution_address', 'Jl. Kesambi No. 58, Kota Cirebon')
        ->set('institution_phone', '(0231) 203875')
        ->set('institution_email', 'lapas.cirebon@kemenkumham.go.id')
        ->set('institution_website', 'lapascirebon.kemenkumham.go.id')
        ->set('post_name', 'Pos Pengamanan Pintu Utama')
        ->set('kakplp_title', 'Kepala KPLP Kelas I')
        ->set('kakplp_name', 'Bambang Irawan, S.H.')
        ->set('kakplp_nip', '198001012002121001')
        ->set('kalapas_title', 'Kepala Lapas Kelas I')
        ->set('kalapas_name', 'Dr. Hendra Wijaya, Bc.I.P.')
        ->set('kalapas_nip', '197005051995031002')
        ->set('max_phones_per_employee', 3)
        ->set('backup_retention_days', 45)
        ->set('qr_prefix', 'LAPAS-CRB-')
        ->call('saveSettings')
        ->assertHasNoErrors()
        ->assertSee('berhasil disimpan');

    expect(Setting::institutionMinistry())->toBe('KEMENTERIAN HUKUM DAN HAM RI');
    expect(Setting::institutionRegionalOffice())->toBe('KANTOR WILAYAH JAWA BARAT');
    expect(Setting::institutionName())->toBe('Lembaga Pemasyarakatan Kelas I Cirebon');
    expect(Setting::institutionShortName())->toBe('Lapas Kesambi');
    expect(Setting::institutionCity())->toBe('Cirebon');
    expect(Setting::institutionAddress())->toBe('Jl. Kesambi No. 58, Kota Cirebon');
    expect(Setting::institutionPhone())->toBe('(0231) 203875');
    expect(Setting::institutionEmail())->toBe('lapas.cirebon@kemenkumham.go.id');
    expect(Setting::institutionWebsite())->toBe('lapascirebon.kemenkumham.go.id');
    expect(Setting::postName())->toBe('Pos Pengamanan Pintu Utama');
    expect(Setting::kakplpTitle())->toBe('Kepala KPLP Kelas I');
    expect(Setting::kakplpName())->toBe('Bambang Irawan, S.H.');
    expect(Setting::kakplpNip())->toBe('198001012002121001');
    expect(Setting::kalapasTitle())->toBe('Kepala Lapas Kelas I');
    expect(Setting::kalapasName())->toBe('Dr. Hendra Wijaya, Bc.I.P.');
    expect(Setting::kalapasNip())->toBe('197005051995031002');
    expect(Setting::maxPhonesPerEmployee())->toBe(3);
    expect(Setting::backupRetentionDays())->toBe(45);
    expect(Setting::qrPrefix())->toBe('LAPAS-CRB-');
});

test('validasi batas maksimal HP per pegawai ditegakkan antara 1 dan 5', function () {
    $this->actingAs($this->admin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('max_phones_per_employee', 0)
        ->call('saveSettings')
        ->assertHasErrors(['max_phones_per_employee'])
        ->set('max_phones_per_employee', 10)
        ->call('saveSettings')
        ->assertHasErrors(['max_phones_per_employee']);
});

test('validasi kolom wajib instansi ditegakkan', function () {
    $this->actingAs($this->admin);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('institution_ministry', '')
        ->set('institution_regional_office', '')
        ->set('institution_name', '')
        ->set('institution_city', '')
        ->call('saveSettings')
        ->assertHasErrors([
            'institution_ministry',
            'institution_regional_office',
            'institution_name',
            'institution_city',
        ]);
});

test('unggah logo kustom dan kembalikan ke logo default berfungsi', function () {
    Storage::fake('public');
    $this->actingAs($this->admin);

    $file = UploadedFile::fake()->image('custom-logo.png', 200, 200);

    Livewire::test(\App\Livewire\System\Settings::class)
        ->set('new_logo', $file)
        ->call('saveSettings')
        ->assertHasNoErrors();

    $savedLogo = Setting::institutionLogo();
    expect($savedLogo)->not->toBeEmpty();
    Storage::disk('public')->assertExists($savedLogo);

    // Kembalikan ke logo bawaan kementerian
    Livewire::test(\App\Livewire\System\Settings::class)
        ->call('resetLogo')
        ->assertHasNoErrors()
        ->assertSee('Logo instansi berhasil dikembalikan ke logo resmi default');

    expect(Setting::institutionLogo())->toBe('');
});

test('report service dan pdf menyertakan data hierarki kementerian dan kanwil dinamis', function () {
    Setting::set('institution_ministry', 'KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN RI');
    Setting::set('institution_regional_office', 'KANTOR WILAYAH JAWA TENGAH');
    Setting::set('institution_city', 'Semarang');

    $reportService = app(ReportService::class);
    $data = $reportService->getReportData([
        'type' => 'daily',
        'date_from' => now()->format('Y-m-d'),
        'date_to' => now()->format('Y-m-d'),
    ]);

    expect($data['institution']['ministry'])->toBe('KEMENTERIAN IMIGRASI DAN PEMASYARAKATAN RI');
    expect($data['institution']['regional_office'])->toBe('KANTOR WILAYAH JAWA TENGAH');
    expect($data['institution']['city'])->toBe('Semarang');

    $pdf = $reportService->generatePdf([
        'type' => 'daily',
        'date_from' => now()->format('Y-m-d'),
        'date_to' => now()->format('Y-m-d'),
    ]);

    expect($pdf->output())->not->toBeEmpty();
});
