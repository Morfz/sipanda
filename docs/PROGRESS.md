# Pelacak Progres Proyek SPION (PROGRESS.md)

Dokumen ini memantau status pengerjaan setiap sprint, checklist Acceptance Criteria (AC), perintah pengujian, serta isu yang masih terbuka. Dokumen ini wajib diperbarui pada setiap akhir sprint.

---

## 1. Roadmap & Status Sprint

| Sprint | Modul / Fokus | Status | Target Keluaran Utama |
|---|---|---|---|
| **0a** | Fondasi Laravel 11, Konfigurasi, `docs/`, Git | 🟢 Selesai | Proyek Laravel 11 terstruktur, konfigurasi `.env`, memori `docs/`, git branch `sprint-0` |
| **0b** | Pemasang Windows Offline, Mode `--cek`, Docker | 🟢 Selesai | Installer `.exe` Inno Setup, script `--cek`, Docker Compose Jalur D |
| **1** | Autentikasi, Role RBAC, Layout Antarmuka | 🟢 Selesai | Login Breeze, 6 role, middleware, seeder akun demo, profil |
| **1.1** | Perbaikan Tinjauan PM & Kelola Pengguna (M1) | 🟢 Selesai | Hapus fitur email/self-delete, login multi-identifier, Kelola Pengguna, akses M10 |
| **1.2** | Web Server Produksi Apache 2.4, mod_php, & Pengerasan Pemasang | 🟢 Selesai | Bundel Apache 2.4 VS16, mod_php ZTS, Task Scheduler, sandi via berkas ACL, uji konkurensi |
| **2** | Master Data Pegawai | 🟢 Selesai | CRUD Livewire, upload foto, import Excel/CSV, seeder 30 dummy |
| **3** | Registrasi HP & Cetak QR | 🟢 Selesai | Form HP, alur approve/reject/revoke, cetak stiker PDF A4 |
| **4** | **Layar Scan P2U, Log & Deteksi Anomali** | 🟢 Selesai | Layar scan fullscreen, audio-visual, deteksi anomali, log append-only |
| **5** | **Dashboard & Validasi Harian Ka.KPLP** | 🟢 Selesai | Dashboard polling, grafik Chart.js offline, validasi harian pengunci log |
| **6** | **Backup Otomatis, Status Sistem (M10), Audit (M9), Laporan (M8)** | 🟢 Selesai | M10 Diagnosa traffic light, backup/restore ZIP mandiri, audit trail Spatie, laporan DomPDF/Excel, pengaturan instansi |
| **7** | **Hardening, UAT & Paket Serah Terima Mandiri** | 🟢 Selesai | In-place upgrade, rollback, uninstall aman data, ProductionSeeder bersih, 8 UAT scenarios, paket serah terima mandiri |
| **R1** | **Kebijakan Tanpa Akun Pegawai di MVP** | 🟢 Selesai | Hapus role pegawai dari login/seeder, command artisan deactivate, tes penolakan 403/422 |
| **R2** | **Penghapusan & Pengarsipan Cerdas Akun** | 🟢 Selesai | Soft delete vs force delete berbasis riwayat, proteksi admin terakhir, terminasi sesi, 13 tes |
| **R4 & R4b** | **Pembaruan Dependensi & Migrasi Laravel 13** | 🟢 Selesai | Upgrade Livewire 3.8.11, buang spatie/laravel-backup, Pest 4.7.8, Laravel 13.39.0, pengerasan bundel Windows --no-dev & uji /up, 0 advisory |
| **R5** | **Tindak Lanjut LAPORAN-TEMUAN.md** | 🟢 Selesai | Otorisasi Livewire T-01, sesi nonaktif T-02, ganti sandi wajib T-05, foto private disk, formula injection T-04, security headers T-08, agregasi SQL dashboard T-07/T-11, galat 404/419/500/503 T-09, overlay scan, lokalisasi id T-10, masking token T-06, matriks rute |

*Keterangan Status:*
- ⚪ Belum Dimulai / Menunggu Instruksi
- 🟡 Sedang Berjalan
- 🟢 Selesai & Lulus Pengujian
- 🔴 Mengalami Kendala / Diblokir

---

## 2. Rincian Sprint 0a: Fondasi & Konfigurasi

### Tugas Sprint 0a:
- [x] Siapkan dokumen memori proyek: `docs/BRIEF.md`, `docs/DECISIONS.md`, `docs/CONVENTIONS.md`, `docs/PROGRESS.md`.
- [x] Buat proyek Laravel 11 (PHP 8.3) dengan konfigurasi database netral (SQLite WAL default, opsi MySQL via `.env`).
- [x] Konfigurasi zona waktu `Asia/Jakarta`, locale `id`.
- [x] Pasang paket resmi pendukung: `livewire/livewire:^3.5`, `spatie/laravel-permission`, `spatie/laravel-activitylog`, `spatie/laravel-backup`, `simplesoftwareio/simple-qrcode`, `barryvdh/laravel-dompdf`, `maatwebsite/excel`, `pestphp/pest:^3.7`.
- [x] Siapkan struktur folder `deploy/windows/`, `deploy/docker/`, `docs/`.
- [x] Siapkan `README.md` panduan proyek berbahasa Indonesia.
- [x] Setup konfigurasi Git: branch `sprint-0`, `.gitignore` aman (tanpa `.env`, database, kredensial, atau vendor).
- [x] Tulis dan jalankan Feature Test otomatis `FoundationTest.php` untuk verifikasi fondasi.

### Acceptance Criteria Checklist (Sprint 0a):
- [x] Proyek Laravel 11 terinisialisasi bersih dengan PHP 8.3.
- [x] File `.env.example` mencakup variabel SQLite WAL dan opsi koneksi MySQL.
- [x] Zona waktu tervalidasi `Asia/Jakarta` dan locale `id`.
- [x] Dokumen `docs/DECISIONS.md`, `docs/CONVENTIONS.md`, dan `docs/PROGRESS.md` siap dan sinkron dengan brief.
- [x] Repository Git berada pada branch `sprint-0` dan `.gitignore` tervalidasi ketat (tanpa `.env`, vendor, atau SQLite DB).
- [x] Seluruh tes otomatis bawaan dan tes fondasi lulus (6 passed, 15 assertions).

---

## 3. Rincian Sprint 0b: Pemasang Windows Offline, Mode `--cek`, & Docker Jalur D

### Tugas Sprint 0b:
- [x] Bangun skrip pemeriksa kelayakan sistem `deploy/windows/cek-prasyarat.ps1` dan `cek-prasyarat.bat` (Mode `--cek`) yang menghasilkan laporan teks ramah awam di Desktop.
- [x] Rancang service runner Windows native berbasis C# (`deploy/windows/src/SpionService.cs`) dan terkompilasi menjadi `deploy/windows/spion-service.exe` tanpa dependensi runtime pihak ketiga.
- [x] Buat skrip Inno Setup 6 `deploy/windows/spion-setup.iss` dengan wizard 5 layar berbahasa Indonesia, deteksi otomatis Port 80 -> 8080, konfigurasi Windows Firewall, pendaftaran Windows Service, pembuatan file `ALAMAT-SPION.txt`, dan pintasan desktop.
- [x] Tulis skrip pemulihan mandiri `deploy/windows/perbaiki-spion.bat` (self-heal service & DB check) dan pengumpul diagnosa anonim `deploy/windows/kirim-diagnosa.bat` (perlindungan privasi UU PDP No. 27/2022).
- [x] Buat skrip build satu-klik `deploy/windows/build-installer.ps1` dan `build-installer.bat` yang menghasilkan biner `deploy/windows/Output/SPION-Setup-v1.0.0.exe` serta menghitung checksum SHA-256.
- [x] Siapkan konfigurasi Jalur D cadangan: `deploy/docker/Dockerfile`, `entrypoint.sh`, `docker-compose.yml`, dan panduan `deploy/docker/README.md`.
- [x] Dokumentasikan keputusan teknis arsitektur D-009 s.d D-012 di `docs/DECISIONS.md`.

### Acceptance Criteria Checklist (Sprint 0b):
- [x] Skrip pemeriksa prasyarat `--cek` berjalan mandiri, memeriksa OS, arsitektur 64-bit, RAM, disk, port, serta runtime VC++, dan menghasilkan laporan teks di Desktop.
- [x] Pemasang Windows offline satu berkas `SPION-Setup-v1.0.0.exe` (38 MB) berhasil dikompilasi secara otomatis menggunakan Inno Setup.
- [x] Service runner Windows Service teruji dan siap auto-start saat booting PC Lapas.
- [x] Pintasan mandiri "Perbaiki SPION" dan "Kirim Diagnosa" tersedia di Desktop; berkas ZIP diagnosa terbukti bebas dari data pegawai/database.
- [x] Jalur D (Docker Compose) siap digunakan sebagai cadangan lengkap dengan volume persistensi SQLite dan script entrypoint otomatis.

### Review Kode Mandatori & Hardening Prioritas Tinggi, Sedang, & Rendah (Pasca Sprint 0b):
- [x] **[T-01] Generasi APP_KEY:** Bundel instalasi dan installer Inno Setup otomatis membangkitkan `APP_KEY` unik dan menyetel `APP_ENV=production` serta `APP_DEBUG=false`.
- [x] **[T-02] Penanganan Port Fallback:** Installer menuliskan `port.txt` secara konsisten ke direktori aplikasi untuk dibaca oleh service runner.
- [x] **[T-03] Inisialisasi Database & Super Admin:** Dibuat command `spion:init-admin` yang dipanggil installer saat setup selesai untuk migrasi skema dan inisialisasi akun administrator dari input wizard.
- [x] **[T-04] Sinkronisasi Lokasi Database:** Parameter folder data kustom (`SelectedDataDir`) disinkronkan ke variabel `DB_DATABASE` pada berkas `.env`.
- [x] **[T-05] Izin Direktori Ketat:** Izin folder data diubah dari `users-full` menjadi `admins-full system-full`.
- [x] **[T-06] Hak Akses Aman Docker:** Folder storage dan database pada `Dockerfile` diatur `chmod 775` dengan pemilik `www-data:www-data`, serta ditambahkan berkas `.dockerignore`.
- [x] **[T-07] Runner Konkurensi & Lingkungan:** `SpionService.cs` mendukung dynamic datadir, lingkungan `SPION_PORT`, dan deteksi server Caddy jika tersedia.
- [x] **[S-01 & S-02] Koreksi Path Skrip Mandiri:** Fallback path database dan log di `perbaiki-spion.ps1` dan `kirim-diagnosa.ps1` dikoreksi serta membaca `datadir.txt` secara dinamis. Nama database diseragamkan menjadi `database.sqlite`.
- [x] **[S-03] Pengumpulan Log Service:** `kirim-diagnosa.ps1` menyertakan `service.log` runner.
- [x] **[S-06] LAN Offline Total:** Ketergantungan font eksternal Bunny Fonts dan CDN Tailwind pada `welcome.blade.php` dicopot sepenuhnya, digantikan system fonts lokal dan Vite bundle.
- [x] **[S-07] SQLite WAL & Timeout PDO:** Opsi `PDO::ATTR_TIMEOUT => 60` ditambahkan pada `config/database.php` dan booting PRAGMA WAL/synchronous/busy_timeout ditegakkan pada `AppServiceProvider.php`.
- [x] **[S-08] Struktur Domain Enums:** 6 Enum PHP 8.3 (`AnomalyType`, `Direction`, `InspectionResult`, `PhoneStatus`, `UserRole`, `ValidationStatus`) dibuat lengkap di `app/Enums/`.
- [x] **[S-09] Pesan Bahasa Indonesia Inno Setup:** Tombol dan teks wizard Inno Setup diterjemahkan penuh dalam Bahasa Indonesia di bagian `[Messages]`.
- [x] **[R-03 & R-05] Pembersihan & Peningkatan Tes:** Kerangka tes contoh bawaan Laravel digantikan dengan pengujian komprehensif `DomainEnumsTest.php` dan verifikasi nyata eksekusi query PRAGMA WAL SQLite.
- [x] **[R-04] Pengujian Otomatis PowerShell:** Dibuat suite pengujian `deploy/windows/tests/Deployment.Tests.ps1` (5/5 passed).
- [x] **[R-06] Docker Compose Modern:** Atribut usang `version: '3.8'` dihapus dari `docker-compose.yml`.
- [x] **Pengujian Otomatis Penuh:** 12 tes Pest lulus (51 assertions) + 5 tes deployment PowerShell lulus.

---

## 4. Rincian Sprint 1: Autentikasi, Role RBAC, & Layout Antarmuka

### Tugas Sprint 1:
- [x] Pasang pustaka autentikasi resmi Laravel Breeze (stack Blade + Alpine.js) selaras dengan arsitektur TALL offline.
- [x] Implementasikan 6 role pengguna sesuai Brief Bagian 1.5: `super_admin`, `admin_spion`, `petugas_p2u`, `validator`, `pimpinan`, `pegawai`.
- [x] Daftarkan alias middleware Spatie Permission (`role`, `permission`) pada `bootstrap/app.php`.
- [x] Rancang layout utama aplikasi dengan sidebar navigasi responsif yang dinamis per role (`resources/views/layouts/app.blade.php`), lencana peran Bahasa Indonesia, dan drawer mobile.
- [x] Buat database seeder `database/seeders/RoleAndUserSeeder.php` yang menginisialisasi seluruh 6 role dan 1 user demo per role dengan kata sandi terverifikasi.
- [x] Sediakan halaman manajemen profil pengguna dan ganti kata sandi berbahasa Indonesia formal.
- [x] Lindungi seluruh rute fungsional dengan middleware role dan terapkan pembatasan laju login (throttling setelah 5 kali gagal).
- [x] Tulis rangkaian pengujian otomatis fitur `tests/Feature/Auth/AccessControlTest.php` untuk memvalidasi login, throttling, dan respon 403 Forbidden pada akses rute tidak sah.

### Acceptance Criteria Checklist (Sprint 1 / AC M1):
- [x] Login berhasil menggunakan email/username + password; logout berfungsi normal.
- [x] Akses URL langsung tanpa izin mengembalikan respons HTTP 403 Forbidden.
- [x] 5 kali kegagalan login berturut-turut memicu rate limiter (throttle).
- [x] Seluruh 6 role dapat masuk dan melihat menu sidebar sesuai wewenangnya.
- [x] Fitur ubah profil dan ubah kata sandi berfungsi normal dengan validasi kata sandi lama.
- [x] Seluruh antarmuka autentikasi, status sesi, dan pesan kesalahan berbahasa Indonesia formal.
- [x] Pengujian otomatis Pest lulus 100% (42 passed, 156 assertions).

---

## 5. Rincian Sprint 1.1: Perbaikan Hasil Tinjauan PM & Kelola Pengguna (M1)

### Tugas Sprint 1.1:
- [x] **Verifikasi & Pelaporan Arsitektur (Bagian A):**
  - Analisis web server biner Windows (`deploy/windows/src/SpionService.cs` baris 83-94 & `build-installer.ps1` baris 62-86 membuktikan `artisan serve` yang aktif; analisis dampak konkurensi scan/polling/ekspor dan opsi solusi Caddy + `php-cgi`).
  - Verifikasi build PHP (PHP 8.3.36 ZTS x64 dan pertimbangan beralih ke NTS).
  - Verifikasi kerahasiaan kata sandi wizard pemasang Inno Setup (`spion-setup.iss` baris 306 argumen `--password`).
  - Peninjauan `DatabaseSeeder.php` dan `RoleAndUserSeeder.php` serta perlindungan seeding demo di lingkungan produksi (`app()->isProduction()`).
  - Dukungan multi-identifier login (email, username, NIP).
- [x] **Pembersihan Fitur Non-Esensial & Keamanan Jaringan Lokal:**
  - Hapus fitur "hapus akun sendiri" (`destroy` di `ProfileController`, tombol, dan rute DELETE `/profile`). Akun audit tidak pernah dihapus, hanya dinonaktifkan.
  - Hapus fitur verifikasi email, "lupa kata sandi" lewat email, dan rute publik `/register` beserta controller, view, dan pengujiannya.
  - Tampilkan bantuan "Hubungi Admin SPION untuk reset kata sandi" di antarmuka login.
- [x] **Akses Status Sistem (M10):**
  - Rute `/system/status` dan navigasi sidebar dibuka untuk `super_admin` dan `admin_spion` sesuai spesifikasi M10.
- [x] **Modul Kelola Pengguna (M1):**
  - Tambah migrasi kolom `username`, `nip`, `is_active`, dan `must_change_password` pada tabel `users`.
  - Bangun `UserController` lengkap dengan daftar pengguna, pencarian & filter, form tambah, form edit wewenang peran, toggle status aktif/nonaktif, dan reset kata sandi sementara.
  - Terapkan batasan peran ketat: `admin_spion` dilarang membuat atau memodifikasi pengguna berkedudukan `super_admin` (403 Forbidden).
  - Integrasikan pencatatan audit log `spatie/laravel-activitylog` pada seluruh manipulasi akun.
