<?php

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Logs\Index as LogsIndex;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Models\Violation;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);

    $this->superAdmin = User::role(UserRole::SUPER_ADMIN->value)->first();
    $this->adminSpion = User::role(UserRole::ADMIN_SPION->value)->first();
    $this->validator = User::role(UserRole::VALIDATOR->value)->first();
    $this->petugasP2u = User::role(UserRole::PETUGAS_P2U->value)->first();
    $this->pimpinan = User::role(UserRole::PIMPINAN->value)->first();

    $this->employee = Employee::factory()->create([
        'full_name' => 'Budi Santoso',
        'nip' => '198501012010011001',
        'unit' => 'KPLP',
    ]);

    $this->phone = Phone::create([
        'employee_id' => $this->employee->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S21',
        'color' => 'Hitam',
        'imei' => '356789012345678',
        'qr_token' => 'SPION-TEST-QR01',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $this->superAdmin->id,
        'approved_at' => now(),
    ]);

    $this->phoneLog = PhoneLog::create([
        'phone_id' => $this->phone->id,
        'employee_id' => $this->employee->id,
        'scanned_by' => $this->petugasP2u->id,
        'raw_token' => 'SPION-TEST-QR01',
        'direction' => Direction::IN->value,
        'anomaly_type' => AnomalyType::MANUAL_FLAG->value,
        'scanned_at' => now(),
        'scanned_date' => now()->toDateString(),
        'scanned_hour' => now()->hour,
        'notes' => 'Tandai anomali pengujian tanpa surat izin',
    ]);

    $this->violation = Violation::create([
        'phone_log_id' => $this->phoneLog->id,
        'employee_id' => $this->employee->id,
        'phone_id' => $this->phone->id,
        'type' => AnomalyType::MANUAL_FLAG->value,
        'description' => 'Aktivitas pemindaian terdeteksi mencurigakan dan ditandai oleh petugas',
        'status' => 'open',
    ]);
});

test('[A1] Gate handle-anomaly mengizinkan super_admin, admin_spion, dan validator, serta menolak lainnya', function () {
    expect(Gate::forUser($this->superAdmin)->allows('handle-anomaly'))->toBeTrue();
    expect(Gate::forUser($this->adminSpion)->allows('handle-anomaly'))->toBeTrue();
    expect(Gate::forUser($this->validator)->allows('handle-anomaly'))->toBeTrue();

    expect(Gate::forUser($this->petugasP2u)->allows('handle-anomaly'))->toBeFalse();
    expect(Gate::forUser($this->pimpinan)->allows('handle-anomaly'))->toBeFalse();

    // User nonaktif ditolak
    $inactiveUser = User::factory()->create(['is_active' => false]);
    $inactiveUser->assignRole(UserRole::SUPER_ADMIN->value);
    expect(Gate::forUser($inactiveUser)->allows('handle-anomaly'))->toBeFalse();
});

test('[A1] Gate reopen-anomaly hanya mengizinkan super_admin dan validator, menolak admin_spion dan lainnya', function () {
    expect(Gate::forUser($this->superAdmin)->allows('reopen-anomaly'))->toBeTrue();
    expect(Gate::forUser($this->validator)->allows('reopen-anomaly'))->toBeTrue();

    expect(Gate::forUser($this->adminSpion)->allows('reopen-anomaly'))->toBeFalse();
    expect(Gate::forUser($this->petugasP2u)->allows('reopen-anomaly'))->toBeFalse();
    expect(Gate::forUser($this->pimpinan)->allows('reopen-anomaly'))->toBeFalse();

    // User nonaktif ditolak
    $inactiveUser = User::factory()->create(['is_active' => false]);
    $inactiveUser->assignRole(UserRole::SUPER_ADMIN->value);
    expect(Gate::forUser($inactiveUser)->allows('reopen-anomaly'))->toBeFalse();
});

