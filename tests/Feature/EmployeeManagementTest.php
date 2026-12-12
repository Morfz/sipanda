<?php

use App\Enums\UserRole;
use App\Imports\EmployeesImport;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
});

test('admin dapat mengakses master pegawai, peran lain ditolak 403', function () {
    $admin = User::where('email', 'admin@spion.local')->first();
    $p2u = User::where('email', 'p2u@spion.local')->first();
    $validator = User::where('email', 'validator@spion.local')->first();

    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $pegawai = User::factory()->create();
    $pegawai->assignRole(UserRole::PEGAWAI->value);

    // Diizinkan: 200 OK
    $this->actingAs($admin)->get(route('employees'))->assertOk();

    // Ditolak: 403 Forbidden
    $this->actingAs($p2u)->get(route('employees'))->assertStatus(403);
    $this->actingAs($validator)->get(route('employees'))->assertStatus(403);
    $this->actingAs($pegawai)->get(route('employees'))->assertStatus(403);
});

test('komponen livewire master pegawai dapat dirender dengan statistik data', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    Employee::create([
        'nip' => '198501012010011001',
        'full_name' => 'Bambang Pamungkas',
        'position' => 'Petugas P2U',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    Employee::create([
        'nip' => '198902022012011002',
        'full_name' => 'Siti Rohimah',
        'position' => 'Staf Tata Usaha',
        'unit' => 'Tata Usaha',
        'is_active' => false,
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->assertStatus(200)
        ->assertSee('Bambang Pamungkas')
        ->assertSee('198501012010011001')
        ->assertSee('Siti Rohimah')
        ->assertSee('Total Pegawai')
        ->assertSee('Pegawai Aktif')
        ->assertSee('Pegawai Nonaktif');
});

test('admin dapat menambah pegawai baru dan mencatat activity log', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->call('openCreateModal')
        ->set('nip', '199001012015011005')
        ->set('full_name', 'Hendra Setiawan, S.H.')
        ->set('position', 'Komandan Jaga A')
        ->set('unit', 'KPLP')
        ->set('phone_number', '081234567890')
        ->set('is_active', true)
        ->call('saveEmployee')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('employees', [
        'nip' => '199001012015011005',
        'full_name' => 'Hendra Setiawan, S.H.',
        'position' => 'Komandan Jaga A',
        'unit' => 'KPLP',
        'is_active' => 1,
    ]);

    // Verifikasi activity log
    $activity = Activity::where('log_name', 'employees')->latest()->first();
    expect($activity)->not->toBeNull();
    expect($activity->description)->toContain('Hendra Setiawan');
    expect($activity->causer_id)->toBe($admin->id);
});

test('tambah pegawai dengan NIP duplikat memicu pesan error validasi', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    Employee::create([
        'nip' => '199001012015011005',
        'full_name' => 'Pegawai Pertama',
        'position' => 'Staf',
        'unit' => 'Kamtib',
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->call('openCreateModal')
        ->set('nip', '199001012015011005')
        ->set('full_name', 'Pegawai Kedua Duplikat')
        ->set('position', 'Staf')
        ->set('unit', 'KPLP')
        ->call('saveEmployee')
        ->assertHasErrors(['nip']);
});

test('admin dapat mengunggah foto saat membuat pegawai baru', function () {
    Storage::fake('public');
    $admin = User::where('email', 'admin@spion.local')->first();

    $fakePhoto = UploadedFile::fake()->image('pegawai_foto.jpg', 200, 200);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->call('openCreateModal')
        ->set('nip', '199505052020011001')
        ->set('full_name', 'Ahmad Dani')
        ->set('position', 'Petugas P2U')
        ->set('unit', 'KPLP')
        ->set('photo', $fakePhoto)
        ->call('saveEmployee')
        ->assertHasNoErrors();

    $employee = Employee::where('nip', '199505052020011001')->first();
    expect($employee)->not->toBeNull();
    expect($employee->photo_path)->not->toBeNull();
    Storage::disk('private')->assertExists($employee->photo_path);
});

test('admin dapat mengubah data pegawai yang ada', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198808082011011003',
        'full_name' => 'Nama Awal',
        'position' => 'Staff Awal',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->call('openEditModal', $employee->id)
        ->set('full_name', 'Nama Diperbarui')
        ->set('position', 'Jabatan Baru')
        ->call('saveEmployee')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'full_name' => 'Nama Diperbarui',
        'position' => 'Jabatan Baru',
    ]);
});

test('admin dapat mengalihkan status aktif/nonaktif pegawai', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198707072010011002',
        'full_name' => 'Pegawai Aktif',
        'position' => 'Petugas P2U',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->call('toggleStatus', $employee->id);

    expect($employee->fresh()->is_active)->toBeFalse();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->call('toggleStatus', $employee->id);

    expect($employee->fresh()->is_active)->toBeTrue();
});

