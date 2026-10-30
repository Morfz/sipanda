<?php

use App\Enums\AnomalyType;
use App\Enums\Direction;
use App\Enums\InspectionResult;
use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Enums\ValidationStatus;
use App\Models\DailyValidation;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\PhoneLog;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Buat peran-peran resmi
    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }
});

test('super admin tidak dapat menghapus akunnya sendiri', function () {
    $superAdmin = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $response = $this->actingAs($superAdmin)->delete(route('users.destroy', $superAdmin), [
        'password' => 'password123',
    ]);

    $response->assertStatus(403);
    expect(User::find($superAdmin->id))->not->toBeNull();
});

test('tidak dapat menghapus super admin aktif terakhir', function () {
    $superAdmin = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    // Buat super admin lain yang mencoba menghapus
    $superAdmin2 = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => false, // tidak aktif, sehingga $superAdmin adalah satu-satunya yang aktif
    ]);
    $superAdmin2->assignRole(UserRole::SUPER_ADMIN->value);

    $response = $this->actingAs($superAdmin2)->delete(route('users.destroy', $superAdmin), [
        'password' => 'password123',
    ]);

    $response->assertStatus(403);
    expect(User::find($superAdmin->id))->not->toBeNull();
});

test('super admin dapat menghapus super admin lain jika masih ada super admin aktif lainnya', function () {
    $superAdmin1 = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin1->assignRole(UserRole::SUPER_ADMIN->value);

    $superAdmin2 = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin2->assignRole(UserRole::SUPER_ADMIN->value);

    $response = $this->actingAs($superAdmin1)->delete(route('users.destroy', $superAdmin2), [
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('users.index'));
    // Tanpa riwayat, akun superAdmin2 dihapus permanen
    expect(User::withTrashed()->find($superAdmin2->id))->toBeNull();
});

test('penghapusan akun wajib mengonfirmasi kata sandi pelaku yang valid', function () {
    $superAdmin = User::factory()->create([
        'password' => Hash::make('passwordBenar123'),
        'is_active' => true,
    ]);
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $target = User::factory()->create();
    $target->assignRole(UserRole::PETUGAS_P2U->value);

    // 1. Tanpa kata sandi
    $response = $this->actingAs($superAdmin)->delete(route('users.destroy', $target), []);
    $response->assertSessionHasErrors(['password']);
    expect(User::find($target->id))->not->toBeNull();

    // 2. Kata sandi salah
    $response = $this->actingAs($superAdmin)->delete(route('users.destroy', $target), [
        'password' => 'kataSandiSalah',
    ]);
    $response->assertSessionHasErrors(['password']);
    expect(User::find($target->id))->not->toBeNull();

    // 3. Kata sandi benar
    $response = $this->actingAs($superAdmin)->delete(route('users.destroy', $target), [
        'password' => 'passwordBenar123',
    ]);
    $response->assertRedirect(route('users.index'));
    expect(User::withTrashed()->find($target->id))->toBeNull();
});

test('admin spion hanya boleh menghapus petugas_p2u, validator, dan pimpinan', function () {
    $adminSpion = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $adminSpion->assignRole(UserRole::ADMIN_SPION->value);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $otherAdminSpion = User::factory()->create();
    $otherAdminSpion->assignRole(UserRole::ADMIN_SPION->value);

    $petugas = User::factory()->create();
    $petugas->assignRole(UserRole::PETUGAS_P2U->value);

    $validator = User::factory()->create();
    $validator->assignRole(UserRole::VALIDATOR->value);

    $pimpinan = User::factory()->create();
    $pimpinan->assignRole(UserRole::PIMPINAN->value);

    // Admin SPION tolak menghapus Super Admin (403)
    $this->actingAs($adminSpion)->delete(route('users.destroy', $superAdmin), [
        'password' => 'password123',
    ])->assertStatus(403);
    expect(User::find($superAdmin->id))->not->toBeNull();

    // Admin SPION tolak menghapus sesama Admin SPION (403)
    $this->actingAs($adminSpion)->delete(route('users.destroy', $otherAdminSpion), [
        'password' => 'password123',
    ])->assertStatus(403);
    expect(User::find($otherAdminSpion->id))->not->toBeNull();

    // Admin SPION boleh menghapus petugas_p2u
    $this->actingAs($adminSpion)->delete(route('users.destroy', $petugas), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));
    expect(User::withTrashed()->find($petugas->id))->toBeNull();

    // Admin SPION boleh menghapus validator
    $this->actingAs($adminSpion)->delete(route('users.destroy', $validator), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));
    expect(User::withTrashed()->find($validator->id))->toBeNull();

    // Admin SPION boleh menghapus pimpinan
    $this->actingAs($adminSpion)->delete(route('users.destroy', $pimpinan), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));
    expect(User::withTrashed()->find($pimpinan->id))->toBeNull();
});