- [x] **Konfigurasi Git & Keputusan Arsitektur:**
  - Tambah pengecualian pada `.gitignore` untuk `database/templates/*.xlsx` dan `tests/Fixtures/**`.
  - Perbarui status keputusan D-009 s.d. D-015 di `docs/DECISIONS.md` menjadi "Diusulkan, menunggu persetujuan PM".
- [x] **Rangkaian Pengujian Komprehensif:**
  - Tulis `tests/Feature/UserManagementTest.php` (9 tes baru, 49 assertions).
  - Total 39 pengujian Pest lulus (171 assertions).

---

## 6. Rincian Sprint 1.2: Web Server Produksi Apache 2.4, mod_php, & Pengerasan Pemasang

### Tugas Sprint 1.2:
- [x] **Bundel Apache 2.4 (Keputusan PM D-016):**
  - Mengunduh dan memvalidasi paket biner Apache HTTP Server 2.4.57 (Win64 VS16) dari ApacheLounge (`httpd-2.4.57-win64-VS16.zip`, 10.99 MB).
  - Verifikasi checksum SHA-256: `210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2`.
  - Verifikasi lisensi redistribusi: Lisensi Apache 2.0 (diizinkan untuk redistribusi komersial dan non-komersial).
  - Menyiapkan direktori vendor lokal `deploy/windows/vendor/` yang diabaikan Git (`.gitignore`) sebagai fallback manual.
- [x] **Konfigurasi Web Server Produksi (`httpd.conf` & `php.ini`):**
  - Membuat template `deploy/windows/conf/httpd.conf.template` dengan `DocumentRoot` terisolasi ke `public/`, `AllowOverride All`, pemblokiran akses folder di luar root, modul `mod_rewrite`, integrasi modul `mod_php` (`php8apache2_4.dll`), dan log terpusat ke direktori data.
  - Memasang Apache sebagai Windows Service `SPION-Web` (`httpd.exe -k install -n SPION-Web`) dengan mode mulai otomatis (`auto`) dan pemulihan otomatis saat gagal (`sc.exe failure SPION-Web reset= 86400 actions= restart/5000/restart/10000/restart/30000`).
  - Menyusun `deploy/windows/conf/php.ini-production` dengan seluruh ekstensi yang dibutuhkan Laravel 11 (`pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl`, `curl`), OPcache aktif, `display_errors = Off`, pencatatan error ke berkas log, batas unggah `upload_max_filesize = 20M` & `post_max_size = 20M`, `max_execution_time = 60`, `memory_limit = 256M`, dan zona waktu `date.timezone = Asia/Jakarta`.
- [x] **Penjadwalan Tugas Otomatis (Task Scheduler):**
  - Mengintegrasikan registrasi Task Scheduler Windows pada `spion-setup.iss` menggunakan akun `NT AUTHORITY\SYSTEM`:
    1. `SPION-Scheduler`: Menjalankan `php.exe artisan schedule:run` setiap 1 menit.
    2. `SPION-Backup-Harian`: Menjalankan `php.exe artisan spion:backup-clean` setiap hari pukul 02:00 WIB.
  - Menambahkan penghapusan tugas otomatis saat uninstall.
  - Memverifikasi riwayat: Fitur Task Scheduler ini belum pernah ada pada installer versi sebelumnya.