test('admin dapat menghapus pegawai dengan mekanisme soft delete', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    $employee = Employee::create([
        'nip' => '198606062009011001',
        'full_name' => 'Pegawai Akan Dihapus',
        'position' => 'Staf Giatja',
        'unit' => 'Giatja',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->call('confirmDelete', $employee->id)
        ->call('deleteEmployee');

    // Data hilang dari kueri normal
    expect(Employee::find($employee->id))->toBeNull();
    // Namun tetap ada di soft delete (bukti audit terjaga)
    expect(Employee::withTrashed()->find($employee->id))->not->toBeNull();
});

test('fitur pencarian dan filter unit berfungsi dengan benar', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    Employee::create([
        'nip' => '111122223333444455',
        'full_name' => 'Rahmat Hidayat',
        'position' => 'Staf KPLP',
        'unit' => 'KPLP',
        'is_active' => true,
    ]);

    Employee::create([
        'nip' => '666677778888999900',
        'full_name' => 'Dian Sastro',
        'position' => 'Staf Binadik',
        'unit' => 'Binadik',
        'is_active' => true,
    ]);

    // Pencarian nama Rahmat
    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->set('search', 'Rahmat')
        ->assertSee('Rahmat Hidayat')
        ->assertDontSee('Dian Sastro');

    // Filter unit Binadik
    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->set('search', '')
        ->set('filterUnit', 'Binadik')
        ->assertSee('Dian Sastro')
        ->assertDontSee('Rahmat Hidayat');
});

test('rute unduhan template Excel berfungsi mengembalikan file .xlsx', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    $response = $this->actingAs($admin)->get(route('employees.template'));
    $response->assertOk();
    $response->assertHeader('content-disposition', 'attachment; filename=Template_Import_Pegawai_SIPANDA.xlsx');
});

test('impor excel dapat memproses data valid dan mendeteksi baris gagal dengan jelas', function () {
    $rows = collect([
        // Baris 2: Valid
        [
            'nip' => '199901012022011001',
            'nama_lengkap' => 'Pegawai Impor 1',
            'jabatan' => 'Petugas P2U',
            'unit' => 'KPLP',
            'nomor_hp' => '081234567890',
        ],
        // Baris 3: Valid
        [
            'nip' => '199902022022011002',
            'nama_lengkap' => 'Pegawai Impor 2',
            'jabatan' => 'Staf Kamtib',
            'unit' => 'Kamtib',
            'nomor_hp' => '081234567891',
        ],
        // Baris 4: Gagal (Nama kosong)
        [
            'nip' => '199903032022011003',
            'nama_lengkap' => '',
            'jabatan' => 'Staf Kamtib',
            'unit' => 'Kamtib',
            'nomor_hp' => '081234567892',
        ],
        // Baris 5: Gagal (Duplikat NIP dengan Baris 2)
        [
            'nip' => '199901012022011001',
            'nama_lengkap' => 'Pegawai Duplikat NIP',
            'jabatan' => 'Staf KPLP',
            'unit' => 'KPLP',
            'nomor_hp' => '081234567893',
        ],
    ]);

    $import = new EmployeesImport();
    $import->collection($rows);

    expect($import->getSuccessCount())->toBe(2);
    expect(count($import->getErrors()))->toBe(2);

    // Verifikasi laporan rincian kesalahan
    $errors = $import->getErrors();
    expect($errors[0]['row'])->toBe(4);
    expect($errors[0]['reason'])->toContain('Nama lengkap wajib diisi');

    expect($errors[1]['row'])->toBe(5);
    expect($errors[1]['reason'])->toContain('NIP duplikat');

    $this->assertDatabaseHas('employees', ['nip' => '199901012022011001']);
    $this->assertDatabaseHas('employees', ['nip' => '199902022022011002']);
    $this->assertDatabaseMissing('employees', ['nip' => '199903032022011003']);
});

test('acceptance criteria ac m2: impor 100 baris data pegawai selesai < 10 detik', function () {
    $rows = collect();

    for ($i = 1; $i <= 100; $i++) {
        $pad = str_pad($i, 4, '0', STR_PAD_LEFT);
        $rows->push([
            'nip' => "19950101202001{$pad}",
            'nama_lengkap' => "Pegawai Benchmark {$i}",
            'jabatan' => 'Petugas Pemasyarakatan',
            'unit' => 'KPLP',
            'nomor_hp' => "0812999{$pad}",
        ]);
    }

    $startTime = microtime(true);

    $import = new EmployeesImport();
    $import->collection($rows);

    $elapsedTime = microtime(true) - $startTime;

    expect($import->getSuccessCount())->toBe(100);
    expect($import->getErrors())->toBeEmpty();
    // Waktu eksekusi harus jauh di bawah 10 detik (biasanya < 0.5 detik di SQLite)
    expect($elapsedTime)->toBeLessThan(10.0);

    // Verifikasi total pegawai tersimpan
    expect(Employee::where('full_name', 'like', 'Pegawai Benchmark %')->count())->toBe(100);
});

test('input NIP milik pegawai yang sudah di-soft-delete ditolak validasi tanpa crash SQLite UNIQUE', function () {
    $admin = User::where('email', 'admin@spion.local')->first();

    $deleted = Employee::create([
        'nip' => '199101012015011999',
        'full_name' => 'Pegawai Arsip',
        'position' => 'Staff',
        'unit' => 'Kamrib',
        'is_active' => true,
    ]);
    $deleted->delete();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Employees\Index::class)
        ->set('nip', '199101012015011999')
        ->set('full_name', 'Pegawai Baru')
        ->set('position', 'Staff')
        ->set('unit', 'Kamrib')
        ->call('saveEmployee')
        ->assertHasErrors(['nip']);
});