test('akun tanpa riwayat di tabel mana pun akan dihapus secara permanen (forceDelete)', function () {
    $superAdmin = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $cleanUser = User::factory()->create([
        'name' => 'Budi Tanpa Riwayat',
        'username' => 'buditanpariwayat',
    ]);
    $cleanUser->assignRole(UserRole::PETUGAS_P2U->value);

    expect($cleanUser->hasHistory())->toBeFalse();

    $this->actingAs($superAdmin)->delete(route('users.destroy', $cleanUser), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));

    // Benar-benar terhapus permanen dari tabel users
    expect(User::withTrashed()->find($cleanUser->id))->toBeNull();

    // Terpencatatan di activity log dengan jenis tindakan force_delete
    $log = Activity::where('properties->action_type', 'force_delete')->latest()->first();
    expect($log)->not->toBeNull()
        ->and($log->properties['target_name'])->toBe('Budi Tanpa Riwayat')
        ->and($log->properties['target_username'])->toBe('buditanpariwayat');
});

test('akun dengan riwayat pemindaian (phone_logs) diarsipkan via soft delete dan dinonaktifkan', function () {
    $superAdmin = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $officer = User::factory()->create(['is_active' => true]);
    $officer->assignRole(UserRole::PETUGAS_P2U->value);

    $emp = Employee::factory()->create();
    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S23',
        'color' => 'Hitam',
        'qr_token' => 'SPION-' . strtoupper(\Illuminate\Support\Str::random(16)),
        'status' => PhoneStatus::APPROVED,
    ]);

    // Beri riwayat pemindaian
    PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $emp->id,
        'raw_token' => $phone->qr_token,
        'direction' => Direction::IN,
        'scanned_at' => now(),
        'scanned_by' => $officer->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
    ]);

    expect($officer->hasHistory())->toBeTrue();

    $this->actingAs($superAdmin)->delete(route('users.destroy', $officer), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));

    // Tidak boleh terhapus permanen, melainkan diarsipkan
    expect(User::find($officer->id))->toBeNull()
        ->and(User::onlyTrashed()->find($officer->id))->not->toBeNull()
        ->and(User::onlyTrashed()->find($officer->id)->is_active)->toBeFalse();

    // Tercatat di activity log
    $log = Activity::where('properties->action_type', 'archive')->latest()->first();
    expect($log)->not->toBeNull()
        ->and($log->properties['target_id'])->toBe($officer->id);
});

