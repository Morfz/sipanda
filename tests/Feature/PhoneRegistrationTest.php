<?php

use App\Enums\PhoneStatus;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('super_admin dan admin_spion dapat mengakses registrasi hp, peran lain ditolak 403', function () {
    $superAdmin = User::where('email', 'admin@spion.local')->first();
    $adminSpion = User::where('email', 'operator@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();
    $pimpinan = User::where('email', 'kalapas@spion.local')->first();
    $pegawai = User::factory()->create();
    $pegawai->assignRole('pegawai');

    // Diizinkan: 200 OK
    $this->actingAs($superAdmin)->get(route('phones'))->assertOk();
    $this->actingAs($adminSpion)->get(route('phones'))->assertOk();

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get(route('phones'))->assertStatus(403);
    $this->actingAs($validator)->get(route('phones'))->assertStatus(403);
    $this->actingAs($pimpinan)->get(route('phones'))->assertStatus(403);
    $this->actingAs($pegawai)->get(route('phones'))->assertStatus(403);
});

test('komponen livewire registrasi hp dapat dirender dengan statistik data', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198501012010011001',
        'full_name' => 'Bambang Irawan',
        'position' => 'Ka.KPLP',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S23',
        'color' => 'Hitam',
        'qr_token' => 'SPION-TEST001',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->assertStatus(200)
        ->assertSee('Bambang Irawan')
        ->assertSee('Galaxy S23')
        ->assertSee('SPION-TEST001')
        ->assertSee('Total HP Terdaftar')
        ->assertSee('Disetujui (QR Aktif)');
});

test('admin dapat mendaftarkan hp baru dengan status PENDING dan token SPION unik otomatis', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199002022015011002',
        'full_name' => 'Rian Hidayat',
        'position' => 'Staf Kamtib',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('openCreateModal')
        ->set('employee_id', (string) $employee->id)
        ->set('brand', 'Xiaomi')
        ->set('model', 'Redmi Note 12')
        ->set('color', 'Biru')
        ->set('imei', '861234567890123')
        ->set('phone_number', '081234567890')
        ->set('notes', 'Casing hitam polos')
        ->call('savePhone')
        ->assertHasNoErrors();

    $phone = Phone::where('employee_id', $employee->id)->first();
    expect($phone)->not->toBeNull();
    expect($phone->brand)->toBe('Xiaomi');
    expect($phone->model)->toBe('Redmi Note 12');
    expect($phone->status)->toBe(PhoneStatus::PENDING);
    expect($phone->qr_token)->toStartWith('SIPANDA-');

    // Verifikasi activity log
    $activity = Activity::where('log_name', 'phones')->latest()->first();
    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Xiaomi Redmi Note 12');
});

test('pendaftaran hp baru ditolak jika pegawai telah mencapai batas maksimal max_phones_per_employee', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    // Pastikan batas adalah 2 HP
    Setting::set('max_phones_per_employee', 2);

    $employee = Employee::create([
        'nip' => '199203032018011003',
        'full_name' => 'Ahmad Dani',
        'position' => 'Petugas P2U',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    // Daftarkan HP 1 (Approved)
    Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy A54',
        'color' => 'Hitam',
        'qr_token' => 'SPION-HP111',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    // Daftarkan HP 2 (Pending)
    Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'iPhone',
        'model' => '13',
        'color' => 'Putih',
        'qr_token' => 'SPION-HP222',
        'status' => PhoneStatus::PENDING,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    // Percobaan daftarkan HP 3 (Harus ditolak karena sudah mencapai batas 2)
    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('openCreateModal')
        ->set('employee_id', (string) $employee->id)
        ->set('brand', 'Vivo')
        ->set('model', 'V27')
        ->set('color' , 'Emas')
        ->call('savePhone')
        ->assertHasErrors(['employee_id']);

    // Pastikan HP 3 tidak tersimpan di database
    expect(Phone::where('employee_id', $employee->id)->count())->toBe(2);
});

test('admin dapat mengubah batas maksimal hp per pegawai di tabel settings', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('openLimitModal')
        ->set('maxPhonesLimit', 3)
        ->call('saveLimit')
        ->assertHasNoErrors();

    expect(Setting::maxPhonesPerEmployee())->toBe(3);
});

