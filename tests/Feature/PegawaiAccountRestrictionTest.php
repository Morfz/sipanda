<?php

use App\Enums\PhoneStatus;
use App\Enums\UserRole;
use App\Imports\EmployeesImport;
use App\Models\Employee;
use App\Models\Phone;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RoleAndUserSeeder::class);
    $this->superAdmin = User::where('email', 'admin@spion.local')->first();
});

/*
|--------------------------------------------------------------------------
| B.2: Membuat / Mengimpor Employee / Registrasi HP Tidak Membuat User
|--------------------------------------------------------------------------
*/

test('membuat data employee baru secara manual tidak pernah membuat akun user', function () {
    $initialUserCount = User::count();

    $employee = Employee::create([
        'nip' => '199912312025011099',
        'full_name' => 'Pegawai Uji Bebas Akun',
        'position' => 'Staff Administrasi',
        'unit' => 'Tata Usaha',
        'is_active' => true,
    ]);

    expect(Employee::find($employee->id))->not->toBeNull();
    expect(User::count())->toBe($initialUserCount);
    expect(User::where('nip', '199912312025011099')->exists())->toBeFalse();
});

test('mengimpor data employee dari spreadsheet tidak pernah membuat akun user', function () {
    $initialUserCount = User::count();

    $rows = [
        [
            'nip' => '199801012024011088',
            'nama_lengkap' => 'Pegawai Impor Bebas Akun',
            'jabatan' => 'Petugas Jaga',
            'unit' => 'KPLP',
            'nomor_telepon' => '081299998888',
        ],
    ];

    $import = new EmployeesImport();
    $import->collection(collect($rows));

    expect(Employee::where('nip', '199801012024011088')->exists())->toBeTrue();
    expect(User::count())->toBe($initialUserCount);
    expect(User::where('nip', '199801012024011088')->exists())->toBeFalse();
});

test('mendaftarkan handphone untuk employee tidak pernah membuat akun user', function () {
    $initialUserCount = User::count();

    $emp = Employee::create([
        'nip' => '199701012023011077',
        'full_name' => 'Pegawai Pemilik HP',
        'position' => 'Staff Binadik',
        'unit' => 'Binadik',
        'is_active' => true,
    ]);

    $phone = Phone::create([
        'employee_id' => $emp->id,
        'brand' => 'Xiaomi',
        'model' => 'Redmi Note 12',
        'color' => 'Hitam',
        'imei' => '861234567890123',
        'qr_token' => 'SPION-HP-TEST-999',
        'status' => PhoneStatus::APPROVED,
        'approved_by' => $this->superAdmin->id,
        'approved_at' => now(),
    ]);

    expect(Phone::find($phone->id))->not->toBeNull();
    expect(User::count())->toBe($initialUserCount);
});

/*
|--------------------------------------------------------------------------
| B.3: Kelola Pengguna Menolak dan Menghilangkan Role Pegawai
|--------------------------------------------------------------------------
*/

test('halaman formulir tambah pengguna tidak menampilkan opsi peran pegawai', function () {
    $response = $this->actingAs($this->superAdmin)
        ->get(route('users.create'));

    $response->assertOk();
    $response->assertDontSee('<option value="pegawai">', false);
    $response->assertDontSee('Pegawai Lapas (pegawai)', false);
});

test('halaman formulir edit pengguna tidak menampilkan opsi peran pegawai', function () {
    $targetUser = User::where('email', 'p2u@spion.local')->first();

    $response = $this->actingAs($this->superAdmin)
        ->get(route('users.edit', $targetUser));

    $response->assertOk();
    $response->assertDontSee('<option value="pegawai">', false);
    $response->assertDontSee('Pegawai Lapas (pegawai)', false);
});

test('server menolak pembuatan pengguna baru dengan peran pegawai dengan status 422', function () {
    // 1. Permintaan JSON mengembalikan 422 Unprocessable Content
    $responseJson = $this->actingAs($this->superAdmin)
        ->postJson(route('users.store'), [
            'name' => 'Akun Pegawai Ilegal',
            'email' => 'pegawai_ilegal@spion.local',
            'username' => 'pegawai_ilegal',
            'nip' => '199601012022011066',
            'role' => 'pegawai',
            'password' => 'Password123!',
        ]);

    $responseJson->assertStatus(422);
    $responseJson->assertInvalid(['role']);

    // 2. Permintaan Web Form mengembalikan error validasi sesi
    $responseWeb = $this->actingAs($this->superAdmin)
        ->post(route('users.store'), [
            'name' => 'Akun Pegawai Ilegal Web',
            'email' => 'pegawai_ilegal_web@spion.local',
            'username' => 'pegawai_ilegal_web',
            'nip' => '199601012022011067',
            'role' => 'pegawai',
            'password' => 'Password123!',
        ]);

    $responseWeb->assertSessionHasErrors(['role']);
    expect(User::where('email', 'pegawai_ilegal@spion.local')->exists())->toBeFalse();
    expect(User::where('email', 'pegawai_ilegal_web@spion.local')->exists())->toBeFalse();
});