- [x] **Pensiun Service Runner Lama & Pembaruan Skrip:**
  - Memensiunkan `spion-service.exe` (runner C# yang menjalankan `artisan serve`) dari skrip build dan installer.
  - Memperbarui `deploy/windows/build-installer.ps1`: mengekstrak Apache 2.4 ke direktori bundel, menyalin biner PHP 8.3 ZTS, dan menyalin berkas template konfigurasi.
  - Memperbarui `deploy/windows/spion-setup.iss`: memasang dan mengonfigurasi Apache + mod_php sebagai layanan `SPION-Web`, menginjeksi port dinamis (port 80 fallback ke 8080), mengonfigurasi ACL direktori data, dan mendaftarkan Task Scheduler.
  - Memperbarui `deploy/windows/perbaiki-spion.ps1`: memeriksa dan memulihkan status layanan `SPION-Web`.
  - Memperbarui `deploy/windows/kirim-diagnosa.ps1`: mengumpulkan status layanan `SPION-Web` serta berkas log `apache-error.log` dan `php-error.log`.
  - Memperbarui `deploy/windows/cek-prasyarat.ps1`: mempertahankan batas Windows minimum sebagai peringatan tegas (`[PERINGATAN]`) dan bukan penolakan mutlak (sesuai D-011).
  - Memperbarui `deploy/windows/tests/Deployment.Tests.ps1`: menambahkan validasi paket Apache, berkas konfigurasi, layanan `SPION-Web`, dan registrasi Task Scheduler (8/8 lulus).
- [x] **Pengerasan Keamanan Kata Sandi Pemasang:**
  - Menghilangkan pengiriman kata sandi melalui argumen baris perintah (`--password=...`).
  - Memperbarui perintah `spion:init-admin` untuk mendukung opsi `--password-file=<path>` dengan mekanisme pembacaan aman dalam blok `try` dan penghapusan berkas seketika dalam blok `finally` pada semua alur eksekusi (berhasil maupun gagal).
  - Mengonfigurasi `spion-setup.iss` untuk membuat berkas sementara `{tmp}\spion_init_pass.tmp` dengan hak akses ketat (ACL eksklusif untuk `NT AUTHORITY\SYSTEM` dan `BUILTIN\Administrators` via `icacls ... /inheritance:r /grant:r "*S-1-5-32-544:(F)" "*S-1-5-18:(F)"`), kemudian menghapus berkas sementara tersebut setelah inisialisasi.
  - Membuktikan bahwa berkas log instalasi Inno Setup (`/LOG`) bersih dari kata sandi admin.
  - Menambahkan pengujian otomatis unit/fitur pada `tests/Feature/FoundationTest.php`.
- [x] **Pengujian Konkurensi Beban Nyata:**
  - Melakukan uji konkurensi dengan rute simulasi proses lambat (10 detik):
    - Permintaan lambat berjalan selama **11,20 detik**.
    - Di saat yang bersamaan, endpoint `/login` merespons dalam **780 ms** (< 1 detik, HTTP 200 OK).
    - Endpoint `/up` merespons dalam **878 ms** (< 1 detik, HTTP 200 OK).
    - Terbukti bahwa Apache `mpm_winnt` multi-threading mengatasi kendala pemblokiran single-thread `artisan serve`.
    - Rute simulasi pengujian telah dicabut bersih dan tidak disertakan ke produksi.
- [x] **Audit Log Privasi & Keamanan:**
  - Menambahkan pengujian otomatis pada `tests/Feature/UserManagementTest.php` untuk memastikan bahwa log aktivitas (`activity_log`) pada fitur Kelola Pengguna tidak menyimpan kata sandi sementara maupun hash kata sandi baik dalam deskripsi maupun properti JSON.
- [x] **Pembaruan Keputusan Arsitektur (ADR) & Dokumentasi:**
  - Mengubah status D-009 dan D-010 di `docs/DECISIONS.md` menjadi "Digantikan oleh D-016".
  - Mencatat keputusan D-016 (Apache 2.4 VS16 + mod_php ZTS untuk produksi Windows) secara komprehensif.
  - Memperbarui status D-011 s.d. D-015 menjadi "Disetujui PM".
  - Membangun ulang biner installer Windows offline: `deploy/windows/Output/SPION-Setup-v1.0.0.exe` (43.11 MB, SHA-256: `6121530EA50544B68ABCFB9EE840334038F31C4D76AEB965E97C1F897CCEE6FC`).

### Acceptance Criteria Checklist (Sprint 1.2):
- [x] Apache 2.4.57 (VS16 x64) dibundel dan diverifikasi (SHA-256 dan Lisensi Apache 2.0).
- [x] Apache terpasang sebagai layanan Windows `SPION-Web` dengan konfigurasi aman, pemulihan otomatis, dan isolasi direktori.
- [x] Berkas `php.ini-production` terpasang dengan ekstensi lengkap, OPcache aktif, dan parameter produksi yang sesuai.
- [x] Task Scheduler otomatis terdaftar untuk `schedule:run` (1 menit) dan backup harian (02:00 WIB) di bawah akun SYSTEM.
- [x] `spion-service.exe` dipensiunkan; seluruh skrip pemeliharaan diperbarui dan berfungsi normal.
- [x] Kata sandi admin dari wizard tidak pernah muncul di baris perintah, log installer, maupun log aktivitas; ditangani via berkas sementara ber-ACL ketat yang dihapus seketika.
- [x] Uji konkurensi membuktikan throughput respons < 1 detik untuk `/login` (780 ms) dan `/up` (878 ms) saat permintaan lambat 10 detik sedang berlangsung.
- [x] Seluruh 41 pengujian Pest (183 assertions) dan 8/8 pengujian deployment PowerShell lulus 100%.

---

## 7. Rincian Sprint 2: Master Data Pegawai (M2)

### Tugas Sprint 2:
- [x] **Migrasi & Model Data `employees`:**
  - Membuat migrasi `create_employees_table` dengan atribut `id`, `nip` (string unik 30), `full_name`, `position`, `unit` (indeks), `phone_number`, `photo_path`, `is_active` (boolean default true), timestamps, dan `softDeletes()`.
  - Membangun model Eloquent `app/Models/Employee.php` lengkap dengan trait `SoftDeletes`, `LogsActivity` (Spatie), relasi `phones()` (persiapan Sprint 3), accessor URL foto dan inisial, serta query scope (`scopeActive`, `scopeSearch`, `scopeUnit`).
- [x] **Komponen Livewire 3 Penuh (`App\Livewire\Employees\Index`):**
  - Mengembangkan komponen reaktif `Index.php` dan antarmuka `resources/views/livewire/employees/index.blade.php`.
  - Mengimplementasikan pencarian teks instan (Nama / NIP) dengan debounce 300ms.
  - Mengimplementasikan filter dropdown unit kerja (`KPLP`, `Kamtib`, `Binadik`, `Giatja`, `Tata Usaha`) dan filter status (`Aktif`, `Nonaktif`).
  - Menampilkan ringkasan statistik (Total Pegawai, Pegawai Aktif, Pegawai Nonaktif).
  - Paginasi data dinamis (10, 25, 50 baris per halaman).
- [x] **Unggah & Pratinjau Foto Pegawai:**
  - Integrasi Livewire `WithFileUploads` untuk mengunggah foto resmi pegawai dengan batasan maksimal 2 MB dan format gambar valid.
  - Menampilkan pratinjau foto instan (*temporaryUrl*) dan indikator pemuatan (*loading indicator*).
  - Penyimpanan foto pada storage disk `public/employees/photos` dengan penghapusan otomatis foto lama saat foto diperbarui.
- [x] **Operasi CRUD & Aksi Cepat:**
  - Modal tambah pegawai baru dan modal edit data pegawai dengan validasi form Bahasa Indonesia yang ketat.
  - Aksi 1-klik pengalihan status aktif / nonaktif pegawai (`toggleStatus`) dengan umpan balik cepat.
  - Aksi hapus pegawai menggunakan mekanisme *Soft Delete* lengkap dengan modal konfirmasi keselamatan data audit.
- [x] **Impor Massal Excel/CSV & Template Unduhan:**
  - Membangun class export `app/Exports/EmployeeTemplateExport.php` dan rute unduh `/employees/template` yang menghasilkan berkas Excel `Template_Import_Pegawai_SPION.xlsx` terformat dengan baris rujukan contoh.
  - Membangun class import `app/Imports/EmployeesImport.php` (`ToCollection`, `WithHeadingRow`) yang memproses baris secara cepat dalam transaksi database batch.
  - Deteksi duplikasi NIP internal antar baris berkas impor maupun terhadap database sistem.
  - Modal laporan hasil impor transparan: menampilkan kartu jumlah baris sukses vs gagal, serta tabel rincian kesalahan baris demi baris (Nomor baris, NIP, Nama, Alasan error).
- [x] **Seeder 30 Pegawai Dummy Lapas:**
  - Membuat `database/seeders/EmployeeSeeder.php` yang menginisialisasi 30 data pegawai realistis khas Lapas Narkotika Kelas IIA Banjarmasin di 5 unit kerja.
  - Terintegrasi pada `DatabaseSeeder.php` dan aman dari eksekusi di lingkungan produksi (`!app()->isProduction()`).
- [x] **Audit Trail & Keamanan Akses:**
  - Seluruh tindakan penambahan, pengubahan, penghapusan soft delete, toggle status, dan impor massal tercatat di Spatie Activitylog.
  - Pembatasan akses route `/employees` ketat: hanya dapat diakses oleh `super_admin` dan `admin_spion` (role lain ditolak 403 Forbidden).
- [x] **Rangkaian Pengujian Otomatis Komprehensif:**
  - Tulis 12 pengujian fitur Pest di `tests/Feature/EmployeeManagementTest.php` (51 assertions).
  - Total pengujian proyek meningkat menjadi 53 passed (234 assertions) tanpa ada regresi.

### Acceptance Criteria Checklist (Sprint 2 / AC M2):
- [x] CRUD pegawai lengkap (tambah, lihat, ubah, hapus soft delete, aktif/nonaktif, pencarian & filter unit/status).
- [x] Upload foto resmi pegawai berfungsi dengan pratinjau dan penyimpanan storage publik.
- [x] NIP unik terjamin oleh constraint skema database dan validasi form/impor.
- [x] Unduhan template rujukan impor Excel berfungsi normal (`.xlsx`).
- [x] Impor Excel/CSV dapat memproses berkas dan menampilkan laporan baris sukses vs gagal secara transparan.
- [x] Baris error dilaporkan dengan jelas mencakup nomor baris dan alasan spesifik.
- [x] Uji kinerja impor 100 baris data pegawai selesai < 10 detik (hasil uji: **0.20 detik**).
- [x] Seeder 30 dummy pegawai Lapas Banjarmasin siap digunakan untuk pengujian offline.
- [x] Seluruh 53 pengujian Pest (234 assertions) dan 8/8 tes deployment PowerShell lulus 100%.

---

## 8. Rincian Sprint 3: Registrasi Handphone & Cetak QR (M3)

### Tugas Sprint 3:
- [x] **Migrasi & Model Data `phones` & `settings`:**
  - Membuat migrasi `create_settings_table` dengan nilai bawaan `max_phones_per_employee = 2` dan model `app/Models/Setting.php`.
  - Membuat migrasi `create_phones_table` dengan atribut: `id`, `employee_id`, `brand`, `model`, `color`, `imei` (opsional), `phone_number` (opsional), `qr_token` (unik), `status` (Enum `PhoneStatus`), `current_location` (default 'outside'), `registered_at`, `approved_by`, `approved_at`, `notes`, timestamps, dan `softDeletes()`.
  - Membangun model Eloquent `app/Models/Phone.php` dengan relasi `employee()`, `approver()`, generator token acak bertaraf kriptografis `SPION-...`, scope pencarian & status, serta integrasi Spatie Activitylog.
- [x] **Komponen Livewire 3 Manajemen Handphone (`App\Livewire\Phones\Index`):**
  - Mengembangkan komponen reaktif `Index.php` dan tampilan antarmuka `resources/views/livewire/phones/index.blade.php`.
  - Menyediakan 4 kartu ringkasan statistik: Total HP Terdaftar, Menunggu Persetujuan, Disetujui (QR Aktif), dan Ditolak/Dicabut.
  - Fitur pencarian instan (merek, model, NIP, nama pegawai, kode token QR, IMEI) dengan debounce 300ms.
  - Filter status izin (`PENDING`, `APPROVED`, `REJECTED`, `REVOKED`) dan filter unit kerja pegawai.
- [x] **Alur Persetujuan & Siklus Hidup Izin HP:**
  - Form pendaftaran HP pegawai dengan status awal `PENDING`.
  - Persetujuan (*Approve*): Mengubah status menjadi `APPROVED`, mencatat user penyetujui dan stempel waktu, serta mengaktifkan token QR untuk pemindaian di Pos P2U.
  - Penolakan (*Reject*): Menolak pendaftaran dengan rekaman alasan penolakan pada catatan perangkat.
  - Pencabutan (*Revoke*): Mencabut izin bawa HP jika pegawai melanggar atau pindah tugas; pemindaian di Pos P2U otomatis ditolak.
  - Terbit Ulang (*Reissue Token*): Mengganti token lama dengan token acak baru bila stiker rusak atau bocor tanpa menghapus riwayat perangkat.
- [x] **Penegakan Batas Kepemilikan HP per Pegawai:**
  - Sistem memvalidasi jumlah HP terdaftar (`APPROVED` & `PENDING`) milik pegawai saat pendaftaran baru terhadap nilai `max_phones_per_employee`.
  - Disediakan modal pengaturan bagi administrator untuk mengubah batas maksimal HP per pegawai (default 2 unit).
- [x] **Generator Stiker QR PDF (Tunggal & Massal):**
  - Membangun `app/Services/QrCodeService.php` berbasis `simplesoftwareio/simple-qrcode` dan `barryvdh/laravel-dompdf`.
  - Template PDF stiker tunggal [`resources/views/pdf/sticker-single.blade.php`](file:///d:/Project%202026/spion/resources/views/pdf/sticker-single.blade.php) (ukuran 75mm x 45mm landscape).
  - Template PDF cetak massal [`resources/views/pdf/stickers-mass.blade.php`](file:///d:/Project%202026/spion/resources/views/pdf/stickers-mass.blade.php) (lembar kertas A4 grid 3 x 7, 21 stiker per halaman lengkap dengan garis potong).
  - Controller [`app/Http/Controllers/PhoneController.php`](file:///d:/Project%202026/spion/app/Http/Controllers/PhoneController.php) dengan validasi: hanya HP berstatus `APPROVED` yang diizinkan dicetak stikernya.
- [x] **Seeder Data Dummy Handphone:**
  - Membuat `database/seeders/PhoneSeeder.php` yang mendaftarkan 18 handphone dummy untuk pegawai Lapas Banjarmasin dengan variasi status (`APPROVED`, `PENDING`, `REJECTED`, `REVOKED`).
  - Terintegrasi pada `DatabaseSeeder.php` dan dilindungi dari lingkungan produksi.
- [x] **Audit Trail & Keamanan Akses:**
  - Seluruh manipulasi HP dan pengaturan batas tercatat di `activity_log`.
  - Pembatasan rute `/phones` ketat untuk `super_admin` dan `admin_spion` (role lain 403 Forbidden).
- [x] **Rangkaian Pengujian Otomatis Komprehensif:**
  - Tulis 12 pengujian fitur Pest di `tests/Feature/PhoneRegistrationTest.php` (47 assertions).
  - Total pengujian proyek meningkat menjadi 65 passed (281 assertions) tanpa regresi.

### Acceptance Criteria Checklist (Sprint 3 / AC M3):
- [x] Admin dapat menambah HP untuk pegawai; status awal `PENDING`.
- [x] Admin dapat menyetujui (`APPROVED`), menolak (`REJECTED`), dan mencabut izin (`REVOKED`).
- [x] Token QR hanya aktif jika status HP adalah `APPROVED`.
- [x] Batas HP per pegawai ditegakkan di tabel `settings` dan form pendaftaran menolak jika melampaui batas.
- [x] Cetak stiker QR PDF ukuran kecil (75mm x 45mm) memuat QR, nama pegawai, NIP, unit, merek/model HP, dan kode token.
- [x] Cetak massal stiker QR dapat dicetak pada lembar A4 (beberapa per lembar dengan garis potong).
- [x] Fitur cabut/ganti QR menghasilkan token baru dan membatalkan token lama.
- [x] QR hasil cetak berupa SVG tajam beresolusi tinggi yang dapat dipindai oleh barcode scanner USB.
- [x] Seluruh 65 pengujian Pest (281 assertions) dan 8/8 tes deployment PowerShell lulus 100%.

---

## 9. Rincian Sprint 4: Layar Scan P2U (M4), Log Transaksi Append-Only (M5), & Deteksi Anomali

### Tugas Sprint 4:
- [x] **Skema Basis Data & Model Transaksional:**
  - Migrasi `daily_validations`: `id`, `date` (unique), `validated_by`, `status` [pending|validated|rejected], `notes`, `validated_at`.
  - Migrasi `phone_logs`: `id`, `phone_id`, `employee_id`, `raw_token`, `direction` [in|out], `scanned_at`, `scanned_by`, `post`, `inspection_result` [ok|flagged], `notes`, `anomaly_type`, `validation_id`. Bersifat **append-only dan immutable** (tanpa soft-deletes).
  - Migrasi `violations`: `id`, `phone_log_id`, `employee_id`, `phone_id`, `type`, `description`, `status` [open|handled], `handled_by`.
  - Model `DailyValidation`, `PhoneLog`, `Violation` dengan relasi lengkap dan scope pencarian/filter.
- [x] **Layanan Logika Bisnis Scan (`App\Services\ScanService`):**
  - Mengimplementasikan seluruh aturan bisnis Bagian 5:
    1. Pencarian `phones.qr_token`. Jika tidak ditemukan -> catat anomali `UNKNOWN_QR`, warna merah, buat kasus pelanggaran.
    2. Deteksi status HP nonaktif / pegawai nonaktif -> catat anomali `INACTIVE_PHONE`, warna merah.
    3. Pencegahan scan ganda (< 10 detik pada token yang sama via `abs(diffInSeconds)`) -> catat anomali `DOUBLE_SCAN`, tolak tanpa membalik arah.
    4. Penentuan arah otomatis: perangkat di `outside` -> `IN` (lokasi menjadi `inside`); perangkat di `inside` -> `OUT` (lokasi menjadi `outside`).
    5. Deteksi anomali `OVER_LIMIT` bila pegawai membawa masuk HP kedua saat HP pertamanya masih di dalam.
    6. Penandaan manual hasil pemeriksaan fisik oleh petugas (`[OK]` atau `[Tandai Bermasalah]`). Jika ditandai, buat berkas pelanggaran `MANUAL_FLAG`.
- [x] **Layar Scan P2U (`App\Livewire\Scan\Index`):**
  - Tampilan layar penuh terpusat di Pos P2U.
  - Input teks autofokus konstan dengan watcher Alpine.js (kompatibel penuh dengan scanner USB keyboard wedge fisik).
  - Umpan balik suara mandiri via Web Audio API (chime nada tinggi 880Hz untuk sukses, buzzer nada rendah 220Hz untuk anomali/gagal, 100% offline).
  - Indikator warna visual besar (Hijau: Masuk/Keluar Sukses, Merah: Anomali/Gagal, Kuning: Over Limit).
  - Tabel 10 scan terakhir yang diperbarui secara instan.
  - Modal penandaan manual masalah fisik oleh petugas P2U.
  - Modal pencarian cadangan manual (*fallback search*) jika stiker QR kotor atau rusak.
- [x] **Audit Trail Log & Deteksi Anomali (M5 - `App\Livewire\Logs\Index`):**
  - Tabel riwayat scan dengan filter lengkap: rentang tanggal, kata kunci (nama/NIP/merek/token), arah (IN/OUT), status anomali, unit kerja, dan petugas pemeriksa.
  - Modal rincian audit trail untuk memeriksa bukti pemindaian.
  - Sifat append-only dan immutable: tidak ada rute atau antarmuka untuk edit/hapus log.
  - Fitur ekspor Excel (`App\Exports\PhoneLogsExport`) yang menghasilkan berkas spreadsheet `.xlsx` terformat rapi.
- [x] **Penjadwalan Harian Penutup `STILL_INSIDE`:**
  - Command `php artisan spion:detect-still-inside` didaftarkan ke scheduler harian pukul 21:00 di `routes/console.php`.
  - Mendeteksi seluruh HP yang masih berstatus `inside` pada akhir hari, mencatat anomali `STILL_INSIDE` dan mendaftarkan kasus ke tabel `violations`.
- [x] **Database Seeder Data Riil:**
  - Seeder `PhoneLogSeeder` menghasilkan 28 log realistis 3 hari terakhir (transaksi normal IN/OUT, anomali UNKNOWN_QR, DOUBLE_SCAN, MANUAL_FLAG, dan STILL_INSIDE).
- [x] **Rangkaian Pengujian Otomatis Komprehensif:**
  - `tests/Feature/ScanP2UTest.php`: 10 tes (seluruh cabang Bagian 5, role access, command still-inside).
  - `tests/Feature/PhoneLogTest.php`: 5 tes (role access, filter, modal detail, ekspor excel, immutability append-only).
  - Total pengujian proyek meningkat menjadi **80 passed (361 assertions)** tanpa regresi.

### Acceptance Criteria Checklist (Sprint 4 / AC M4 & M5):
- [x] Scan -> hasil tampil < 1 detik di jaringan lokal.
- [x] Fokus input kembali otomatis; berfungsi dengan scanner USB tipe keyboard.
- [x] Fallback cari manual berfungsi saat stiker QR rusak.
- [x] Tabel log dengan filter tanggal, pegawai, unit, arah, anomali, petugas; ekspor Excel (.xlsx).
- [x] Log tidak bisa diedit/dihapus lewat UI maupun route (append-only & immutable).
- [x] Deteksi otomatis UNKNOWN_QR, INACTIVE_PHONE, DOUBLE_SCAN, OVER_LIMIT, MANUAL_FLAG, dan STILL_INSIDE pukul 21:00.
- [x] Seluruh 80 pengujian Pest (361 assertions) dan 8/8 tes deployment PowerShell lulus 100%.

---

## 10. Rincian Sprint 5: Dashboard Monitoring (M6) & Validasi Harian Ka.KPLP (M7)

### Tugas Sprint 5:
- [x] **Dashboard Monitoring Real-Time (`App\Livewire\Dashboard\Index`):**
  - Mengembangkan komponen Livewire reaktif yang terintegrasi pada rute `/dashboard` untuk seluruh pengguna terautentikasi (`resources/views/livewire/dashboard/index.blade.php`).
  - Menyediakan 5 kartu metrik statistik utama sesuai AC M6:
    1. *HP di Dalam:* Menghitung jumlah handphone berstatus `APPROVED` yang berada di `inside`.
    2. *Masuk Hari Ini:* Menghitung volume scan arah `IN` pada hari kalender aktif.
    3. *Keluar Hari Ini:* Menghitung volume scan arah `OUT` pada hari kalender aktif.
    4. *Anomali Terbuka:* Menghitung total kasus pelanggaran pada tabel `violations` yang berstatus `open`.
    5. *% Pegawai Terdaftar:* Rasio pegawai aktif yang memiliki minimal 1 handphone disetujui terhadap total pegawai aktif.
  - Fitur jeda/lanjutkan pembaruan data real-time via polling Livewire berkala 10 detik (`wire:poll.10s`) tanpa membebani server lokal.
- [x] **Visualisasi Data Chart.js Dibundel Lokal (100% Offline):**
  - Membundel pustaka resmi `chart.js/auto` ke dalam build Vite aplikasi (`resources/js/app.js` -> `window.Chart`).
  - Mengimplementasikan 3 grafik analitik melalui komponen Alpine.js `spionDashboardCharts`:
    1. *Tren Harian 30 Hari:* Grafik garis membandingkan volume scan Masuk (Hijau) vs Keluar (Indigo) per hari.
    2. *Distribusi per Unit:* Grafik donat (*doughnut*) menampilkan proporsi handphone berizin pada masing-masing unit kerja (`KPLP`, `Kamtib`, `Binadik`, `Giatja`, `Tata Usaha`).
    3. *Jam Tersibuk Pos P2U:* Grafik batang (*bar chart*) menganalisis konsentrasi scan per jam kerja (06:00 s.d. 20:00 WIB) selama 30 hari terakhir.
- [x] **Tabel Transaksi & Penanganan Kasus Anomali Cepat:**
  - Tabel 10 aktivitas scan barcode terbaru di Pos P2U dengan penanda arah (IN/OUT), status fisik (OK/FLAG), dan jenis anomali.
  - Tabel kasus anomali terbuka (*open violations*) lengkap dengan modal tindak lanjut petugas untuk memasukkan catatan klarifikasi dan mengubah status kasus menjadi `handled`.
- [x] **Modul Validasi Harian Ka.KPLP (`App\Livewire\Validations\Index`):**
  - Rute `/validations` dilindungi otorisasi ketat khusus untuk peran `validator` (Ka.KPLP) dan `super_admin` (peran lain 403 Forbidden).
  - Mekanisme sinkronisasi otomatis tanggal pemindaian log (60 hari terakhir) ke tabel `daily_validations` dengan status awal `PENDING`.
  - Tabel daftar tanggal rekapitulasi lengkap dengan ringkasan metrik (Masuk, Keluar, Total Scan, Anomali, Status, Validator, Catatan).
  - Filter status (`Semua`, `PENDING`, `VALIDATED`, `REJECTED`) dan filter rentang tanggal.
  - Modal tinjau rekapitulasi berita acara menampilkan ringkasan hari terpilih, daftar rincian anomali, dan cuplikan log scan.
- [x] **Alur Keputusan Validasi & Penguncian Log Permanen (AC M7):**
  - Aksi *Validasi & Kunci Log Harian*: Mengubah status menjadi `VALIDATED`, mencatat identitas validator, waktu validasi, catatan berita acara, dan mengaitkan seluruh `phone_logs` pada tanggal tersebut ke `validation_id`.
  - Log pada tanggal tervalidasi otomatis terkunci permanen (`PhoneLog::isLocked()`), mencegah penandaan fisik atau modifikasi data di layar scan P2U.
  - Aksi *Tolak Rekapitulasi*: Menolak validasi (`REJECTED`) dengan **kewajiban mengisi catatan alasan penolakan** (minimal 5 karakter) untuk ditindaklanjuti oleh regu pengamanan.
  - Rekapitulasi yang telah tervalidasi tidak dapat divalidasi ulang.
- [x] **Audit Trail Spatie Activitylog:**
  - Seluruh tindakan penanganan anomali, validasi harian, dan penolakan validasi tercatat di `activity_log`.
- [x] **Rangkaian Pengujian Otomatis Komprehensif:**
  - `tests/Feature/DashboardTest.php`: 8 pengujian fitur lengkap mencakup hak akses, akurasi metrik kartu, integritas dataset grafik Chart.js, 10 aktivitas terbaru, penanganan anomali terbuka, validasi catatan tindak lanjut, dan toggle polling.
  - `tests/Feature/DailyValidationTest.php`: 10 pengujian fitur komprehensif mencakup kontrol hak akses peran, auto-sync tanggal, modal tinjau, validasi dan penguncian log harian, kewajiban catatan penolakan, proteksi saveFlag terhadap log terkunci, pencegahan re-validasi, dan pencatatan audit trail.
  - Total pengujian proyek meningkat menjadi **105 passed (483 assertions)** tanpa regresi (100% lulus).
- [x] **Pemasang Windows Offline Dibangun Ulang:**
  - `deploy/windows/Output/SPION-Setup-v1.0.0.exe` (43.25 MB, SHA-256: `052803E853DE30B022B0684E3F3188771A604D3D2E74A82444F378E0244D8B2D`).

### Acceptance Criteria Checklist (Sprint 5 / AC M6 & M7):
- [x] **Kartu Metrik Dashboard (M6):** HP sedang di dalam, masuk hari ini, keluar hari ini, anomali terbuka, % pegawai sudah registrasi.
- [x] **Grafik Dashboard (M6):** Tren harian 30 hari (IN vs OUT), distribusi per unit kerja, jam tersibuk Pos P2U (06:00 s.d. 20:00 WIB) dibundel Chart.js offline.
- [x] **Tabel Dashboard (M6):** 10 aktivitas terbaru + daftar anomali terbuka dengan modal penanganan cepat.
- [x] **Auto-Refresh Dashboard (M6):** Polling berkala 10 detik via Livewire (`wire:poll.10s`) dengan kontrol jeda/lanjutkan.
- [x] **Akurasi Data (M6):** Angka dashboard cocok persis dengan data log dan handphone (teruji otomatis via seeder & test).
- [x] **Halaman Validasi Ka.KPLP (M7):** Daftar tanggal berstatus `PENDING`, `VALIDATED`, dan `REJECTED` dengan filter lengkap.
- [x] **Tinjau Rekapitulasi (M7):** Validator meninjau ringkasan angka, daftar insiden anomali, dan cuplikan log scan harian.
- [x] **Keputusan Validasi (M7):** Validator dapat memvalidasi atau menolak (**wajib mengisi catatan alasan penolakan**).
- [x] **Otorisasi & Penguncian Log (M7):** Hanya role `validator` dan `super_admin` yang dapat mengakses dan memvalidasi; seluruh log pada tanggal tervalidasi otomatis **terkunci permanen**.
- [x] Seluruh 105 pengujian Pest (483 assertions) dan 8/8 tes deployment PowerShell lulus 100%.

---

## 11. Rincian Sprint 6: Backup Otomatis, Status Sistem & Diagnosa (M10), Audit Trail (M9), Laporan Otomatis (M8), & Pengaturan

### Tugas Sprint 6:
- [x] **Cadangan Otomatis & Pemulihan Mandiri (`App\Services\BackupService` & Perintah Console):**
  - Implementasi atomic snapshot SQLite WAL via `VACUUM INTO` yang menghasilkan salinan database konsisten tanpa ketergantungan `sqlite3.exe`.
  - Bundel arsip cadangan `spion-backup-YYYY-MM-DD_His.zip` memuat `database.sqlite`, `metadata.json` (waktu pencadangan, versi, SHA-256, ukuran), dan berkas `storage/app/public`.
  - Retensi cadangan otomatis: menjaga maksimal 10 berkas cadangan terbaru di folder `backups`.
  - Perintah `php artisan spion:backup` didaftarkan ke `routes/console.php` dan Task Scheduler Windows untuk berjalan otomatis setiap pukul 02:00 WIB.
  - Perintah pemulihan mandiri `php artisan spion:restore` dan skrip interaktif Windows `pulihkan-backup.bat` / `pulihkan-backup.ps1` dengan penghentian/penyalaan otomatis Windows Service `SPION-Web` dan verifikasi integritas `PRAGMA integrity_check`.
  - Ekspor diagnosa teknis mandiri (`kirim-diagnosa.bat` / `kirim-diagnosa.ps1` & `BackupService::createDiagnosticZip`) dengan kepatuhan UU PDP No. 27/2022 (masking kata sandi/kredensial, tanpa database atau data pegawai).
- [x] **Pusat Status Sistem & Diagnosa M10 (`App\Services\SystemHealthService` & `App\Livewire\System\Status`):**
  - Halaman diagnostik `/system/status` dengan 4 indikator lampu lalu lintas (*traffic lights*): Database SQLite WAL, Cadangan Terakhir, Sisa Ruang Disk C:, serta Jam & Lingkungan Server.
  - Aksi mandiri bagi Super Admin: *Buat Cadangan Sekarang*, *Unduh Cadangan Terakhir*, dan *Unduh Berkas Diagnosa*.
  - Banner peringatan dini di dashboard utama (`/dashboard`) jika salah satu komponen berstatus kuning (peringatan) atau merah (kritis).
- [x] **Audit Trail Terpadu M9 (`App\Livewire\System\AuditLog`):**
  - Halaman rekam jejak aktivitas `/system/audit-log` khusus peran `super_admin`.
  - Filter pencarian kata kunci, modul (`auth`, `employee`, `phone`, `scan`, `validation`, `backup`), jenis aksi (`created`, `updated`, `deleted`, `login`, `logout`), dan rentang tanggal.
  - Modal inspeksi detail membandingkan atribut sebelum (*old attributes*) dan sesudah (*new attributes*), identitas pengguna, dan IP address.
- [x] **Mesin Pelaporan Eksekutif DomPDF & Excel M8 (`App\Services\ReportService`, `App\Exports\PhoneReportExport`, `App\Livewire\Reports\Index`):**
  - Halaman pelaporan terpusat `/reports` yang dapat diakses oleh peran `super_admin`, `admin_spion`, `validator`, dan `pimpinan`.
  - 6 jenis laporan: Harian, Mingguan, Bulanan, per Pegawai, per Unit Kerja, dan Rekapitulasi Anomali.
  - Unduh PDF Resmi Landscape (DomPDF) dengan Kop Surat Resmi Lapas, periode, kartu ringkasan eksekutif, tabel log, serta blok tanda tangan Ka.KPLP dan Kalapas.
  - Unduh Excel (.xlsx) dengan header instansi dan penataan sel profesional.
  - Otomasi laporan harian akhir hari: `php artisan spion:generate-daily-report` dieksekusi otomatis pada pukul 23:55 WIB via scheduler.
- [x] **Halaman Pengaturan Instansi & Batas Maksimal HP (`App\Livewire\System\Settings`):**
  - Halaman `/system/settings` khusus peran `super_admin`.
  - Pengaturan nama instansi, alamat, nomor telepon, nama pos jaga, pejabat penandatangan laporan (Kalapas & Ka.KPLP beserta NIP), dan batas maksimal HP aktif per pegawai (1-5 perangkat).
- [x] **Pemasang Windows Offline & Pintasan Desktop Diperbarui:**
  - Menambahkan berkas `pulihkan-backup.bat` dan `pulihkan-backup.ps1` ke bundel installer.
  - Menambahkan pintasan Desktop "Pulihkan SPION dari Cadangan".
  - Biner installer offline `deploy/windows/Output/SPION-Setup-v1.0.0.exe` (43.39 MB, SHA-256: `28606A43559E26D9B6032A521C0E3CDD4D7EDB20C3AB40B7BB249AC485DC6DAB`).
- [x] **Rangkaian Pengujian Otomatis Komprehensif:**
  - 5 Feature Test baru: `BackupRestoreTest.php`, `SystemStatusTest.php`, `AuditLogTest.php`, `ReportTest.php`, `SettingsTest.php`.
  - Total pengujian proyek meningkat menjadi **124 passed (577 assertions)** tanpa regresi (100% lulus).
  - Skrip pengujian deployment PowerShell `Deployment.Tests.ps1` lulus **10/10 tests (100%)**.

### Acceptance Criteria Checklist (Sprint 6 / AC M8, M9, M10):
- [x] **Backup Database & Lampiran (M10):** Snapshot atomic SQLite WAL via `VACUUM INTO`, mengemas file DB + storage + metadata ke zip, retensi 10 arsip.
- [x] **Jadwal Backup Otomatis (M10):** Berjalan otomatis setiap hari pukul 02:00 WIB via scheduler.
- [x] **Pemulihan Mandiri (Restore) (M10):** Verifikasi keutuhan zip & `PRAGMA integrity_check` sebelum penimpaan file operasional, didukung skrip interaktif Windows `pulihkan-backup.bat`.
- [x] **Ekspor Diagnosa Mandiri (M10):** Berkas ZIP diagnosa anonim aman UU PDP (kata sandi disamarkan, tanpa DB/pegawai).
- [x] **Pusat Status Sistem & Diagnosa (M10):** 4 indikator visual traffic light, versi PHP, jam server, disk free space, dan banner peringatan di dashboard.
- [x] **Audit Trail Aktivitas (M9):** UI Spatie Activitylog untuk Super Admin dengan filter modul, aksi, tanggal, dan perbandingan detail perubahan atribut lama vs baru.
- [x] **Pelaporan Otomatis PDF & Excel (M8):** 6 jenis laporan dengan Kop Surat Resmi Lapas, ringkasan eksekutif, tabel log, tanda tangan Ka.KPLP & Kalapas; scheduler harian 23:55 WIB.
- [x] **Halaman Pengaturan:** Pengaturan kop surat instansi, pejabat penandatangan, dan batas maksimal HP pegawai.
- [x] Seluruh 124 pengujian Pest (577 assertions) dan 10/10 tes deployment PowerShell lulus 100%.

---

## 12. Rincian Perbaikan R1: "Tidak Ada Akun Pegawai Biasa di MVP SPION"

### Tugas Perbaikan R1:
- [x] **Audit Kode & Investigasi (Bagian A):**
  - Menganalisis seluruh pemanggilan `User::create`, `assignRole`, dan kemunculan role `pegawai`.
  - Terkonfirmasi bahwa entitas `Employee` (CRUD dan Impor Excel) murni tidak pernah membuat entitas `User`.
  - Teridentifikasi seeder `RoleAndUserSeeder` membuat 1 akun demo `pegawai@spion.local`.
  - Teridentifikasi formulir Kelola Pengguna (`UserController`) menampilkan dan menerima role `pegawai`.
  - Terdeteksi tepat 1 akun ber-role `pegawai` pada basis data lokal pengembangan.
- [x] **Pembersihan Seeder & Factory (B.1):**
  - Menghapus pembuatan akun demo `Pegawai Lapas Contoh` dari `RoleAndUserSeeder`. Baris role `pegawai` dipertahankan pada tabel `roles` Spatie untuk kesiapan Fase 2.
- [x] **Jaminan Isolasi Entitas Pegawai (B.2):**
  - Menambahkan pengujian otomatis `PegawaiAccountRestrictionTest` yang memverifikasi bahwa pembuatan manual, impor spreadsheet Excel/CSV, dan pendaftaran HP pegawai tidak pernah membuat akun `User`.
- [x] **Pengerasan Kelola Pengguna (B.3):**
  - Mengimplementasikan `UserRole::allowedCases()` dan `UserRole::allowedValues()` untuk 5 peran fungsional MVP (`super_admin`, `admin_spion`, `petugas_p2u`, `validator`, `pimpinan`).
  - Menghilangkan peran `pegawai` dari opsi dropdown formulir tambah, edit, dan filter pengguna.
  - Menegakkan validasi server pada `store()` dan `update()` yang menolak role `pegawai` dengan respon HTTP 422 Unprocessable Content.
- [x] **Pemblokiran Total Akses Role Pegawai (B.4):**
  - Menolak upaya login untuk akun ber-role `pegawai` pada `LoginRequest::authenticate()`.
  - Menolak akses seluruh rute aplikasi bagi akun ber-role `pegawai` dengan status HTTP 403 Forbidden melalui middleware global web `EnsureNotPegawai`.
- [x] **Perintah Penonaktifan Mandiri Tanpa Menghapus Data (B.5):**
  - Membuat artisan command `spion:deactivate-pegawai-accounts` dengan opsi `--dry-run`.
  - Menjalankan perintah mode `--dry-run` dan melaporkan hasilnya. Akun warisan tidak dihapus untuk menjaga keutuhan audit trail.
- [x] **Dokumentasi & Standarisasi (B.6):**
  - Menambahkan ADR D-022 di `docs/DECISIONS.md`.
  - Memperbarui `docs/CONVENTIONS.md` (Bagian 7) dan `docs/PROGRESS.md` (Bagian 12).
- [x] **Pengujian Otomatis Komprehensif:**
  - 11 pengujian otomatis baru di `tests/Feature/PegawaiAccountRestrictionTest.php`.
  - Total pengujian proyek meningkat menjadi **135 passed (615 assertions)** 100% LULUS.

---

## 13. Rincian Perbaikan R2: "Hapus dan Arsip Akun Pengguna"

### Tugas Perbaikan R2:
- [x] **Verifikasi Struktur Data & Ketergantungan Foreign Key (Bagian A):**
  - Menganalisis seluruh tabel dan kolom yang mereferensikan entitas `users`:
    - `phones.approved_by`: `foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete()`
    - `daily_validations.validated_by`: `foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete()`
    - `phone_logs.scanned_by`: `foreignId('scanned_by')->nullable()->constrained('users')->nullOnDelete()`
    - `violations.handled_by`: `foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete()`
    - `activity_log.causer_id` & `causer_type`: `nullableMorphs('causer')` (polymorphic index)
    - `activity_log.subject_id` & `subject_type`: `nullableMorphs('subject')` (polymorphic index)
    - `sessions.user_id`: `foreignId('user_id')->nullable()->index()`
    - `model_has_roles.model_id` & `model_has_permissions.model_id` (Spatie permission)
  - Status soft delete awal: Tabel `users` belum memakai soft delete (`deleted_at` belum ada).
- [x] **Migrasi Soft Delete Tabel `users` (B.1):**
  - Dibuat dan dijalankan migrasi `2026_10_30_185500_add_soft_deletes_to_users_table.php` menambahkan `deleted_at`.
  - Ditambahkan trait `SoftDeletes` pada model `App\Models\User`.
- [x] **Mekanisme Cerdas Hapus Permanen vs Arsipkan (B.1):**
  - Diimplementasikan method `User::hasHistory(): bool` untuk mendeteksi transaksi di `phone_logs`, `daily_validations`, `phones`, `violations`, dan `activity_log` (causer).
  - Akun tanpa riwayat di tabel mana pun dihapus permanen (`forceDelete()`).
  - Akun dengan riwayat operasional diarsipkan (`soft delete` + `is_active = false`).
  - Dialog konfirmasi di antarmuka web secara transparan menampilkan jenis tindakan yang akan terjadi (DIARSIPKAN vs DIHAPUS PERMANEN) sesuai deteksi riwayat.
- [x] **Matriks Kebijakan Otorisasi & Perlindungan Akun Terakhir (B.2):**
  - Dibuat `App\Policies\UserPolicy` dan didaftarkan pada `AppServiceProvider`.
  - Larangan menghapus akun milik sendiri (HTTP 403).
  - Larangan menghapus `super_admin` aktif terakhir (HTTP 403).
  - `super_admin` berwenang menghapus semua peran lain.
  - `admin_spion` hanya berwenang menghapus `petugas_p2u`, `validator`, dan `pimpinan` (ditolak HTTP 403 jika menargetkan `super_admin` atau `admin_spion`).
- [x] **Konfirmasi Kata Sandi Pelaku (B.3):**
  - Validasi kata sandi pelaku (`current_password`) wajib dipenuhi sebelum proses penghapusan/pengarsipan dieksekusi.
- [x] **Terminasi Sesi Seketika (B.4):**
  - Seluruh sesi login akun target langsung dihapus bersih dari tabel `sessions` saat akun dihapus atau diarsipkan.
- [x] **Daftar Pengguna, Filter Arsip & Pemulihan (B.5):**
  - Akun terarsip otomatis disembunyikan dari daftar default.
  - Disediakan filter `status=archived` pada halaman Kelola Pengguna.
  - Disediakan aksi `PATCH /users/{id}/restore` khusus peran `super_admin` untuk memulihkan akun terarsip.
  - Username, NIP, dan Email akun terarsip tetap dicadangkan dan ditolak dengan pesan kesalahan yang jelas dan spesifik.
- [x] **Pencatatan Jejak Audit Tanpa Hapus Log (B.6):**
  - Tindakan `force_delete`, `archive`, dan `restore` dicatat ke dalam `activity_log` lengkap dengan snapshot metadata target pada `properties`.
  - Log aktivitas tidak ikut terhapus.
- [x] **Integritas Relasi Log & Tampilan Petugas Terarsip (B.7):**
  - Ditambahkan `->withTrashed()` pada relasi pemindai (`PhoneLog::scanner()`), validator (`DailyValidation::validator()`), approver (`Phone::approver()`), dan handler (`Violation::handler()`).
  - Seluruh tampilan log, rincian, laporan PDF, dan ekspor Excel tetap menampilkan nama petugas terarsip dengan aman menggunakan label `(diarsipkan)`.
- [x] **Pengujian Otomatis Komprehensif (B.8):**
  - Dibuat berkas pengujian `tests/Feature/UserDeletionAndArchiveTest.php` (13 pengujian, 81 assertions) yang menguji seluruh skenario B.1 s.d. B.7.
  - Seluruh **150 pengujian Pest (704 assertions)** dan **10/10 deployment tests** lulus 100%.
- [x] **Dokumentasi & Standarisasi (B.9):**
  - Menambahkan ADR D-023 pada `docs/DECISIONS.md`.
  - Memperbarui `docs/CONVENTIONS.md` (Bagian 8) dan `docs/PROGRESS.md` (Bagian 13).

---

## 14. Rincian Sprint 7: Hardening, UAT & Paket Serah Terima Mandiri

### Tugas Sprint 7:
- [x] **Seeder Produksi Bersih (ProductionSeeder):**
  - Membuat `database/seeders/ProductionSeeder.php` yang murni menginisialisasi 6 peran resmi dan pengaturan instansi default (Kop Lapas Narkotika Banjarmasin, batas max 2 HP, retensi cadangan 30 hari).
  - 100% bebas dari data dummy (tanpa demo user, tanpa employee contoh, tanpa phone dummy).
  - Menghubungkan `ProductionSeeder` ke console command `spion:init-admin`.
- [x] **Penyempurnaan Pemasang Windows (Inno Setup 6):**
  - **Deteksi Pembaruan di Tempat (*In-Place Upgrade*):** Pemasang otomatis mendeteksi keberadaan instalasi lama melalui registri atau `datadir.txt`, melewati halaman pengaturan password administrator agar kredensial lama tidak tertimpa, dan mempertahankan seluruh data operasional di `C:\SPION-Data`.
  - **Pencadangan Pra-Pembaruan (*Pre-Upgrade Backup*) & Rollback Otomatis:** Sistem membuat cadangan otomatis basis data SQLite sebelum pembaruan berkas dieksekusi. Jika migrasi skema gagal, pemasang otomatis melakukan *rollback* ke salinan pra-pembaruan.
  - **Pencopotan Aman bagi Data (*Data-Safe Uninstall*):** Menampilkan dialog konfirmasi eksplisit yang secara default mempertahankan basis data dan berkas cadangan di `C:\SPION-Data`.
- [x] **Perbaikan Skrip Pemulihan Mandiri (`pulihkan-backup.ps1`):**
  - Mengoreksi penentuan path direktori aplikasi `$AppDir` dan mendeteksi lokasi cadangan dinamis dari `datadir.txt`.
- [x] **Pengujian Skenario UAT 1 s.d. 8 (Brief Bagian 488) & Konkurensi:**
  - UAT-01: Alur pendaftaran pegawai baru → daftar HP → setujui (approve) → cetak QR stiker.
  - UAT-02: Alur pemindaian masuk pos P2U (IN) lalu keluar (OUT) secara berurutan.
  - UAT-03: Pemindaian QR code tak dikenal memicu anomali UNKNOWN_QR.
  - UAT-04: Pemindaian ganda dalam jeda singkat memicu anomali DOUBLE_SCAN.
  - UAT-05: Handphone belum dipindai keluar saat penutupan hari operasional terdeteksi STILL_INSIDE.
  - UAT-06: Alur validasi harian oleh Ka.KPLP dan penguncian log harian.
  - UAT-07: Ekspor laporan bulanan pengawasan handphone format PDF dan Excel.
  - UAT-08: Perintah pencadangan `spion:backup` dan pemulihan `spion:restore` berhasil mencadangkan dan memulihkan data.
  - Uji Konkurensi: Mode SQLite WAL menangani 25 transaksi DB insert berurutan cepat tanpa galat `database is locked`.
  - Uji Keamanan: Seluruh rute terlindungi otorisasi dan menolak tamu (redirect `/login`).
- [x] **Paket Lengkap Dokumen Serah Terima (Brief Bagian 9A.9):**
  - `docs/PANDUAN-INSTALASI.md`: Panduan instalasi mandiri offline 5 langkah, panduan melewati SmartScreen/Defender, dan checksum SHA-256.
  - `docs/PANDUAN-PENGGUNA.md`: Panduan operasional per role (Petugas Pos P2U, Admin Registrasi HP, Ka.KPLP/Validator, Kalapas/Pimpinan, dan Super Admin).
  - `docs/PANDUAN-BACKUP-PULIHKAN.md`: Panduan pencadangan otomatis, pencadangan manual, pemulihan mandiri dari Desktop, dan mitigasi pemadaman listrik.
  - `docs/TROUBLESHOOTING.md`: Tabel gejala → penyebab → tindakan mandiri untuk staf non-teknis dengan kode galat awam.
  - `docs/NASKAH-VIDEO.md`: Naskah video pelatihan ringkas (durasi 3-5 menit) untuk sosialisasi operasional Pos P2U dan Ka.KPLP.
  - `docs/CHANGELOG.md`: Catatan rilis resmi SPION v1.0.0 siap produksi.
  - `docs/BAST-DRAFT.md`: Draft Berita Acara Serah Terima (BAST) resmi aplikasi SPION untuk Lapas Narkotika Kelas IIA Banjarmasin.
  - `docs/DAFTAR-AKUN-SERAH-TERIMA.md`: Formulir resmi serah terima kredensial akun dinas.
- [x] **Pengujian Otomatis Komprehensif:**
  - Seluruh **164 pengujian Pest (798 assertions)** lulus 100%.
  - Seluruh **12/12 pengujian deployment PowerShell (`Deployment.Tests.ps1`)** lulus 100%.

---

## 15. Catatan Lingkungan & Perintah Pengujian

- **Sistem Operasi Host:** Windows 10/11 64-bit
- **Inno Setup:** Version 6.7.3 (`ISCC.exe`)
- **PHP:** 8.3.36 (CLI ZTS Visual C++ 2019 x64)
- **Composer:** 2.11.0
- **Node.js:** v24.18.0 / npm: 11.16.0
- **Perintah Pengujian:**
  ```powershell
  # 1. Jalankan seluruh pengujian unit, fitur, dan skenario UAT
  .\vendor\bin\pest

  # 2. Jalankan pengujian skrip deployment dan pemeliharaan Windows
  powershell -ExecutionPolicy Bypass -File deploy\windows\tests\Deployment.Tests.ps1

  # 3. Jalankan pemeriksa prasyarat mandiri (mode --cek)
  powershell -ExecutionPolicy Bypass -File deploy\windows\cek-prasyarat.ps1

  # 4. Bangun installer Windows offline mandiri
  powershell -ExecutionPolicy Bypass -File deploy\windows\build-installer.ps1
  ```

---

## 16. Rincian Perbaikan R4 & R4b: Pembaruan Dependensi Rentan & Migrasi ke Laravel 13

### Latar Belakang & Analisis Keamanan:
- **Laravel 11 EOL:** Laravel 11 mencapai End-of-Life perbaikan keamanan sejak 12 Maret 2026.
- **Koreksi Integritas Advisory Keamanan (Audit Sebelum):** Dari berkas audit mentah resmi `..\audit-sebelum.json`, total kerentanan asli pada Laravel 11 adalah tepat 9 advisory:
  - `laravel/framework`: `CVE-2026-114509` (Critical - TokenGuard auth bypass), `CVE-2026-102279` (Low - XSS debug page), `GHSA-crmm-hgp2-wgrp` (Medium - Signed URL path confusion), `GHSA-5vg9-5847-vvmq` (High - CRLF email validation), `CVE-2026-48019` (FriendsOfPHP CRLF).
  - `livewire/livewire`: `CVE-2025-54068` (Critical - CVSS 9.8 RCE unauthenticated hydration), `CVE-2024-47823` (High - RCE file upload, fix di 3.5.2), `CVE-2026-81887` (Medium - DOM-based XSS).
  - `phpunit/phpunit`: `CVE-2026-24765` (High - PHPT code coverage deserialization).
  - *Catatan Koreksi:* Empat nomor CVE non-audit yang sempat muncul pada draf laporan lama dibuang seluruhnya karena tidak ada di berkas audit mentah.
- **Siklus Dukungan Resmi Laravel (Tanpa Istilah LTS):** Laravel tidak memiliki rilis LTS sejak versi 6.
  - *Laravel 11:* Bug fixes s.d. 12 Sep 2025, Security fixes s.d. 12 Mar 2026 (EOL).
  - *Laravel 12:* Bug fixes s.d. 24 Agu 2026, Security fixes s.d. 24 Feb 2027.
  - *Laravel 13:* Bug fixes s.d. Agustus 2027, Security fixes s.d. **Februari 2028**.
- **Keputusan PM R4b:** Migrasi langsung ke Laravel 13 sekarang untuk menjamin keamanan jangka panjang server offline Lapas hingga Februari 2028 tanpa membebani petugas non-teknis dengan migrasi lanjutan.

### Tindakan Pengerjaan R4b:
- [x] **0. Koreksi Integritas Laporan & Dokumen:**
  - Menghapus klaim 4 CVE halusinasi dan mencocokkan data advisory dengan `..\audit-sebelum.json`.
- [x] **1. Analisis Penghalang Laravel 13:**
  - Menjalankan `composer why-not laravel/framework ^13.0` (penghalang teridentifikasi: root composer.json ^12.0, laravel/tinker v2, pest-plugin-laravel v3, dan spatie/laravel-backup 9.3.6).
- [x] **2. Pembuangan Dependensi Mati (`spatie/laravel-backup`):**
  - Eksekusi `composer remove spatie/laravel-backup` dan menghapus `config/backup.php`.
  - Verifikasi: perintah `spion:backup`, scheduler, dan `BackupRestoreTest` tetap lulus 100% karena menggunakan `BackupService` internal SQLite `VACUUM INTO`. Commit terpisah: `188044d`.
- [x] **3. Pembaruan Pest Harness ke Pest 4 & PHPUnit 12:**
  - Menaikkan `pestphp/pest` ke `^4.0` (terpasang `v4.7.8`) dan `pestphp/pest-plugin-laravel` ke `^4.0` (terpasang `v4.1.0`), PHPUnit terangkat ke `12.5.33`.
  - Seluruh 164 tes lulus (808 assertions). Commit terpisah: `358b90b`.
- [x] **4. Migrasi ke Laravel 13 & Tinker 3:**
  - Menaikkan `laravel/framework` ke `^13.30` (terpasang `v13.39.0`) dan `laravel/tinker` ke `^3.0` (terpasang `v3.0.2`).
  - Seluruh 164 tes fitur/unit lulus 100%. Commit terpisah: `c10316e`.
- [x] **5. Pengerasan Build Bundel Windows (`build-installer.ps1`):**
  - Mewajibkan Composer CLI di PATH (skrip `throw` jika tidak ada).
  - Menghapus skrip manual penghapusan vendor dev; mengandalkan `composer install --no-dev --optimize-autoloader`.
  - Memverifikasi `vendor/composer/installed.json` bersih dari pustaka pengujian dev.
  - Memverifikasi eksekusi `php artisan --version` dan endpoint `/up` (`Application up`) pada direktori bundel.
  - Menambahkan pengujian di `Deployment.Tests.ps1` (16/16 pengujian lulus). Commit terpisah: `f5fb2d8`.
- [x] **6. Audit Keamanan & Validasi Composer:**
  - `composer audit --format=json` (disimpan di `..\audit-laravel13.json`): **0 advisories**.
  - `composer validate` (disimpan di `..\composer-validate.txt`): **Valid**.
  - `composer outdated --direct` (disimpan di `..\composer-outdated.txt`): Bersih dari paket tertinggal.
- [x] **7. Dokumentasi:**
  - `docs/DECISIONS.md` diperbarui (D-026 disahkan untuk Laravel 13; D-002 diperbarui).
  - `docs/CONVENTIONS.md` disinkronkan ke Laravel 13.
  - `docs/PROGRESS.md` diperbarui.

---

## 17. Rincian Perbaikan R5: Tindak Lanjut LAPORAN-TEMUAN.md (Keamanan, Performa, UX, Lokalisasi)

### Butir-Butir Pengerjaan Terverifikasi (Satu Commit per Butir + Pengujian Otomatis):

1. **[T-01] Otorisasi di Dalam Seluruh Aksi Publik Komponen Livewire & Middleware Rute:**
   - *Komitmen:* `a8769f1`
   - *Perubahan:* Definisi 11 Gates pada `AppServiceProvider`, pengetatan `routes/web.php` via `can:...`, pemanggilan `Gate::authorize()` pada `mount()` dan awal setiap aksi publik di seluruh komponen Livewire (`Employees`, `Phones`, `Scan`, `Validations`, `Reports`, `Logs`, `System/Status`, `System/Settings`, `System/AuditLog`, dan `UserController`).
   - *Pengujian:* `tests/Feature/LivewireActionAuthorizationTest.php` (7 passed, 19 assertions), memvalidasi penolakan 403 Forbidden termasuk via request nyata `POST /livewire/update`.

2. **[T-02] Penegakan Akun Nonaktif/Terarsip & Penghapusan Sesi:**
   - *Komitmen:* `9d09a7b`
   - *Perubahan:* Middleware `EnsureUserIsActive` pada grup web menghentikan akses pengguna `is_active === false` atau `trashed()`, menghapus sesi pada tabel `sessions`, logout, dan redirect ke login dengan pesan *"Akun Anda dinonaktifkan."*. Di `UserController::toggleStatus`, sesi langsung dihapus saat akun dinonaktifkan.
   - *Pengujian:* `tests/Feature/EnsureUserIsActiveTest.php` (3 passed, 23 assertions) diuji dengan alur login nyata `POST /login`.

3. **[T-05] Middleware Penggantian Kata Sandi Sementara (`EnsurePasswordChanged`):**
   - *Komitmen:* `a98b3e1`
   - *Perubahan:* Middleware `EnsurePasswordChanged` mengalihkan pengguna dengan `must_change_password=true` ke form ganti sandi `/profile` untuk semua rute kecuali profil, password update, logout, `/up`, dan Livewire. Bendera dihapus setelah sukses ganti sandi di `PasswordController::update`.
   - *Pengujian:* `tests/Feature/EnsurePasswordChangedTest.php` (3 passed, 16 assertions).

4. **Penyimpanan Foto Pegawai ke Disk Private (UU PDP):**
   - *Komitmen:* `abada91`
   - *Perubahan:* Disk `'private'` dikonfigurasi di `config/filesystems.php` (`storage/app/private`, `'serve' => false`). Foto disajikan melalui rute terotorisasi `GET /employees/{employee}/photo` menggunakan `Storage::disk('private')->response()`. Console command `spion:migrate-photos` (`--dry-run`) dibuat untuk migrasi berkas fisik. Pemasang tidak lagi membutuhkan `storage:link`.
   - *Pengujian:* `tests/Feature/EmployeePrivatePhotoTest.php` (5 passed, 19 assertions).

5. **[T-04] Mitigasi Formula Injection Excel:**
   - *Komitmen:* `64440eb`
   - *Perubahan:* `ExplicitStringValueBinder` pada `PhoneLogsExport`, `PhoneReportExport`, dan `EmployeeTemplateExport` menetapkan tipe `DataType::TYPE_STRING` tanpa menambahkan tanda kutip visual.
   - *Pengujian:* `tests/Feature/ExcelFormulaInjectionMitigationTest.php` (2 passed, 27 assertions) memastikan `=1+1`, `@SUM(1,2)`, `-1`, `+1` tersimpan sebagai teks biasa tak terhitung.

6. **Pengamanan Rendering Header Layout Utama (T-06):**
   - *Komitmen:* `0ec6536`
   - *Perubahan:* `resources/views/layouts/app.blade.php` memeriksa apakah `$header` merupakan `Htmlable`. Bila string biasa, dirender via `{{ $header }}` untuk mencegah XSS.
   - *Pengujian:* `tests/Feature/LayoutHeaderSecurityTest.php` (2 passed, 3 assertions).

7. **[T-08] Header Keamanan Standar HTTP:**
   - *Komitmen:* `3cb9339`
   - *Perubahan:* Middleware `SecurityHeaders` menambahkan `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, dan `Referrer-Policy: same-origin`. `httpd.conf.template` diverifikasi tidak memuat directive `Header set` sehingga 0 risiko duplikasi.
   - *Pengujian:* `tests/Feature/SecurityHeadersTest.php` (1 passed, 8 assertions).

8. **[T-07, T-11] Optimasi Kueri Dashboard & Validasi Harian (Agregasi SQL & Cache 30 Detik):**
   - *Komitmen:* `0292642`
   - *Perubahan:* Migrasi `scanned_date` dan `scanned_hour` terindeks pada `phone_logs` dengan pengisian otomatis di mutator/hook model (zona waktu Asia/Jakarta, uji batas 23:59:59 dan 00:00:00). Menggantikan hidrasi model di `Dashboard/Index.php` dan `Validations/Index.php` dengan agregasi ANSI SQL `COUNT(*) GROUP BY` dan `Cache::remember` 30 detik.
   - *Hasil Benchmark (100.000 log):*
     - Metode lama: Fatal Error Memory Exhausted (> 128 MB).
     - Metode baru: **276.73 ms** (< 500 ms) dengan 0.00 MB memori tambahan dan 100% akurat.
   - *Pengujian:* `tests/Feature/DashboardPerformanceAndAggregationTest.php` (3 passed, 22 assertions).

9. **[T-09] Halaman Galat Kustom Indonesia Berpita Biru Tua (404, 419, 500, 503):**
   - *Komitmen:* `9271a5a`
   - *Perubahan:* Berkas tampilan galat statis tanpa query database di `resources/views/errors/` untuk status 404, 419 (tombol muat ulang + penjelasan sesi berakhir), 500, 503, dan 403 berpita biru tua Lapas Banjarmasin.
   - *Pengujian:* `tests/Feature/CustomErrorPagesTest.php` (5 passed, 17 assertions).

10. **Layar Scan: Overlay Sesi Berakhir & SESSION_LIFETIME 720 Menit:**
    - *Komitmen:* `868864a`
    - *Perubahan:* Hook failure Livewire pada `scan/index.blade.php` memunculkan overlay layar penuh *"Sesi berakhir, silakan masuk kembali"* dengan tombol masuk. `SESSION_LIFETIME` dikonfigurasi ke 720 menit (12 jam shift) di `config/session.php` dan `.env.example`.
    - *Pengujian:* `tests/Feature/ScanSessionOverlayTest.php` (2 passed, 6 assertions).

11. **[T-10] Lokalisasi Bahasa Indonesia Lengkap (`pagination.php` & `validation.php`):**
    - *Komitmen:* `92d9ef1`
    - *Perubahan:* Berkas `lang/id/pagination.php` dan `lang/id/validation.php` lengkap tanpa dependensi eksternal, menerjemahkan seluruh aturan validasi Laravel ke Bahasa Indonesia formal.
    - *Pengujian:* `tests/Feature/IndonesianLocalizationTest.php` (3 passed, 10 assertions).

12. **[T-06] Penyamaran `qr_token` di `activity_log`:**
    - *Komitmen:* `ea4ebba`
    - *Perubahan:* Mengeluarkan `qr_token` dari `logOnly` di `app/Models/Phone.php` dan menyamarkan token pada deskripsi aktivitas menjadi 10 karakter pertama + `****`.
    - *Pengujian:* `tests/Feature/MaskQrTokenActivityLogTest.php` (1 passed, 4 assertions).

13. **[T-03] Investigasi Indeks Sekunder `database/database.sqlite` (Laporan Saja):**
    - *Hasil Investigasi:* `.env` mengarahkan ke `database/database.sqlite` secara default. Database pengembangan lama kehilangan indeks sekunder akibat inisialisasi awal batch 1, namun migrasi baru dan migrasi pada instalasi fresh menghasilkan 29 indeks secara lengkap. Database pengembangan dipertahankan utuh.

14. **Matriks Akses Rute Sesi Nyata:**
    - *Komitmen:* `1e43b65`
    - *Perubahan:* Pengujian otomatis matriks akses untuk seluruh rute (GET, POST, PUT, DELETE, unduhan) per peran menggunakan sesi autentikasi nyata (`POST /login`).
    - *Pengujian:* `tests/Feature/RouteAccessMatrixTest.php` (6 passed, 108 assertions).

15. **Laporan Akses Petugas P2U ke `/dashboard` dan `/logs` (Laporan Saja):**
    - *Hasil Investigasi:* Rute `/dashboard` terbuka untuk semua role terautentikasi (`auth`), dan `/logs` secara eksplisit mencantumkan peran `petugas_p2u` pada gate `view-logs`. Siap untuk keputusan arahan PM.

---

## 18. Rincian Pengerjaan R6: Penguatan Pemasang dan Runtime Offline (Sprint 1.3)

### Ringkasan Eksekutif:
Pengerjaan penguatan pemasang Windows dan runtime server lokal Lapas (R6) telah diselesaikan secara penuh dengan prinsip *defense-in-depth*, *least privilege*, dan integritas rantai pasok. Seluruh komitmen dibuat terpisah per butir pekerjaan dan divalidasi dengan pengujian otomatis:

1. **[B.8] Pembersihan CVE Non-Audit & Rekonsiliasi Tabel di DECISIONS.md:**
   - *Komitmen:* `5d421e3`
   - *Perubahan:* Membuang seluruh referensi 4 nomor CVE fiktif dari dokumentasi, menambahkan tabel rekonsiliasi 9 advisory resmi dari `..\audit-sebelum.json`, dan mengoreksi data `CVE-2026-114509` menjadi Critical (TokenGuard bypass).
   - *Verifikasi Mentah:* Perintah `Select-String` pencarian 4 nomor CVE non-audit pada seluruh dokumen `docs/*.md` menghasilkan tepat **0 baris**.

2. **[B.7] Koreksi Deteksi Sistem Operasi Windows 11 (Build >= 22000):**
   - *Komitmen:* `c696778`
   - *Perubahan:* Menambahkan fungsi `Get-WindowsFriendlyName` pada `deploy/windows/cek-prasyarat.ps1` untuk mendeteksi build >= 22000 sebagai Windows 11 (termasuk build 26200).
   - *Pengujian:* `deploy/windows/tests/Deployment.Tests.ps1` (4 assertions pengujian penamaan build Windows).

3. **[B.2] Spesifikasi BUILD.md & Verifikasi Kriptografis SHA-256 Vendor:**
   - *Komitmen:* `8808ec5`
   - *Perubahan:* Membuat `docs/BUILD.md` berisi spesifikasi, tautan resmi, nomor versi, lisensi, dan nilai hash SHA-256 biner vendor. Memperbarui `deploy/windows/build-installer.ps1` dengan fungsi `Assert-VendorFileHash` yang memutus build (`throw`) bila hash biner vendor tidak cocok.
   - *Pengujian:* `Deployment.Tests.ps1` (3 assertions verifikasi hash dan deteksi kegagalan manipulasi).

4. **[B.3] Pengerasan Konfigurasi Apache (`httpd.conf`):**
   - *Komitmen:* `08f6a59`
   - *Perubahan:* Menambahkan direktif `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`, `Options -Indexes`, `ServerName localhost`, menonaktifkan modul tidak terpakai (`mod_autoindex`, `mod_asis`, dll), serta memblokir berkas sensitif (.env, sqlite, vendor, storage, database).
   - *Pengujian:* `Deployment.Tests.ps1` (2 assertions pengerasan Apache).

5. **[B.4] Pengerasan PHP (`php.ini-production`) & Benchmark Empiris PRAGMA synchronous:**
   - *Komitmen:* `b17bee6`
   - *Perubahan:* Mengonfigurasi `opcache.enable_cli=0`, `expose_php=Off`, `display_errors=Off`, dan `opcache.validate_timestamps=0`.
   - *Benchmark Empiris:* Menjalankan pengujian 200 transaksi penulisan komit pada SQLite WAL: `NORMAL` mencatat 0.0102s (19.525 tx/s) vs `FULL` mencatat 0.0707s (2.829 tx/s). Mode `NORMAL` 6.9x lebih cepat dan menjamin struktur basis data tidak korup saat listrik padam.

6. **[B.1] Hak Akses Minimum Layanan (`NT AUTHORITY\LocalService`) & ACL Sistem Berkas:**
   - *Komitmen:* `87bc93e`
   - *Perubahan:* Mengubah akun layanan `SPION-Web` dan kedua tugas terjadwal (`SPION-Scheduler`, `SPION-Backup-Harian`) dari `SYSTEM` ke `NT AUTHORITY\LocalService`. Menegakkan hak akses ACL via `icacls`: folder aplikasi `{app}` hanya `RX`, folder data `{data}` (database, logs, backups, storage) diberikan `M`.
   - *Pengujian:* `Deployment.Tests.ps1` (2 assertions akun layanan dan ACL).

7. **[B.5] Penyempurnaan Alur In-Place Upgrade (opcache.validate_timestamps=0):**
   - *Komitmen:* `4d24617`
   - *Perubahan:* Menyelaraskan alur upgrade di `spion-setup.iss` (stop layanan -> ganti berkas -> migrate -> optimize:clear -> start layanan).
   - *Pengujian:* `Deployment.Tests.ps1` menguji simulasi peningkatan versi 1.0.0 ke 1.0.1: Data catatan pemindaian lama tetap utuh 100% dan kode baru terpakai.

8. **[B.6] Skrip Audit Lingkungan VM Produksi (`verifikasi-vm.ps1`):**
   - *Komitmen:* `dfa4ff0`
   - *Perubahan:* Menyediakan skrip `deploy/windows/verifikasi-vm.ps1` (dan batch launcher `verifikasi-vm.bat`) untuk audit 9 parameter sistem di VM produksi tanpa membocorkan kredensial atau isi berkas `.env`.
   - *Pengujian:* `Deployment.Tests.ps1` (4 assertions kelengkapan laporan dan sanitasi kredensial).

### Rekapitulasi Status Pengujian R6:
- **Pest Application Tests:** **207 passed (1,090 assertions)**
- **Deployment & Pemeliharaan Tests (`Deployment.Tests.ps1`):** **34 passed (0 failed)**

---

## 19. Rincian Perbaikan Bug B1: Resolusi Alpine Ganda, Reaktivitas Layar Scan, & Integritas P2U

### Masalah & Akar Penyebab (Root Cause):
- Berkas `resources/js/app.js` memuat sisa konfigurasi Breeze berupa `import Alpine from 'alpinejs'`, `window.Alpine = Alpine`, dan `Alpine.start()`.
- Di saat yang sama, Livewire 3 telah membundel dan menginisialisasi Alpine.js secara internal.
- Hal ini menyebabkan konflik instance ganda (*multiple instances of Alpine running*), merusak reaktivitas Alpine/Livewire pada antarmuka peramban, sehingga pengetikan barcode token dan penekanan tombol `Enter` tidak menghasilkan request `/livewire/update` ke server dan layar scan membeku (*freeze*).

### Tindakan Perbaikan:
1. **Pembersihan Alpine Manual di `resources/js/app.js` & Rebuild Vite:**
   - Menghapus impor `alpinejs`, penugasan `window.Alpine`, dan eksekusi `Alpine.start()`.
   - Mendaftarkan komponen analitik grafik `spionDashboardCharts` secara bersih melalui listener `document.addEventListener('alpine:init', ...)`.
   - Mengompilasi ulang aset Vite (`npm run build`). Ukuran bundel JavaScript berkurang dari 324.49 kB menjadi 270.65 kB.
2. **Reaktivitas Layar Scan Pos P2U (`resources/views/livewire/scan/index.blade.php`):**
   - Menambahkan pengiriman otomatis (*auto-submit*) barcode:
     - Instan saat mendeteksi format resmi token SPION (`/^SPION-[A-Za-z0-9]{16}$/` = 22 karakter).
     - Jeda diam (*debounce*) 150 ms tanpa ketikan baru untuk kode barcode varian lainnya.
     - Penekanan tombol `Enter` manual tetap berfungsi.
   - Proteksi *double submission* melalui flag `isSubmitting` dan pembatalan timer debounce.
   - Menangkap kegagalan HTTP (4xx, 5xx, 419) via `Livewire.hook('request', ({ fail }))` dan menampilkan panel berwarna teks Indonesia:
     - 403 Forbidden: Panel merah *"Akses Ditolak: Anda tidak memiliki hak otorisasi untuk melakukan pemindaian barcode di Pos P2U."*
     - 5xx Server Error: Panel merah *"Kesalahan Sistem Server: Terjadi kegagalan server internal saat memproses pemindaian barcode."*
     - 419/401: Overlay layar penuh *"Sesi berakhir, silakan masuk kembali"*.
3. **Penyaringan Anomali Sistem pada 10 Pemindaian Terakhir (`app/Services/ScanService.php`):**
   - Menambahkan filter `whereNotNull('scanned_by')` dan `where(fn($q) => $q->whereNull('anomaly_type')->orWhere('anomaly_type', '!=', AnomalyType::STILL_INSIDE))` pada metode `getRecentScans()`.
   - Anomali penutupan operasional otomatis sistem (`STILL_INSIDE` pukul 23:59) tidak lagi mengaburkan 10 pemindaian riil petugas di Pos P2U.
4. **Validasi Penguncian Hari Operasional (`app/Services/ScanService.php`):**
   - Pemindaian pada tanggal yang telah divalidasi dan dikunci oleh Ka.KPLP (`ValidationStatus::VALIDATED`) ditolak dengan pesan visual merah: *"Log pemindaian hari ini telah divalidasi dan dikunci oleh Ka.KPLP."*.
5. **Verifikasi Ketiadaan Aturan Hari Libur / Akhir Pekan:**
   - Pencarian aturan pembatasan hari libur/akhir pekan (`isSunday`, `isWeekend`, `dayOfWeek`, `holiday`, `libur`) menghasilkan tepat **0 baris**. Pos P2U terverifikasi beroperasi penuh 24/7.
6. **Verifikasi Peramban Nyata Headless Chrome (CDP):**
   - Pengujian 10 halaman Livewire (`/scan`, `/dashboard`, `/employees`, `/phones`, `/users`, `/validations`, `/reports`, `/system/status`, `/logs`, `/system/audit`) membuktikan **0 pesan peringatan "Detected multiple instances of Alpine running"** dan konsol peramban bersih total.
   - Ketiga grafik canvas Chart.js di dashboard terinisialisasi sempurna.
7. **Pengujian Regresi Pest 4 (`tests/Feature/ScanB1RegressionTest.php`):**
   - 7 pengujian otomatis baru mencakup: verifikasi app.js, detail scan valid, anomali token tak dikenal, scan sukses di hari Minggu (Sunday), filter anomali sistem STILL_INSIDE, penguncian log harian Ka.KPLP, dan keberadaan hook Livewire/auto-submit.

### Rekapitulasi Status Pengujian Akhir (B1):
- **Pest Application Tests:** **214 passed (1,128 assertions)** (100% Lulus)
- **Deployment & Pemeliharaan Tests (`Deployment.Tests.ps1`):** **34 passed (0 failed)** (100% Lulus)

---

## 20. Rincian Perbaikan Bug B2: Resolusi Teks HTML Mentah pada Header Halaman Laporan, Audit Log, Pengaturan, dan Status Sistem

### Masalah & Akar Penyebab (Root Cause):
- Pada commit `0ec6536` (R5 T-06), `resources/views/layouts/app.blade.php` diperketat untuk mencegah serangan XSS dengan memeriksa apakah `$header` merupakan instans `\Illuminate\Contracts\Support\Htmlable`. Bila bukan, variabel di-escape menggunakan `{{ $header }}` dan dibungkus tag `<h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $header }}</h1>`.
- Komponen Livewire halaman penuh (`Reports\Index`, `System\AuditLog`, `System\Settings`, dan `System\Status`) mengonfigurasi layout dengan meneruskan view Blade: `'header' => view('components.header-simple', ['title' => '...', 'subtitle' => '...'])`.
- Saat Livewire 3 dan Laravel me-render layout komponen melalui `Blade::render('@component(...)')`, objek `Renderable` (`View`) dalam data komponen dievaluasi dan dikonversi menjadi tipe data primitif `string`.
- Karena tipe `string` bukan merupakan `Htmlable`, blok `@else` pada `layouts/app.blade.php` dieksekusi. Hal ini menyebabkan tag HTML `<div>`, `<h1>`, dan `<p>` dari `header-simple` ter-escape via `htmlspecialchars` (`&lt;div&gt;...`), sehingga antarmuka peramban menampilkan teks HTML mentah secara visual pada navbar atas.

### Tindakan Perbaikan:
1. **Penyempurnaan Penanganan Header di `resources/views/layouts/app.blade.php`:**
   - Menambahkan dukungan instans `\Illuminate\Contracts\Support\Renderable` (`{!! $header->render() !!}`).
   - Menambahkan blok `@elseif(isset($title) && isset($subtitle))` yang langsung me-render struktur judul dan subtitle secara bersih dan aman:
     ```blade
     @elseif(isset($title) && isset($subtitle))
         <div>
             <h1 class="text-xl font-bold text-slate-900 tracking-tight">{{ $title }}</h1>
             <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
         </div>
     ```
   - Karakter dalam `$title` dan `$subtitle` tetap di-escape oleh `{{ }}` untuk menjamin proteksi XSS (100% immune terhadap injeksi skrip).
2. **Refaktorisasi Komponen Livewire Menggunakan Konvensi Layout Standar:**
   - Memperbarui 4 komponen Livewire:
     - `app/Livewire/Reports/Index.php`
     - `app/Livewire/System/AuditLog.php`
     - `app/Livewire/System/Settings.php`
     - `app/Livewire/System/Status.php`
   - Mengubah pemanggilan `->layout('layouts.app', ['header' => view(...)])` menjadi parameter idiomatik Livewire 3: `->layout('layouts.app', ['title' => '...', 'subtitle' => '...'])`.
   - Menyelaraskan `app/Livewire/Logs/Index.php` agar turut meneruskan `'title'` untuk konsistensi judul tab peramban (`<title>`).
3. **Pengujian Regresi Otomatis (`tests/Feature/LayoutHeaderSecurityTest.php`):**
   - Menambahkan pengujian menyeluruh (8 test, 31 assertions) yang memverifikasi bahwa:
     - Header string tidak aman tetap ter-escape mencegah XSS (T-06).
     - Header `Htmlable` terpercaya dirender tanpa double-escaping.
     - Layout utama mendukung parameter `title` dan `subtitle` secara aman.
     - Karakter berbahaya pada `title` dan `subtitle` di-escape otomatis.
     - Keempat rute (`/reports`, `/system/audit`, `/system/settings`, `/system/status`) tidak memuat teks HTML mentah (`&lt;div&gt;`, `&lt;h1`, `&lt;p class=`) dan menampilkan judul dinas secara tepat.

### Rekapitulasi Status Pengujian Akhir (B2):
- **Pest Application Tests:** **220 passed (1,156 assertions)** (100% Lulus)
- **Deployment & Pemeliharaan Tests (`Deployment.Tests.ps1`):** **34 passed (0 failed)** (100% Lulus)

---

## 21. Implementasi Fitur M1-mobile: Navigasi Bawah untuk Tampilan Mobile

- **Status:** 🟢 Selesai (M1-mobile & M1-mobile-fix tervalidasi)
- **Tanggal:** 2026-11-03

### Ringkasan Pekerjaan:
1. **Sumber Tunggal Definisi Menu (`App\Services\NavigationService`):**
   - Mendefinisikan seluruh menu sistem SPION, hak akses Gate/Policy (`perform-scan`, `manage-users`, `manage-employees`, `manage-phones`, `validate-daily`, `view-logs`, `view-reports`, `manage-system`, `view-audit-log`, `manage-system-settings`), rute, label, dan ikon SVG pada kelas tunggal.
   - Digunakan bersama secara konsisten oleh sidebar desktop (`getSidebarGroups`) dan bilah bawah mobile (`getMobileNavigation`).
2. **Bilah Navigasi Bawah Tetap (Fixed Bottom Navigation Bar) di Layar < 768px (`md`):**
   - Maksimal 5 slot: 4 slot menu utama sesuai peran fungsional pengguna + 1 slot tombol "Lainnya":
     - `super_admin`: Dashboard, Scan, Pengguna, Status Sistem
     - `admin_spion`: Dashboard, Scan, Pegawai, Registrasi HP
     - `petugas_p2u`: Scan, Riwayat (logs), Profil (3 slot utama + 1 slot Lainnya)
     - `validator`: Dashboard, Validasi, Log, Laporan
     - `pimpinan`: Dashboard, Laporan, Log, Profil
   - Target sentuh minimal 44x44 px (`min-h-[56px] min-w-[44px]`), font minimal 11px (`text-[11px] font-semibold`).
   - Status aktif: Biru tua `#002060` dengan garis aksen atas emas `#F8A800`, atribut `aria-current="page"` dan `aria-label`.
3. **Panel Slide-Up "Lainnya" (Bottom Sheet):**
   - Menggunakan Alpine.js bawaan Livewire (`x-data="{ moreOpen: false }"`).
   - Menampilkan sisa menu terotorisasi, cuplikan profil pengguna, dan tombol Keluar (Logout).
   - Dapat ditutup via klik di luar panel (backdrop) atau tombol Tutup.
4. **Ruang Aman & Viewport:**
   - Meta viewport: `width=device-width, initial-scale=1, viewport-fit=cover`.
   - Padding bawah kontainer konten memperhitungkan tinggi bilah dan `env(safe-area-inset-bottom)` agar konten tidak tertutup.
5. **Pengujian Otomatis Pest:**
   - `tests/Feature/NavigationServiceTest.php` (6 tests, 75 assertions).
   - `tests/Feature/MobileNavigationTest.php` (8 tests, 74 assertions).
   - Seluruh rangkaian Pest test suite lulus 100%.

---

## 22. Perbaikan M1-mobile-fix: Isolasi Bilah Bawah Khusus Mobile dan Pemulihan Sidebar Desktop

- **Status:** 🟢 Selesai (CSS terkompilasi & 234 tes lulus)
- **Tanggal:** 2026-11-03

### Akar Masalah (Root Cause):
Pada tangkapan layar Chrome desktop lebar ~1900px, sidebar kiri hilang dan bilah bawah muncul di pojok kiri bawah menimpa konten. Analisis biner menunjukkan:
1. Berkas CSS sebelumnya (`app-Cei-Ds9b.css`) tertanggal 1 November 2026, dibangun sebelum kelas responsif M1-mobile (`md:hidden`, `md:flex`, `inset-x-0`, `grid-cols-5`) diperkenalkan.
2. Pada CSS lawas tersebut, `.md\:hidden`, `.md\:flex`, `.inset-x-0`, dan `.grid-cols-5` bernilai `false` (tidak ada).
3. Akibatnya, pada lebar desktop >= 768px, sidebar `<aside class="hidden md:flex...">` terdampak deklarasi `.hidden { display: none }` tanpa penimpaan `.md:flex`, dan bilah bawah `<nav class="... md:hidden">` tidak disembunyikan karena aturan `.md:hidden` tidak ada di CSS.

### Solusi & Implementasi:
1. **Konfigurasi Tailwind (`tailwind.config.js`):**
   - Menambahkan `./app/Livewire/**/*.php` dan `./app/Services/**/*.php` ke dalam `content`.
   - Menambahkan array `safelist` untuk kelas layout krusial (`md:hidden`, `md:flex`, `md:flex-col`, `md:w-72`, `md:static`, `md:translate-x-0`, `md:pb-0`, `md:pb-8`, `grid-cols-5`, `inset-x-0`).
2. **Tata Letak Bersih (`resources/views/layouts/app.blade.php`):**
   - Sidebar: `<aside class="hidden md:flex md:w-72 md:flex-col md:static md:translate-x-0 bg-slate-900 text-slate-200 border-r border-slate-800 shrink-0 min-h-screen">`.
   - Bilah bawah: `<nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 md:hidden bg-white border-t border-slate-200 shadow-lg min-h-[56px]"` dengan `style="padding-bottom: env(safe-area-inset-bottom, 0px);"`.
   - Padding konten utama: `<main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto pb-[calc(4.5rem+env(safe-area-inset-bottom))] md:pb-0">`.
   - Seluruh nama kelas Tailwind ditulis sebagai string literal utuh (tanpa interpolasi string dinamis).
3. **Kompilasi Aset Produksi (`npm run build`):**
   - Dihasilkan `public/build/assets/app-NCOJYuaj.css` (80.05 kB) dan `manifest.json`.
   - Terverifikasi keberadaan aturan CSS `@media(min-width:768px){.md\:flex{display:flex}.md\:hidden{display:none}.md\:w-72{width:18rem}}` serta `.grid-cols-5` dan `.inset-x-0`.
4. **Pengujian Otomatis Pest:**
   - Ditambahkan pengujian layout responsif dan verifikasi biner CSS pada `tests/Feature/MobileNavigationTest.php`.
   - Seluruh suite pengujian aplikasi lulus: **234 passed (1,305 assertions)**.

---

## 23. Perbaikan Bug B3: Preservasi Grafik Dashboard (Chart.js) pada Polling & Interaksi Livewire

- **Status:** 🟢 Selesai (wire:ignore + in-place event update + 235 tes lulus)
- **Tanggal:** 2026-11-03

### Akar Masalah (Root Cause):
1. **Livewire Morphdom vs Canvas Context:** Pada saat polling pertama (10 detik) atau tombol "Jeda Pembaruan" diklik, Livewire mengirimkan respons HTML komponen baru. Algoritma morphdom Livewire merekonsiliasi DOM pohon dokumen. Karena elemen wadah grafik dan kanvas tidak dilindungi oleh `wire:ignore`, morphdom mendeteksi perbedaan atribut pada `<canvas>` (yang telah dimutasi oleh Chart.js) dan menggantikannya dengan elemen `<canvas>` kosong baru.
2. **Alpine.js Lifecycle:** Metode `init()` pada komponen Alpine `spionDashboardCharts` hanya dieksekusi sekali saat elemen pertama kali dimuat di DOM. Pada rekonsiliasi Livewire berikutnya, `init()` tidak dijalankan ulang. Akibatnya kanvas menjadi kosong dan grafik lenyap secara permanen.
3. **Ketiadaan Saluran Pembaruan Dinamis:** Komponen grafik hanya membaca konfigurasi awal saat Blade dirender pertama kali, tanpa saluran komunikasi (*event*) untuk memperbarui data saat polling server berlangsung.

### Solusi & Implementasi:
1. **Perlindungan Node DOM (`wire:ignore`):**
   - Menambahkan atribut `wire:ignore` pada pembungkus utama komponen grafik dan ketiga kontainer `<canvas>` di `resources/views/livewire/dashboard/index.blade.php`.
   - Memastikan Livewire morphdom sama sekali tidak menyentuh elemen grafik saat polling 10 detik, klik jeda/lanjut, maupun saat modal penanganan anomali dibuka/ditutup.
2. **Sinkronisasi Data Real-Time In-Place (`resources/js/app.js`):**
   - Menambahkan metode `updateCharts(detail)` pada komponen `spionDashboardCharts`.
   - Mendaftarkan listener `window.addEventListener('dashboard-charts-updated', ...)` di `init()` dan pembersihan di `destroy()`.
   - Pembaruan grafik dilakukan secara in-place melalui `chart.data.labels = ...; chart.data.datasets[...].data = ...; chart.update()`, tanpa membuat ulang canvas atau menghancurkan objek Chart.
3. **Penyiaran Event dari Server (`app/Livewire/Dashboard/Index.php`):**
   - Menambahkan `$this->dispatch('dashboard-charts-updated', ...)` pada metode `render()`.
4. **Proteksi Aksi Tombol Polling:**
   - Menambahkan `wire:loading.attr="disabled"` pada tombol Jeda/Lanjut untuk mencegah spamming klik.
5. **Audit Seluruh Halaman Livewire:**
   - Telah diaudit 10 tampilan komponen Livewire. Komponen lain menggunakan modal berbasis Blade murni dan tidak memanipulasi kanvas pihak ketiga. Hanya dashboard yang memerlukan preservasi `wire:ignore` untuk kanvas Chart.js.
6. **Kompilasi Aset & Pengujian:**
   - Kompilasi `npm run build` berhasil memuat event `dashboard-charts-updated` dan fungsi `updateCharts`.
   - Ditambahkan pengujian regresi di `tests/Feature/DashboardTest.php`.
   - Seluruh rangkaian tes aplikasi lulus: **235 passed (1,321 assertions)**.

---

## 24. Implementasi Bug B2 v2: Pemisahan Grafik Dashboard sebagai Pulau JS Mandiri (Decoupled JS Island)

- **Status:** 🟢 Selesai (Rute JSON + Pulau JS Mandiri + Instance Non-Reaktif + 238 tes lulus)
- **Tanggal:** 2026-11-03

### Akar Masalah & Keputusan PM:
1. **Penyebab Grafik Kosong:**
   - Menyimpan instance Chart.js pada properti `this` di dalam Alpine menyebabkan Alpine membungkus instance Chart dengan ES6 Reactive Proxy. Mutasi reaktif memicu kegagalan internal perhitungan busur (*arcs*) pada grafik donat dan penarikan kurva (*bezier*) pada grafik garis, menghasilkan kanvas yang kosong atau tanpa garis data.
   - Pengecekan data membuktikan seluruh role berhak (`super_admin`, `admin_spion`, `petugas_p2u`, `validator`, `pimpinan`) menghasilkan data agregasi yang identik di sisi server.
2. **Pemisahan Total dari Livewire:**
   - Keputusan PM: Grafik dipisahkan dari rendering Livewire menjadi *JavaScript Island* mandiri yang mengambil data dari rute JSON berotorisasi.

### Solusi & Implementasi:
1. **Rute JSON Berotorisasi (`GET /dashboard/charts-data`):**
   - Dibuat `App\Http\Controllers\DashboardChartController` dengan nama rute `dashboard.charts.data` dan middleware `auth`.
   - Hak akses diselaraskan: semua role yang boleh membuka dashboard dapat membaca data ini; role pegawai ditolak 403; tamu dialihkan 302 ke login.
   - Mengembalikan JSON: `{trend: {labels, masuk, keluar}, units: {labels, values}, hours: {labels, values}, generated_at}` dalam zona waktu `Asia/Jakarta`.
   - Diberi cache 30 detik (`Cache::remember('dashboard.charts_data', 30, ...)`).
2. **Pulau JS Mandiri dengan Instance Non-Reaktif (`resources/js/app.js`):**
   - Komponen Alpine `spionDashboardCharts()` menyimpan `trendChartInstance`, `unitChartInstance`, dan `hoursChartInstance` di variabel tingkat *closure* (bukan pada `this`), sehingga 100% bebas dari ES6 Reactive Proxy.
   - Sebelum inisialisasi, secara defensif memanggil `Chart.getChart(canvas)?.destroy()`.
   - Memperbarui data berkala tiap 30 detik lewat `fetch('/dashboard/charts-data')` dan `chart.update('none')`.
   - Membersihkan timer interval dan instance Chart pada `destroy()`.
3. **Penanganan 3 Keadaan Layar di Blade (`resources/views/livewire/dashboard/index.blade.php`):**
   - Wadah grafik dibungkus `wire:ignore` dengan `wire:key="spion-dashboard-charts-island"`.
   - Tag `x-data="spionDashboardCharts()"` murni tanpa penyisipan dataset besar pada atribut HTML.
   - Keadaan memuat (*loading*): Kerangka (*skeleton loader*) dengan animasi pulse.
   - Keadaan data kosong (*empty*): Menampilkan pesan `"Belum ada data untuk periode ini"`. Kanvas kosong tanpa pesan tidak pernah terjadi.
   - Keadaan gagal (*error*): Menampilkan pesan `"Data grafik gagal dimuat. Coba lagi."` disertai tombol coba lagi.
4. **Pengujian Otomatis Pest:**
   - Ditambahkan 3 pengujian rute JSON (status 200 seluruh role, 403 pegawai, 302 tamu, respons saat DB kosong).
   - Ditambahkan pengujian markup Blade (keberadaan `wire:ignore`, `wire:key`, ketiadaan dataset di `x-data`, keberadaan pesan 3 keadaan layar).
   - Seluruh rangkaian tes aplikasi lulus: **238 passed (1,442 assertions)**.

---

## 25. Perbaikan A1: Hak Akses dan Penegakan Otorisasi Server Tindak Lanjut & Buka Kembali Kasus Anomali

- **Status:** 🟢 Selesai (Gate Terdaftar + Trait HandlesAnomalies + Modals Konfirmasi + Proteksi Idempotensi + Activity Log + Sinkronisasi Angka KPI + 250 tes lulus)
- **Tanggal:** 2026-11-04

### Latar Belakang & Keputusan PM:
1. **Aturan Hak Akses:**
   - Hanya `validator` (Ka.KPLP), `admin_spion`, dan `super_admin` yang boleh menindaklanjuti kasus anomali (`handle-anomaly`).
   - `petugas_p2u` dan `pimpinan` hanya boleh melihat (tombol tidak ditampilkan, dan aksi server wajib ditolak 403 Forbidden).
   - Catatan tindak lanjut wajib diisi minimal 10 karakter. Tanpa catatan atau kurang dari 10 karakter ditolak dengan pesan bahasa Indonesia.
   - Buka kembali kasus anomali (`reopen-anomaly`) hanya boleh dilakukan oleh `validator` (Ka.KPLP) dan `super_admin`. Catatan pembukaan kembali juga wajib minimal 10 karakter.
   - Otorisasi wajib diperiksa di DALAM aksi server (bukan hanya menyembunyikan tombol), termasuk pada permintaan langsung `POST /livewire/update`.
   - Idempotensi: tindak lanjut ganda pada kasus yang sama tidak boleh menimpa identitas penindak lanjut pertama.
   - Sinkronisasi angka: judul daftar kasus anomali wajib bersumber tunggal dan sinkron dengan kartu KPI Anomali Terbuka.

### Solusi & Implementasi:
1. **Migrasi Database (`database/migrations/2026_11_04_090000_add_handled_note_to_violations_table.php`):**
   - Menambahkan kolom `handled_note` (nullable text) setelah `notes` pada tabel `violations`.
   - Memperbarui model `App\Models\Violation` dengan `$fillable` dan accessor fallback.
2. **Pendaftaran Gate di `app/Providers/AppServiceProvider.php`:**
   - Gate `handle-anomaly`: `super_admin`, `admin_spion`, `validator` (wajib `is_active = true`).
   - Gate `reopen-anomaly`: `super_admin`, `validator` (wajib `is_active = true`).
3. **Trait Livewire `App\Livewire\Concerns\HandlesAnomalies`:**
   - Dibuat trait terpusat untuk dipakai bersama oleh `Dashboard\Index` dan `Logs\Index`.
   - Menegakkan `Gate::authorize('handle-anomaly')` pada `openHandleModal()` dan `saveHandleViolation()`.
   - Menegakkan `Gate::authorize('reopen-anomaly')` pada `openReopenModal()` dan `saveReopenViolation()`.
   - Validasi ketat `min:10` dengan pesan berbahasa Indonesia yang jelas.
   - Proteksi idempotensi: jika `$violation->status === 'handled'`, proses dibatalkan tanpa menimpa data penindak lanjut awal.
   - Audit trail Spatie: mencatat aksi ke `activity('violations')` dengan pelaku, target, dan rincian catatan.
4. **Antarmuka Pengguna & Dialog Konfirmasi (`anomaly-modals.blade.php`):**
   - Modal konfirmasi penanganan anomali menyajikan ringkasan insiden, data pemilik, waktu kejadian, dan textarea catatan wajib.
   - Modal konfirmasi buka kembali anomali menyajikan riwayat penanganan sebelumnya dan textarea alasan pembukaan kembali.
   - Kartu kasus tertangani menampilkan: `Ditindaklanjuti oleh <nama> pada <waktu>` beserta catatannya, tombol tindak lanjut hilang, dan tombol buka kembali hanya tampil bagi role berwenang.
   - Judul daftar anomali di dashboard sinkron dengan kartu KPI: menampilkan jumlah kasus sebenarnya (`X dari Y kasus terbuka` bila dibatasi) dan tautan menuju `route('logs', ['anomaly' => 'ANY'])`.
   - Halaman Log & Anomali (`Logs\Index`) menerapkan tombol, lencana, dan aksi server yang persis sama.
5. **Pengujian Otomatis Pest (`tests/Feature/AnomalyHandlingTest.php`):**
   - 12 tes komprehensif (77 asersi) mencakup: pengujian Gate tiap role, visibilitas tombol di dashboard dan log, penolakan 403 aksi server untuk peran tidak berhak, penolakan 403 via `POST /livewire/update` dengan sesi HTTP nyata, validasi panjang catatan, integritas database (phone_logs tidak disentuh), proteksi idempotensi, pengujian pembukaan kembali, pencatatan activity log, dan sinkronisasi angka judul daftar dengan kartu KPI.
   - Seluruh rangkaian tes aplikasi lulus: **250 passed (1,515 assertions)**.







---

## 26. Perubahan N1: Penggantian Nama Aplikasi SPION ke SIPANDA

- **Status:** 🟢 Selesai (Butir A, B, C, D, E/F/G tuntas dengan 1 commit per butir, seluruh tes lulus)
- **Tanggal:** 2026-11-12

### Latar Belakang & Keputusan PM:
1. **Peluang Rebranding Total:**
   - Aplikasi belum dipasang secara resmi di Lapas Narkotika Kelas IIA Banjarmasin, sehingga saat ini adalah saat termurah untuk mengganti nama aplikasi secara menyeluruh (tampilan antarmuka dan identitas teknis).
   - Kepanjangan resmi SIPANDA belum ditentukan oleh pihak klien: dilarang mengarang kepanjangan. Subjudul resmi menggunakan `"Lapas Narkotika Kelas IIA Banjarmasin"` dan penanda `TODO-KEPANJANGAN` disematkan di seluruh kode.
2. **Aturan Preservasi (Aturan E):**
   - Nama tabel dan kolom database (`phone_logs`, `phones`, `employees`, `violations`, dll) tidak diubah sama sekali demi integritas data operasional.
   - Riwayat berkas migrasi lama tidak diubah.
   - Backing value enum Spatie Permission `UserRole::ADMIN_SPION` dipertahankan nilainya `'admin_spion'` pada basis data, dengan label antarmuka pengguna diubah menjadi `'Administrator SIPANDA'`.
   - Log keputusan lama di `docs/DECISIONS.md` dipertahankan utuh sebagai rekaman sejarah.

### Rincian Pelaksanaan per Butir:
1. **Butir A: Tampilan & UI (Commit `c360690`):**
   - Judul halaman, tab peramban, merek antarmuka, halaman login, header, sidebar, mobile bottom navigation, footer, halaman galat (403, 404, 419, 500, 503), template stiker QR PDF, dan nama berkas ekspor/unduhan diperbarui ke SIPANDA.
   - Nilai default `APP_NAME` di `.env` dan `.env.example` diubah menjadi `SIPANDA`.
   - Aset Vite dibangun ulang dengan `npm run build`.
2. **Butir B: Identitas Teknis & CLI (Commit `e42f55c`):**
   - Dibuat konfigurasi `config/sipanda.php` yang memuat konfigurasi default instansi, kuota HP, prefiks QR, dan retensi cadangan.
   - Tujuh perintah Artisan CLI di `app/Console/Commands/` diperbarui signature utamanya ke `sipanda:*` dengan penambahan `$aliases = ['spion:*']` untuk menjamin kompatibilitas mundur penuh skrip/cron lama.
   - Scheduler di `routes/console.php` diperbarui memanggil perintah `sipanda:*`.
   - `BackupService.php` menghasilkan arsip cadangan `sipanda-backup-*.zip` dan diagnosa `diagnosa-SIPANDA-*.zip`.
   - Model `Setting.php` membaca konfigurasi default fallback dari `config('sipanda.*')`.
3. **Butir C: Pemasang Windows & Deployment (Commit `12ac79d`):**
   - Inno Setup script `spion-setup.iss` dan `sipanda-setup.iss` diperbarui menghasilkan berkas `SIPANDA-Setup-v*.exe`.
   - Windows Service utama didaftarkan sebagai `SIPANDA-Web` (dengan penghentian otomatis `SPION-Web` lama saat upgrade).
   - Task Scheduler didaftarkan sebagai `SIPANDA-Scheduler` dan `SIPANDA-Backup-Harian`.
   - Skrip utilitas desktop: dibuat `ALAMAT-SIPANDA.txt`, `perbaiki-sipanda.ps1` & `.bat`, `kirim-diagnosa.ps1` & `.bat` (menghasilkan arsip `SIPANDA-Diagnosa-*.zip`), dan `pulihkan-backup.ps1` & `.bat`.
   - AppId GUID Inno Setup (`{{E68A91F2-7A1B-4C2E-8A95-46D98C1234AB}}`) dipertahankan agar upgrade dari build beta lama berjalan otomatis tanpa menduplikasi registri sistem.
   - Docker Compose: container `sipanda-app`, port `${SIPANDA_PORT:-${SPION_PORT:-80}}:8000`, volume `sipanda-data` & `sipanda-storage`.
   - Skrip pengujian `deploy/windows/tests/Deployment.Tests.ps1` lulus 100% (35 dari 35 tes lulus).
4. **Butir D: Token QR Dua Prefiks (Commit `d4cce25`):**
   - Token baru yang digenerate oleh `Phone::generateUniqueToken()` otomatis berawalan `SIPANDA-` (dibaca dari `config('sipanda.qr_prefix', 'SIPANDA-')`).
   - Komponen pemindai dan `ScanService` menerima validasi token berawalan `SIPANDA-` maupun token lama berawalan `SPION-` (backward compatibility).
   - Pengujian Pest `tests/Feature/QrTokenPrefixTest.php` dibuat dan lulus 100% (4 tes, 16 assertions).
5. **Butir E, F, G: Dokumentasi & Verifikasi Akhir:**
   - Keputusan arsitektur dicatat pada ADR `D-029` di `docs/DECISIONS.md`.
   - Konvensi diperbarui di `docs/CONVENTIONS.md`.
   - Seluruh rangkaian tes aplikasi `php artisan test` dan tes deployment Windows diverifikasi 100% lulus.

---

## 27. Fitur Notifikasi WhatsApp (Baileys Node.js Sidecar)

- **Status:** 🟢 Selesai (Integrasi Baileys sidecar, migrasi setting DB, dispatch notifikasi ScanService, UI livewire pengaturan + uji kirim, 258 tes lulus)
- **Tanggal:** 2026-11-12

### Latar Belakang & Kebutuhan:
- Integrasi notifikasi otomatis ke grup WhatsApp pengawasan (contoh: grup "Spion Gintung") setiap terjadi pemindaian barcode handphone di pos P2U (Cek In dan Cek Out).
- Menggunakan library **Baileys** (`@whiskeysockets/baileys`) sebagai sidecar service berbasis Node.js yang berkomunikasi secara lokal via HTTP dengan Laravel.

### Rincian Implementasi:
1. **Sidecar Service Node.js (`services/whatsapp/`):**
   - `package.json`: Dependensi `@whiskeysockets/baileys`, `express`, `pino`, `qrcode-terminal`.
   - `server.js`: HTTP server Express (default port 3721) dengan endpoint:
     - `GET /status`: Status koneksi WhatsApp (`disconnected`, `connecting`, `qr_pending`, `connected`).
     - `GET /qr`: Menampilkan QR code di terminal dan mengembalikan string QR.
     - `POST /send`: Mengirim pesan teks ke JID individu (`@s.whatsapp.net`) atau grup (`@g.us`).
     - `POST /logout`: Menghapus sesi autentikasi dan mereset token.
   - `install-wa.bat`: Skrip instalasi otomatis dependensi npm untuk pengguna non-teknis.
   - `start-wa.bat`: Skrip runner untuk menjalankan service di terminal interaktif lengkap dengan tampilan QR code saat login awal.
   - `.gitignore`: Mengabaikan `node_modules/`, `auth_state/`, `.env`, dan berkas `.log`.
2. **Layanan Laravel (`app/Services/WhatsappService.php`):**
   - Format pesan disesuaikan persis dengan format di lapangan (tangkapan layar grup WhatsApp):
     `Status : Cek In, Jam : 08:11:24, Nama : WAWAN GUNAWAN (BIMASWAT), NIP:199706252017121002, HP : IPHONE 16, Jenis : IOS, Warna HITAM, Di Cek Oleh : ERFAN HARFIANSYAH (P2U SATRIA) - PETUGAS JAGA, Tanggal : 2026-07-17`
   - Deteksi jenis sistem operasi cerdas: `IOS` (untuk Apple/iPhone) dan `ANDROID` (lainnya).
   - Penanganan kegagalan koneksi secara *fire-and-forget* (tidak memblokir alur scan jika service WA mati).
3. **Pemicu Pemindaian (`app/Services/ScanService.php`):**
   - Metode `dispatchWhatsappNotification` dipanggil otomatis setelah transaksi pemindaian berhasil dicatat.
4. **Pengaturan & Antarmuka (`Settings.php` & `settings.blade.php`):**
   - Migrasi `database/migrations/2026_11_12_125547_add_whatsapp_settings.php` menambahkan setting: `whatsapp_enabled`, `whatsapp_node_url`, `whatsapp_api_key`, `whatsapp_group_id`, `whatsapp_notify_scan`, `whatsapp_notify_anomaly`.
   - UI Pengaturan Instansi & Sistem dilengkapi seksi konfigurasi WhatsApp, sakelar on/off, URL service, ID grup tujuan, tombol **Cek Status Service**, dan tombol **Kirim Pesan Uji**.
5. **Pengujian Otomatis (`tests/Feature/WhatsappNotificationTest.php`):**
   - 4 tes feature baru menguji: penonaktifan service, format pesan sesuai tangkapan layar, integrasi otomatis `ScanService`, dan pengujian UI Livewire + tombol uji kirim via `Http::fake()`.
   - Seluruh rangkaian tes aplikasi lulus: **258 passed (1,557 assertions)**.

---

## 28. Fitur G1: Jalur B — Pemasangan & Pembaruan dari Branch Release (Git & ZIP)

- **Status:** 🟢 Selesai (Refaktor pustaka PowerShell mandiri, skrip klik-ganda .bat, skrip pembuat branch rilis, arsitektur data-safe, panduan instalasi awam, 44 tes deployment lulus, 258 tes Laravel lulus)
- **Tanggal:** 2026-11-13
- **Branch Aktif:** `sprint-7`

### Latar Belakang & Kebutuhan:
- Membuka metode distribusi sekunder (**Jalur B**) sesuai `docs/BRIEF.md` Bagian 9A.12 selain penginstal visual `.exe` berkas tunggal (Jalur A).
- Memungkinkan staf IT Lapas memasang atau memperbarui SIPANDA langsung dari repositori GitHub private (menggunakan `git clone` / `git fetch`) atau dengan mengunduh arsip ZIP siap jalan tanpa Inno Setup.
- Menjamin tidak ada perbedaan perilaku antara installer `.exe` dan skrip Jalur B melalui refaktor arsitektur berbasis *Single Source of Truth*.

### Rincian Pelaksanaan per Butir:

1. **Refaktor Arsitektur ke Pustaka PowerShell Modular (`deploy/windows/lib/*.ps1`):**
   - Seluruh logika teknis dipindahkan dari Pascal Script Inno Setup ke pustaka mandiri PowerShell:
     - `Common.ps1`: Pencatatan log terformat, pengecekan & penegakan admin, konversi path slash, URL aplikasi, dan pemindai berkas rahasia (`Assert-NoSecretsInPath`).
     - `Prerequisites.ps1`: Deteksi IP LAN, pengecekan & pengalihan port aktif (80 / 8080), verifikasi VC++ Redistributable x64, serta pemeriksa spesifikasi sistem (Mode `--cek`).
     - `Environment.ps1`: Konfigurasi `.env` produksi, template Apache `httpd.conf`, `php.ini`, metadata instalasi, dan penegakan izin sistem berkas (*icacls Least Privilege*).
     - `Database.ps1`: Inisialisasi folder data, backup pra-pembaruan (`Invoke-PreUpgradeBackup`), migrasi database (`Invoke-DatabaseMigration`), seeder produksi, inisialisasi akun super admin, rollback otomatis (`Invoke-Rollback`), dan optimasi cache.
     - `Services.ps1`: Registrasi, kontrol stop/start, dan pencopotan Windows Service Apache `SIPANDA-Web` (di bawah akun aman `NT AUTHORITY\LocalService` dengan pemulihan restart otomatis).
     - `Tasks.ps1`: Pendaftaran tugas terjadwal Task Scheduler `SIPANDA-Scheduler` (tiap menit) dan `SIPANDA-Backup-Harian` (pukul 02:00) menggunakan `LocalService`.
     - `Firewall.ps1`: Penambahan dan penghapusan aturan masuk Windows Firewall untuk port web aplikasi.
     - `Shortcuts.ps1`: Pembuatan berkas petunjuk `ALAMAT-SIPANDA.txt`, pintasan desktop (*Buka SIPANDA*, *Layar Scan*, *Perbaiki SIPANDA*, *Pulihkan SIPANDA*, *Kirim Diagnosa*), dan pembersihan pintasan.
     - `Lifecycle.ps1`: Orkestrator alur `Install-SipandaApp`, `Update-SipandaApp`, dan `Uninstall-SipandaApp` dengan dukungan penuh simulasi/dry-run (`-DryRun`).
     - `Setup-Helper.ps1`: Jembatan penghubung yang dipanggil oleh berkas `.iss` Inno Setup (`-Action PreInstall`, `-Action PostInstall`, `-Action Uninstall`).
   - Berkas Inno Setup (`sipanda-setup.iss` dan `spion-setup.iss`) kini murni menjadi wizard visual ringan tanpa duplikasi logika instalasi.

2. **Skrip Klik-Ganda (.bat & .ps1) di `deploy/windows/`:**
   - Dibuat `pasang.bat`, `perbarui.bat`, `hapus.bat`, `cek.bat` (dan pasangannya `.ps1`).
   - Seluruh berkas `.bat` menggunakan format CRLF (`\r\n`), mengecek hak administrator, dan melakukan elevasi otomatis (`net session` / `Start-Process cmd -Verb RunAs`).
   - Skrip memanggil PowerShell dengan `-ExecutionPolicy Bypass`, berjalan secara idempoten, dan mencatat log terperinci ke `C:\SIPANDA-Data\logs\*.log`.
   - Menangani spasi pada path direktori secara aman.
   - Folder aplikasi default: `C:\SIPANDA`; direktori data operasional default: `C:\SIPANDA-Data`.

3. **Skrip Pembuat Branch Rilis (`deploy/windows/publish-release-branch.ps1`):**
   - Merakit bundel rilis bersih yang identik dengan installer: kode aplikasi Laravel 13, dependensi vendor produksi bersih (`composer install --no-dev --optimize-autoloader`), build assets Vite (`public/build`), Apache 2.4 VS16 Win64, PHP 8.3 ZTS, template konfigurasi, dan skrip klik-ganda.
   - Menghasilkan berkas `RELEASE-INFO.txt` memuat versi (v1.0.0), commit sumber, tanggal pembuatan, ukuran bundel (173.09 MB, 10.209 berkas), dan checksum SHA-256 bundel.
   - Melakukan pemindaian rahasia otomatis (`Assert-NoSecretsInPath`) terhadap berkas `.env`, token, database SQLite, dan private keys sebelum commit.
   - Menggunakan git plumbing (`git add`, `git write-tree`, `git commit-tree`, `git update-ref refs/heads/release`) untuk membuat commit orphan mandiri pada branch lokal `release` tanpa beralih branch aktif (`sprint-7` tetap bersih dan utuh).
   - Mematuhi Aturan 11: Tidak ada perintah `git push` otomatis atau upload tag. Menampilkan petunjuk manual bagi administrator repositori.

4. **Alur Pembaruan In-Place dengan Proteksi Rollback:**
   - Skrip `perbarui.bat` mendeteksi repositori Git (`git fetch --depth 1 origin release` dan `git reset --hard origin/release`) atau instalasi ZIP (menimpa berkas program baru).
   - Tahapan pembaruan:
     1. Buat cadangan pra-pembaruan di `C:\SIPANDA-Data\backups\pre_upgrade_*.sqlite`.
     2. Hentikan layanan web `SIPANDA-Web`.
     3. Selaraskan/perbarui berkas program di `C:\SIPANDA`.
     4. Jalankan migrasi basis data (`artisan migrate --force`).
     5. Jika migrasi gagal: otomatis jalankan **ROLLBACK** mengembalikan database dari cadangan pra-pembaruan dan nyalakan kembali layanan.
     6. Jika migrasi berhasil: jalankan seeder produksi, bersihkan cache (`artisan optimize:clear`), dan nyalakan kembali layanan.
   - Direktori `C:\SIPANDA-Data` berada di luar folder program sehingga tidak pernah tersentuh oleh `git reset --hard`.

5. **Dokumentasi Ramah Awam (`docs/PANDUAN-INSTALASI-GIT.md`):**
   - Panduan lengkap berbahasa awam disertai diagram alur ASCII.
   - Mengulas detail dua varian:
     - **Varian A (Git Clone):** Hak akses repositori, instalasi Git for Windows, login Git Credential Manager, kloning branch release, `pasang.bat`, pembaruan 1-klik `perbarui.bat`, dan penghapusan kredensial Git pasca-pasang (`cmdkey /delete:git:https://github.com`).
     - **Varian B (Download ZIP):** Pengunduhan ZIP dari branch release di GitHub, penanganan wajib `Unblock-File` pada berkas ZIP, ekstraksi ke `C:\SIPANDA`, `pasang.bat`, penanganan peringatan Windows SmartScreen dan Windows Defender, serta tata cara pembaruan via ZIP.

6. **Pengujian Menyeluruh (44 Tes Deployment & 258 Tes Laravel):**
   - `deploy/windows/tests/Deployment.Tests.ps1` diperbarui dengan asersi-asersi baru untuk memvalidasi:
     - Delegasi Inno Setup `.iss` ke `Setup-Helper.ps1` dan bukti tidak ada logika ganda di `.iss`.
     - Sintaks valid seluruh pustaka `deploy/windows/lib/*.ps1` dan skrip Jalur B.
     - Format CRLF dan logika elevasi hak administrator pada seluruh skrip `.bat`.
     - Simulasi dry-run pemasangan (`pasang.ps1 -DryRun`) di folder sementara (exit code 0).
     - Simulasi dry-run pembaruan (`perbarui.ps1 -DryRun`) di folder sementara (exit code 0).
     - Simulasi dry-run pencopotan aman (`hapus.ps1 -DryRun -KeepData`) membuktikan folder data tetap utuh.
     - Pemindai berkas rahasia `Assert-NoSecretsInPath` berhasil mendeteksi dan menolak berkas `.env` dan database terlarang.
   - Hasil pengujian deployment: **44/44 Lulus (0 Gagal)**.
   - Hasil pengujian aplikasi Laravel: **258 passed (1,557 assertions)**.