test('admin dapat menyetujui (APPROVE) pendaftaran hp, status menjadi APPROVED dan mencatat approver', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199304042019011004',
        'full_name' => 'Dewi Sartika',
        'position' => 'Kasubsi Portatib',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Oppo',
        'model' => 'Reno 8',
        'color' => 'Hitam',
        'qr_token' => 'SPION-OPPO01',
        'status' => PhoneStatus::PENDING,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('confirmAction', $phone->id, 'approve')
        ->call('executeAction');

    $phone->refresh();
    expect($phone->status)->toBe(PhoneStatus::APPROVED);
    expect($phone->approved_by)->toBe($admin->id);
    expect($phone->approved_at)->not->toBeNull();
    expect($phone->isApproved())->toBeTrue();
});

test('admin dapat menolak (REJECT) pendaftaran hp beserta catatan alasan', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199405052020011005',
        'full_name' => 'Fajar Nugraha',
        'position' => 'Staf Binadik',
        'unit' => 'Binadik',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Infinix',
        'model' => 'Hot 30',
        'color' => 'Hijau',
        'qr_token' => 'SPION-INF01',
        'status' => PhoneStatus::PENDING,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('confirmAction', $phone->id, 'reject')
        ->set('actionReason', 'Kamera rusak dan spesifikasi tidak sesuai')
        ->call('executeAction');

    $phone->refresh();
    expect($phone->status)->toBe(PhoneStatus::REJECTED);
    expect($phone->notes)->toContain('Kamera rusak dan spesifikasi tidak sesuai');
});

test('admin dapat mencabut izin bawa hp (REVOKE)', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199506062021011006',
        'full_name' => 'Gilang Pratama',
        'position' => 'Anggota Jaga',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'A14',
        'color' => 'Hitam',
        'qr_token' => 'SPION-SAM14',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('confirmAction', $phone->id, 'revoke')
        ->set('actionReason', 'Pegawai pindah tugas luar')
        ->call('executeAction');

    $phone->refresh();
    expect($phone->status)->toBe(PhoneStatus::REVOKED);
    expect($phone->isRevoked())->toBeTrue();
    expect($phone->notes)->toContain('Pegawai pindah tugas luar');
});

test('admin dapat menerbitkan ulang token QR (reissue) dan membatalkan token lama', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199607072022011007',
        'full_name' => 'Hendro Prasetyo',
        'position' => 'Staf Giatja',
        'unit' => 'Giatja',
        'is_active' => true,
    ]);

    $oldToken = 'SPION-OLDTOKEN99';

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Realme',
        'model' => 'C55',
        'color' => 'Emas',
        'qr_token' => $oldToken,
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('confirmAction', $phone->id, 'reissue')
        ->call('executeAction');

    $phone->refresh();
    expect($phone->qr_token)->not->toBe($oldToken);
    expect($phone->qr_token)->toStartWith('SIPANDA-');
    expect($phone->notes)->toContain($oldToken);
});

test('stiker qr hanya dapat dicetak jika status hp adalah APPROVED', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199708082023011008',
        'full_name' => 'Indra Gunawan',
        'position' => 'Staf Kamtib',
        'unit' => 'Kamtib',
        'is_active' => true,
    ]);

    // HP pending
    $pendingPhone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Vivo',
        'model' => 'Y16',
        'color' => 'Hitam',
        'qr_token' => 'SPION-PENDING1',
        'status' => PhoneStatus::PENDING,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    // Akses cetak HP pending harus ditolak / redirect back
    $response = $this->actingAs($admin)->get(route('phones.sticker', $pendingPhone->id));
    $response->assertSessionHas('error');

    // HP approved
    $pendingPhone->status = PhoneStatus::APPROVED;
    $pendingPhone->approved_by = $admin->id;
    $pendingPhone->approved_at = now();
    $pendingPhone->save();

    // Akses cetak HP approved berhasil menghasilkan respons berkas PDF
    $responseApproved = $this->actingAs($admin)->get(route('phones.sticker', $pendingPhone->id));
    $responseApproved->assertOk();
    $responseApproved->assertHeader('content-type', 'application/pdf');
});