test('akun dengan riwayat validasi harian, approver HP, atau handler pelanggaran diarsipkan', function () {
    $superAdmin = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    // 1. Validator
    $validatorUser = User::factory()->create(['is_active' => true]);
    $validatorUser->assignRole(UserRole::VALIDATOR->value);
    DailyValidation::create([
        'date' => '2026-10-30',
        'validated_by' => $validatorUser->id,
        'status' => ValidationStatus::VALIDATED,
        'validated_at' => now(),
    ]);
    expect($validatorUser->hasHistory())->toBeTrue();

    $this->actingAs($superAdmin)->delete(route('users.destroy', $validatorUser), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));
    expect(User::onlyTrashed()->find($validatorUser->id))->not->toBeNull();

    // 2. Approver HP
    $approverUser = User::factory()->create(['is_active' => true]);
    $approverUser->assignRole(UserRole::ADMIN_SPION->value);
    $emp = Employee::factory()->create();
    Phone::create([
        'employee_id' => $emp->id,
        'approved_by' => $approverUser->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
        'color' => 'Biru',
        'qr_token' => 'SPION-' . strtoupper(\Illuminate\Support\Str::random(16)),
        'status' => PhoneStatus::APPROVED,
    ]);
    expect($approverUser->hasHistory())->toBeTrue();

    $this->actingAs($superAdmin)->delete(route('users.destroy', $approverUser), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));
    expect(User::onlyTrashed()->find($approverUser->id))->not->toBeNull();
});

