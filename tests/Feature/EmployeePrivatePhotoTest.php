<?php

use App\Enums\UserRole;
use App\Livewire\Employees\Index as EmployeesIndex;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('private');
    Storage::fake('local');

    foreach (UserRole::cases() as $role) {
        Role::firstOrCreate(['name' => $role->value]);
    }

    $this->admin = User::factory()->create([
        'name' => 'Admin Spion Test',
        'email' => 'admin@spion.test',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->admin->assignRole(UserRole::ADMIN_SPION->value);

    $this->petugas = User::factory()->create([
        'name' => 'Petugas P2U Test',
        'email' => 'p2u@spion.test',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->petugas->assignRole(UserRole::PETUGAS_P2U->value);

    $this->legacyPegawai = User::factory()->create([
        'name' => 'Akun Pegawai Terlarang',
        'email' => 'pegawai@spion.test',
        'password' => Hash::make('Password123!'),
        'is_active' => true,
    ]);
    $this->legacyPegawai->assignRole(UserRole::PEGAWAI->value);
});

test('tamu tidak dapat mengakses rute foto pegawai secara langsung', function () {
    $employee = Employee::factory()->create(['photo_path' => 'employees/photos/test.jpg']);
    Storage::disk('private')->put('employees/photos/test.jpg', 'dummy image content');

    $response = $this->get(route('employees.photo', $employee));
    $response->assertRedirect(route('login'));
});

test('akun dengan peran pegawai ditolak 403 saat mengakses foto pegawai', function () {
    $employee = Employee::factory()->create(['photo_path' => 'employees/photos/test.jpg']);
    Storage::disk('private')->put('employees/photos/test.jpg', 'dummy image content');

    $this->actingAs($this->legacyPegawai);
    $response = $this->get(route('employees.photo', $employee));
    $response->assertStatus(403);
});

test('petugas_p2u dan admin_spion dapat mengakses foto pegawai dari disk private', function () {
    $employee = Employee::factory()->create(['photo_path' => 'employees/photos/test.jpg']);
    Storage::disk('private')->put('employees/photos/test.jpg', 'dummy binary photo content');

    $this->actingAs($this->petugas);
    $response = $this->get(route('employees.photo', $employee));
    $response->assertStatus(200);

    expect($employee->photo_url)->toBe(route('employees.photo', $employee));
});

test('perintah artisan spion:migrate-photos memindahkan foto dari public ke private', function () {
    // Siapkan foto di disk public
    $employee = Employee::factory()->create(['photo_path' => 'employees/photos/legacy.jpg']);
    Storage::disk('public')->put('employees/photos/legacy.jpg', 'legacy public content');

    // 1. Uji mode --dry-run
    $this->artisan('spion:migrate-photos --dry-run')
        ->expectsOutputToContain('SIMULASI (DRY-RUN)')
        ->assertExitCode(0);

    // Pada dry-run, berkas tetap ada di public dan belum ada di private
    expect(Storage::disk('public')->exists('employees/photos/legacy.jpg'))->toBeTrue();
    expect(Storage::disk('private')->exists('employees/photos/legacy.jpg'))->toBeFalse();

    // 2. Jalankan migrasi sesungguhnya
    $this->artisan('spion:migrate-photos')
        ->expectsOutputToContain('Foto Dipindahkan       : 1')
        ->assertExitCode(0);

    // Berkas kini berpindah ke disk private dan terhapus dari public
    expect(Storage::disk('private')->exists('employees/photos/legacy.jpg'))->toBeTrue();
    expect(Storage::disk('public')->exists('employees/photos/legacy.jpg'))->toBeFalse();
    expect(Storage::disk('private')->get('employees/photos/legacy.jpg'))->toBe('legacy public content');
});

test('unggah foto baru pada komponen Livewire Employees tersimpan di disk private', function () {
    $file = UploadedFile::fake()->image('foto_baru.jpg', 200, 200);

    Livewire::actingAs($this->admin)
        ->test(EmployeesIndex::class)
        ->set('nip', '198501012010011005')
        ->set('full_name', 'Budi Santoso')
        ->set('position', 'Staff KPLP')
        ->set('unit', 'KPLP')
        ->set('photo', $file)
        ->call('saveEmployee')
        ->assertHasNoErrors();

    $employee = Employee::where('nip', '198501012010011005')->first();
    expect($employee)->not->toBeNull();
    expect($employee->photo_path)->not->toBeNull();

    // Terbukti tersimpan di disk private, bukan public
    expect(Storage::disk('private')->exists($employee->photo_path))->toBeTrue();
    expect(Storage::disk('public')->exists($employee->photo_path))->toBeFalse();
});