test('cetak massal stiker pdf kertas A4 berhasil menghasilkan dokumen PDF', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199809092024011009',
        'full_name' => 'Joko Susilo',
        'position' => 'Komandan Jaga B',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy M14',
        'color' => 'Biru',
        'qr_token' => 'SPION-MASS01',
        'status' => PhoneStatus::APPROVED,
        'current_location' => 'outside',
        'registered_at' => now(),
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('phones.stickers.mass'));
    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');

    // Uji dengan parameter ids tertentu (hanya cetak HP terpilih)
    $responseFiltered = $this->actingAs($admin)->get(route('phones.stickers.mass', ['ids' => $phone->id]));
    $responseFiltered->assertOk();
    $responseFiltered->assertHeader('content-type', 'application/pdf');

    // Uji dengan parameter ids tidak valid / non-numeric / tidak ada di DB (T-06)
    $responseInvalid = $this->actingAs($admin)->get(route('phones.stickers.mass', ['ids' => 'abc,null,999999']));
    $responseInvalid->assertRedirect();
    $responseInvalid->assertSessionHas('error');

    // Uji bahwa HP berstatus PENDING tidak dapat dicetak lewat ids massal
    $phonePending = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Oppo',
        'model' => 'A78',
        'color' => 'Hitam',
        'qr_token' => 'SPION-PENDING01',
        'status' => PhoneStatus::PENDING,
    ]);
    $responsePending = $this->actingAs($admin)->get(route('phones.stickers.mass', ['ids' => $phonePending->id]));
    $responsePending->assertRedirect();
    $responsePending->assertSessionHas('error');
});

test('komponen livewire registrasi hp mendukung seleksi checkbox stiker', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199910102025011099',
        'full_name' => 'Pegawai Seleksi',
        'position' => 'Staff',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phoneApproved1 = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Samsung',
        'model' => 'S23',
        'color' => 'Hitam',
        'qr_token' => 'SPION-SEL01',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    $phoneApproved2 = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Apple',
        'model' => 'iPhone 15',
        'color' => 'Biru',
        'qr_token' => 'SPION-SEL02',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $admin->id,
        'approved_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(App\Livewire\Phones\Index::class)
        ->assertSee('SPION-SEL01')
        ->set('selectAll', true)
        ->assertCount('selectedPhones', 2)
        ->assertSee('2 Handphone Terpilih')
        ->call('deselectAll')
        ->assertCount('selectedPhones', 0)
        ->assertDontSee('Handphone Terpilih')
        ->set('selectedPhones', [(string)$phoneApproved1->id])
        ->assertSee('1 Handphone Terpilih')
        ->set('filterStatus', 'pending')
        ->assertCount('selectedPhones', 0)
        ->set('selectAll', true)
        ->assertCount('selectedPhones', 0);
});

test('admin dapat menghapus hp menggunakan soft delete', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $employee = Employee::create([
        'nip' => '199910102025011010',
        'full_name' => 'Kurniawan',
        'position' => 'Petugas P2U',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $employee->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi 12',
        'color' => 'Hitam',
        'qr_token' => 'SPION-DEL01',
        'status' => PhoneStatus::PENDING,
        'current_location' => 'outside',
        'registered_at' => now(),
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('confirmDelete', $phone->id)
        ->call('deletePhone');

    expect(Phone::find($phone->id))->toBeNull();
    expect(Phone::withTrashed()->find($phone->id))->not->toBeNull();
});

test('modal pendaftaran menyajikan daftar pegawai aktif dengan unit dan jabatan untuk fitur pencarian cepat', function () {
    $admin = User::where('email', 'operator@spion.local')->first();

    $activeEmp = Employee::create([
        'nip' => '199505052020011055',
        'full_name' => 'Hendro Setiawan',
        'position' => 'Staf Giatja',
        'unit' => 'Giatja',
        'is_active' => true,
    ]);

    $inactiveEmp = Employee::create([
        'nip' => '199505052020011056',
        'full_name' => 'Budi Nonaktif',
        'position' => 'Staf Mutasi',
        'unit' => 'Tata Usaha',
        'is_active' => false,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(\App\Livewire\Phones\Index::class)
        ->call('openCreateModal');

    $employeesList = $component->viewData('employeesList');
    expect($employeesList->pluck('id'))->toContain($activeEmp->id);
    expect($employeesList->pluck('id'))->not->toContain($inactiveEmp->id);
    expect($employeesList->where('id', $activeEmp->id)->first()->position)->toBe('Staf Giatja');
});