test('penghapusan atau pengarsipan akun mengakhiri semua sesi login akun target', function () {
    $superAdmin = User::factory()->create([
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $target = User::factory()->create();
    $target->assignRole(UserRole::PETUGAS_P2U->value);

    // Buat 2 sesi aktif untuk target di tabel sessions
    DB::table('sessions')->insert([
        [
            'id' => 'session-token-1',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
        [
            'id' => 'session-token-2',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
    ]);

    expect(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(2);

    $this->actingAs($superAdmin)->delete(route('users.destroy', $target), [
        'password' => 'password123',
    ])->assertRedirect(route('users.index'));

    // Sesi harus terhapus bersih
    expect(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
});

test('daftar pengguna menyembunyikan akun terarsip secara default dan menampilkannya pada filter status archived', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $activeUser = User::factory()->create(['name' => 'Petugas Aktif']);
    $activeUser->assignRole(UserRole::PETUGAS_P2U->value);

    $archivedUser = User::factory()->create(['name' => 'Petugas Terarsip']);
    $archivedUser->assignRole(UserRole::PETUGAS_P2U->value);
    $archivedUser->delete(); // soft delete

    // Default: akun terarsip tidak muncul
    $response = $this->actingAs($superAdmin)->get(route('users.index'));
    $response->assertStatus(200);
    $response->assertSee('Petugas Aktif');
    $response->assertDontSee('Petugas Terarsip');

    // Filter archived: akun terarsip muncul
    $responseArchived = $this->actingAs($superAdmin)->get(route('users.index', ['status' => 'archived']));
    $responseArchived->assertStatus(200);
    $responseArchived->assertSee('Petugas Terarsip');
    $responseArchived->assertDontSee('Petugas Aktif');
});

test('hanya super admin yang berwenang memulihkan akun terarsip', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $adminSpion = User::factory()->create();
    $adminSpion->assignRole(UserRole::ADMIN_SPION->value);

    $archivedUser = User::factory()->create([
        'name' => 'Akun Terarsip',
        'is_active' => false,
    ]);
    $archivedUser->assignRole(UserRole::PETUGAS_P2U->value);
    $archivedUser->delete();

    // Admin SPION ditolak (403)
    $this->actingAs($adminSpion)->patch(route('users.restore', $archivedUser->id))
        ->assertStatus(403);
    expect($archivedUser->fresh()->trashed())->toBeTrue();

    // Super Admin berhasil memulihkan
    $this->actingAs($superAdmin)->patch(route('users.restore', $archivedUser->id))
        ->assertRedirect();

    $archivedUser->refresh();
    expect($archivedUser->trashed())->toBeFalse()
        ->and($archivedUser->is_active)->toBeTrue();

    // Tercatat di activity log
    $log = Activity::where('properties->action_type', 'restore')->latest()->first();
    expect($log)->not->toBeNull()
        ->and($log->properties['target_name'])->toBe('Akun Terarsip');
});

test('username dan NIP akun terarsip tetap dicadangkan dan ditolak dengan pesan galat yang jelas', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(UserRole::SUPER_ADMIN->value);

    $archivedUser = User::factory()->create([
        'username' => 'petugas_arsip',
        'nip' => '198710202010121001',
        'email' => 'arsip@spion.local',
    ]);
    $archivedUser->assignRole(UserRole::PETUGAS_P2U->value);
    $archivedUser->delete();

    // 1. Coba buat akun baru dengan username yang sama
    $resUsername = $this->actingAs($superAdmin)->post(route('users.store'), [
        'name' => 'Akun Baru Username Duplikat',
        'email' => 'baru1@spion.local',
        'username' => 'petugas_arsip',
        'role' => UserRole::PETUGAS_P2U->value,
        'password' => 'password123',
    ]);
    $resUsername->assertSessionHasErrors([
        'username' => 'Username ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
    ]);

    // 2. Coba buat akun baru dengan NIP yang sama
    $resNip = $this->actingAs($superAdmin)->post(route('users.store'), [
        'name' => 'Akun Baru NIP Duplikat',
        'email' => 'baru2@spion.local',
        'nip' => '198710202010121001',
        'role' => UserRole::PETUGAS_P2U->value,
        'password' => 'password123',
    ]);
    $resNip->assertSessionHasErrors([
        'nip' => 'NIP ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
    ]);

    // 3. Coba buat akun baru dengan email yang sama
    $resEmail = $this->actingAs($superAdmin)->post(route('users.store'), [
        'name' => 'Akun Baru Email Duplikat',
        'email' => 'arsip@spion.local',
        'role' => UserRole::PETUGAS_P2U->value,
        'password' => 'password123',
    ]);
    $resEmail->assertSessionHasErrors([
        'email' => 'Email ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali.',
    ]);
});

test('relasi scanner dan validator yang diarsipkan tidak galat dan tetap menampilkan label diarsipkan', function () {
    $officer = User::factory()->create(['name' => 'Kurniawan P2U']);
    $officer->assignRole(UserRole::PETUGAS_P2U->value);

    $validator = User::factory()->create(['name' => 'Bambang KaKPLP']);
    $validator->assignRole(UserRole::VALIDATOR->value);

    $emp = Employee::factory()->create();
    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Samsung',
        'model' => 'Galaxy S23',
        'color' => 'Hitam',
        'qr_token' => 'SPION-' . strtoupper(\Illuminate\Support\Str::random(16)),
        'status' => PhoneStatus::APPROVED,
    ]);

    $log = PhoneLog::create([
        'phone_id' => $phone->id,
        'employee_id' => $emp->id,
        'raw_token' => $phone->qr_token,
        'direction' => Direction::IN,
        'scanned_at' => now(),
        'scanned_by' => $officer->id,
        'post' => 'P2U',
        'inspection_result' => InspectionResult::OK,
    ]);

    $validation = DailyValidation::create([
        'date' => '2026-10-30',
        'validated_by' => $validator->id,
        'status' => ValidationStatus::VALIDATED,
        'validated_at' => now(),
    ]);

    // Soft delete kedua akun
    $officer->delete();
    $validator->delete();

    // Query ulang PhoneLog dan DailyValidation
    $freshLog = PhoneLog::with('scanner')->find($log->id);
    expect($freshLog->scanner)->not->toBeNull()
        ->and($freshLog->scanner->trashed())->toBeTrue()
        ->and($freshLog->scanner_name)->toBe('Kurniawan P2U (diarsipkan)');

    $freshValidation = DailyValidation::with('validator')->find($validation->id);
    expect($freshValidation->validator)->not->toBeNull()
        ->and($freshValidation->validator->trashed())->toBeTrue()
        ->and($freshValidation->validator_name)->toBe('Bambang KaKPLP (diarsipkan)');
});