test('[A1] Dashboard menampilkan tombol Tindak Lanjuti bagi yang berwenang dan menyembunyikannya bagi petugas_p2u dan pimpinan', function () {
    // super_admin melihat tombol
    $this->actingAs($this->superAdmin);
    Livewire::test(DashboardIndex::class)
        ->assertSee('Tindak Lanjuti');

    // admin_spion melihat tombol
    $this->actingAs($this->adminSpion);
    Livewire::test(DashboardIndex::class)
        ->assertSee('Tindak Lanjuti');

    // validator melihat tombol
    $this->actingAs($this->validator);
    Livewire::test(DashboardIndex::class)
        ->assertSee('Tindak Lanjuti');

    // petugas_p2u TIDAK melihat tombol
    $this->actingAs($this->petugasP2u);
    Livewire::test(DashboardIndex::class)
        ->assertDontSee('Tindak Lanjuti');

    // pimpinan TIDAK melihat tombol
    $this->actingAs($this->pimpinan);
    Livewire::test(DashboardIndex::class)
        ->assertDontSee('Tindak Lanjuti');
});

test('[A1] Aksi server penanganan anomali di Dashboard ditolak 403 untuk petugas_p2u dan pimpinan', function () {
    // petugas_p2u ditolak di openHandleModal
    $this->actingAs($this->petugasP2u);
    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->assertForbidden();

    // petugas_p2u ditolak di saveHandleViolation
    Livewire::test(DashboardIndex::class)
        ->set('selectedViolationId', $this->violation->id)
        ->set('handleNotes', 'Catatan klarifikasi pengujian yang valid dan panjang')
        ->call('saveHandleViolation')
        ->assertForbidden();

    // pimpinan ditolak di openHandleModal
    $this->actingAs($this->pimpinan);
    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->assertForbidden();

    // pimpinan ditolak di saveHandleViolation
    Livewire::test(DashboardIndex::class)
        ->set('selectedViolationId', $this->violation->id)
        ->set('handleNotes', 'Catatan klarifikasi pengujian yang valid dan panjang')
        ->call('saveHandleViolation')
        ->assertForbidden();
});

test('[A1] Validasi catatan tindak lanjut anomali wajib minimal 10 karakter dengan pesan bahasa Indonesia', function () {
    $this->actingAs($this->validator);

    // Catatan kosong
    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->set('handleNotes', '')
        ->call('saveHandleViolation')
        ->assertHasErrors(['handleNotes' => 'required'])
        ->assertSee('Catatan tindak lanjut wajib diisi.');

    // Catatan pendek (< 10 karakter)
    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->set('handleNotes', 'Pendek')
        ->call('saveHandleViolation')
        ->assertHasErrors(['handleNotes' => 'min'])
        ->assertSee('Catatan tindak lanjut minimal 10 karakter.');

    // Violation belum berubah
    expect($this->violation->fresh()->status)->toBe('open');
});

test('[A1] Tindak lanjut anomali berhasil menyimpan handled_by, handled_at, handled_note, dan activity_log tanpa mengubah phone_logs', function () {
    $this->actingAs($this->validator);

    $validNotes = 'Sudah diklarifikasi ke pegawai bersangkutan, ada surat izin tugas khusus.';

    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->set('handleNotes', $validNotes)
        ->call('saveHandleViolation')
        ->assertHasNoErrors()
        ->assertSet('showHandleModal', false);

    $freshViolation = $this->violation->fresh();
    expect($freshViolation->status)->toBe('handled');
    expect($freshViolation->handled_by)->toBe($this->validator->id);
    expect($freshViolation->handled_at)->not->toBeNull();
    expect($freshViolation->handled_note)->toBe($validNotes);

    // Integritas phone_logs terjaga (append-only)
    $freshPhoneLog = $this->phoneLog->fresh();
    expect($freshPhoneLog->direction)->toBe(Direction::IN);
    expect($freshPhoneLog->notes)->toBe('Tandai anomali pengujian tanpa surat izin');

    // Activity log Spatie tercatat
    $activity = Activity::where('log_name', 'violations')
        ->where('subject_type', Violation::class)
        ->where('subject_id', $this->violation->id)
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull();
    expect($activity->causer_id)->toBe($this->validator->id);
    expect($activity->description)->toContain($validNotes);
});