test('server menolak pengubahan peran pengguna menjadi pegawai dengan status 422', function () {
    $targetUser = User::where('email', 'p2u@spion.local')->first();

    // 1. Permintaan JSON mengembalikan 422 Unprocessable Content
    $responseJson = $this->actingAs($this->superAdmin)
        ->putJson(route('users.update', $targetUser), [
            'name' => $targetUser->name,
            'email' => $targetUser->email,
            'username' => $targetUser->username,
            'nip' => $targetUser->nip,
            'role' => 'pegawai',
        ]);

    $responseJson->assertStatus(422);
    $responseJson->assertInvalid(['role']);

    // 2. Permintaan Web Form mengembalikan error validasi sesi
    $responseWeb = $this->actingAs($this->superAdmin)
        ->put(route('users.update', $targetUser), [
            'name' => $targetUser->name,
            'email' => $targetUser->email,
            'username' => $targetUser->username,
            'nip' => $targetUser->nip,
            'role' => 'pegawai',
        ]);

    $responseWeb->assertSessionHasErrors(['role']);
    expect($targetUser->fresh()->hasRole('pegawai'))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| B.4: Akun Ber-role Pegawai Ditolak Login dan Ditolak Mengakses Halaman Apa Pun
|--------------------------------------------------------------------------
*/

test('akun yang ber-role pegawai tidak dapat login ke sistem SPION', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    // Buat akun dengan role pegawai secara paksa untuk menguji proteksi
    $legacyPegawai = User::create([
        'name' => 'Pegawai Warisan Lama',
        'email' => 'legacy_pegawai@spion.local',
        'username' => 'legacy_pegawai',
        'password' => Hash::make('PasswordSPION2026!'),
        'is_active' => true,
    ]);
    $legacyPegawai->assignRole(UserRole::PEGAWAI->value);

    $response = $this->post('/login', [
        'login' => 'legacy_pegawai@spion.local',
        'password' => 'PasswordSPION2026!',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors(['login']);
});

test('akun yang ber-role pegawai ditolak 403 saat mengakses dashboard maupun rute lainnya', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $legacyPegawai = User::create([
        'name' => 'Pegawai Terautentikasi',
        'email' => 'authed_pegawai@spion.local',
        'username' => 'authed_pegawai',
        'password' => Hash::make('PasswordSPION2026!'),
        'is_active' => true,
    ]);
    $legacyPegawai->assignRole(UserRole::PEGAWAI->value);

    // Seluruh rute menolak akun dengan peran pegawai dengan 403 Forbidden
    $this->actingAs($legacyPegawai)->get('/dashboard')->assertStatus(403);
    $this->actingAs($legacyPegawai)->get('/profile')->assertStatus(403);
    $this->actingAs($legacyPegawai)->get('/scan')->assertStatus(403);
    $this->actingAs($legacyPegawai)->get('/employees')->assertStatus(403);
    $this->actingAs($legacyPegawai)->get('/phones')->assertStatus(403);
    $this->actingAs($legacyPegawai)->get('/reports')->assertStatus(403);
});

test('akun yang tersangkut dengan sesi pegawai otomatis dibersihkan saat mengakses halaman login sehingga tidak terjebak', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $legacyPegawai = User::create([
        'name' => 'Pegawai Sesi Lama',
        'email' => 'sesi_pegawai@spion.local',
        'username' => 'sesi_pegawai',
        'password' => Hash::make('PasswordSPION2026!'),
        'is_active' => true,
    ]);
    $legacyPegawai->assignRole(UserRole::PEGAWAI->value);

    // Saat mengakses halaman /login, sesi pegawai otomatis diakhiri dan halaman login tampil (200 OK)
    $response = $this->actingAs($legacyPegawai)->get('/login');
    $response->assertOk();
    $this->assertGuest();
});

test('akun yang ber-role pegawai dapat melakukan logout via post dan rute get logout tidak tersedia demi keamanan csrf', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $legacyPegawai = User::create([
        'name' => 'Pegawai Ingin Keluar',
        'email' => 'keluar_pegawai@spion.local',
        'username' => 'keluar_pegawai',
        'password' => Hash::make('PasswordSPION2026!'),
        'is_active' => true,
    ]);
    $legacyPegawai->assignRole(UserRole::PEGAWAI->value);

    // Logout via POST berhasil dan diarahkan ke login
    $this->actingAs($legacyPegawai)->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();

    // Rute GET logout tidak tersedia (menolak akses non-POST demi proteksi CSRF)
    $this->actingAs($legacyPegawai)->get('/logout')->assertStatus(405);
});

/*
|--------------------------------------------------------------------------
| B.5: Perintah Artisan spion:deactivate-pegawai-accounts
|--------------------------------------------------------------------------
*/

test('perintah spion:deactivate-pegawai-accounts dengan opsi --dry-run tidak mengubah data is_active', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $dummyPegawai = User::create([
        'name' => 'Pegawai Uji Dry Run',
        'email' => 'dryrun_pegawai@spion.local',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $dummyPegawai->assignRole(UserRole::PEGAWAI->value);

    Artisan::call('spion:deactivate-pegawai-accounts', ['--dry-run' => true]);

    $output = Artisan::output();
    expect($output)->toContain('MODE SIMULASI / DRY-RUN');
    expect($dummyPegawai->fresh()->is_active)->toBeTrue();
});

test('perintah spion:deactivate-pegawai-accounts tanpa --dry-run menonaktifkan akun pegawai dan mencatat log', function () {
    \Spatie\Permission\Models\Role::firstOrCreate(['name' => UserRole::PEGAWAI->value, 'guard_name' => 'web']);
    $dummyPegawai = User::create([
        'name' => 'Pegawai Uji Nonaktif',
        'email' => 'deact_pegawai@spion.local',
        'password' => Hash::make('secret'),
        'is_active' => true,
    ]);
    $dummyPegawai->assignRole(UserRole::PEGAWAI->value);

    Artisan::call('spion:deactivate-pegawai-accounts');

    expect($dummyPegawai->fresh()->is_active)->toBeFalse();

    $log = Activity::where('log_name', 'users')->where('subject_id', $dummyPegawai->id)->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->description)->toMatch('/dinonaktifkan otomatis sesuai batasan MVP (SIPANDA|SPION)/');
});