test('[A1] Idempotensi: tindak lanjut ganda tidak menimpa penindak lanjut pertama', function () {
    // Petugas pertama (validator) menangani
    $this->actingAs($this->validator);
    Livewire::test(DashboardIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->set('handleNotes', 'Penanganan awal oleh Ka.KPLP dengan verifikasi fisik')
        ->call('saveHandleViolation');

    $originalHandledAt = $this->violation->fresh()->handled_at;

    // Petugas kedua (super_admin) mencoba menangani kasus yang sama
    $this->actingAs($this->superAdmin);
    Livewire::test(DashboardIndex::class)
        ->set('selectedViolationId', $this->violation->id)
        ->set('handleNotes', 'Mencoba menimpa dengan catatan baru yang berbeda')
        ->call('saveHandleViolation');

    $violation = $this->violation->fresh();
    expect($violation->handled_by)->toBe($this->validator->id);
    expect($violation->handled_note)->toBe('Penanganan awal oleh Ka.KPLP dengan verifikasi fisik');
    expect($violation->handled_at->toIso8601String())->toBe($originalHandledAt->toIso8601String());
});

test('[A1] Kasus yang sudah ditindaklanjuti menampilkan informasi pelaku dan tombol Buka Kembali hanya untuk super_admin dan validator', function () {
    // Tandai ditangani
    $this->violation->update([
        'status' => 'handled',
        'handled_by' => $this->validator->id,
        'handled_at' => now(),
        'handled_note' => 'Klarifikasi telah selesai.',
        'notes' => 'Klarifikasi telah selesai.',
    ]);

    // super_admin melihat keterangan penanganan dan tombol Buka Kembali
    $this->actingAs($this->superAdmin);
    Livewire::test(DashboardIndex::class)
        ->assertSee('Ditindaklanjuti oleh')
        ->assertSee($this->validator->name)
        ->assertSee('Klarifikasi telah selesai.')
        ->assertDontSee('Tindak Lanjuti')
        ->assertSee('Buka Kembali');

    // validator melihat tombol Buka Kembali
    $this->actingAs($this->validator);
    Livewire::test(DashboardIndex::class)
        ->assertSee('Buka Kembali');

    // admin_spion TIDAK melihat tombol Buka Kembali
    $this->actingAs($this->adminSpion);
    Livewire::test(DashboardIndex::class)
        ->assertDontSee('Buka Kembali');

    // petugas_p2u dan pimpinan TIDAK melihat tombol Buka Kembali
    $this->actingAs($this->petugasP2u);
    Livewire::test(DashboardIndex::class)
        ->assertDontSee('Buka Kembali');

    $this->actingAs($this->pimpinan);
    Livewire::test(DashboardIndex::class)
        ->assertDontSee('Buka Kembali');
});

test('[A1] Buka kembali kasus anomali membutuhkan catatan minimal 10 karakter dan hanya dapat dilakukan oleh yang berwenang', function () {
    $this->violation->update([
        'status' => 'handled',
        'handled_by' => $this->adminSpion->id,
        'handled_at' => now(),
        'handled_note' => 'Sudah diselesaikan.',
    ]);

    // admin_spion ditolak 403 saat memanggil aksi buka kembali
    $this->actingAs($this->adminSpion);
    Livewire::test(DashboardIndex::class)
        ->call('openReopenModal', $this->violation->id)
        ->assertForbidden();

    // super_admin berhasil membuka kembali dengan catatan valid
    $this->actingAs($this->superAdmin);
    Livewire::test(DashboardIndex::class)
        ->call('openReopenModal', $this->violation->id)
        ->set('reopenNotes', '<10 char')
        ->call('saveReopenViolation')
        ->assertHasErrors(['reopenNotes' => 'min']);

    Livewire::test(DashboardIndex::class)
        ->call('openReopenModal', $this->violation->id)
        ->set('reopenNotes', 'Ditemukan indikasi ketidaksesuaian data, kasus dibuka kembali untuk investigasi')
        ->call('saveReopenViolation')
        ->assertHasNoErrors();

    $freshViolation = $this->violation->fresh();
    expect($freshViolation->status)->toBe('open');
    expect($freshViolation->handled_by)->toBeNull();
    expect($freshViolation->handled_at)->toBeNull();
});

test('[A1] Judul daftar anomali pada Dashboard sinkron dengan KPI Anomali Terbuka', function () {
    $this->actingAs($this->superAdmin);

    // Kasus 1: Ada 1 kasus anomali terbuka
    Livewire::test(DashboardIndex::class)
        ->assertSee('1 kasus terbuka')
        ->assertSee('Kasus Anomali');

    // Kasus 2: Buat 17 anomali terbuka tambahan (total 18 kasus terbuka)
    for ($i = 0; $i < 17; $i++) {
        Violation::create([
            'phone_log_id' => $this->phoneLog->id,
            'employee_id' => $this->employee->id,
            'phone_id' => $this->phone->id,
            'type' => AnomalyType::UNKNOWN_QR->value,
            'description' => "Kasus anomali tambahan ke-{$i}",
            'status' => 'open',
        ]);
    }
    \Illuminate\Support\Facades\Cache::forget('dashboard.metrics');

    // Judul harus menampilkan "5 dari 18 kasus terbuka" dan tautan ke Log & Anomali
    Livewire::test(DashboardIndex::class)
        ->assertSee('5 dari 18 kasus terbuka')
        ->assertSee(route('logs', ['anomaly' => 'ANY']));
});

test('[A1] Halaman Log & Anomali (Logs\\Index) menerapkan otorisasi dan aksi yang sama persis', function () {
    // super_admin melihat tombol Tindak Lanjut pada log yang memiliki anomali terbuka
    $this->actingAs($this->superAdmin);
    Livewire::test(LogsIndex::class)
        ->assertSee('Tindak Lanjut');

    // petugas_p2u TIDAK melihat tombol Tindak Lanjut
    $this->actingAs($this->petugasP2u);
    Livewire::test(LogsIndex::class)
        ->assertDontSee('Tindak Lanjut');

    // petugas_p2u ditolak 403 di aksi server
    Livewire::test(LogsIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->assertForbidden();

    // validator berhasil melakukan tindak lanjut di LogsIndex
    $this->actingAs($this->validator);
    Livewire::test(LogsIndex::class)
        ->call('openHandleModal', $this->violation->id)
        ->set('handleNotes', 'Tindak lanjut via halaman Log & Anomali oleh Ka.KPLP')
        ->call('saveHandleViolation')
        ->assertHasNoErrors();

    expect($this->violation->fresh()->status)->toBe('handled');
    expect($this->violation->fresh()->handled_note)->toBe('Tindak lanjut via halaman Log & Anomali oleh Ka.KPLP');
});

test('[A1] POST /livewire/update penanganan anomali dengan sesi nyata ditolak 403 untuk petugas_p2u', function () {
    // Dapatkan snapshot komponen resmi dari super_admin yang berhak
    $testComponent = Livewire::actingAs($this->superAdmin)->test(DashboardIndex::class);
    $snapshot = $testComponent->snapshot;
    $snapshotString = is_string($snapshot) ? $snapshot : json_encode($snapshot);

    auth()->logout();

    // Login sebagai petugas_p2u dengan sesi HTTP nyata
    $this->post('/login', [
        'email' => $this->petugasP2u->email,
        'password' => 'PasswordSPION2026!',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($this->petugasP2u);

    // Kirim request POST nyata ke endpoint /livewire/update dengan sesi petugas_p2u
    $response = $this->withHeaders(['X-Livewire' => 'true'])
        ->postJson('/livewire/update', [
            '_token' => csrf_token(),
            'components' => [
                [
                    'snapshot' => $snapshotString,
                    'updates' => [
                        'selectedViolationId' => $this->violation->id,
                        'handleNotes' => 'Catatan penyerang via HTTP update langsung',
                    ],
                    'calls' => [
                        [
                            'path' => '',
                            'method' => 'saveHandleViolation',
                            'params' => [],
                        ],
                    ],
                ],
            ],
        ]);

    $response->assertStatus(403);
    expect($this->violation->fresh()->status)->toBe('open');
});
