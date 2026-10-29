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
| **2** | Master Data Pegawai | ⚪ Belum Dimulai | CRUD Pegawai, unggah foto, import Excel/CSV, seeder 30 dummy |
| **3** | Registrasi HP & Cetak QR | ⚪ Belum Dimulai | Form HP, alur approve/reject/revoke, cetak stiker PDF A4 |
| **4** | **Layar Scan P2U, Log & Deteksi Anomali** | ⚪ Belum Dimulai | Layar scan fullscreen, audio-visual, deteksi anomali, log append-only |
| **5** | Dashboard & Validasi Harian Ka.KPLP | ⚪ Belum Dimulai | Dashboard polling, grafik Chart.js, validasi harian pengunci log |
| **6** | Backup Otomatis, Status Sistem (M10), Audit | ⚪ Belum Dimulai | M10 Diagnosa, backup ZIP terenkripsi, audit trail Spatie |
| **7** | Hardening, UAT & Paket Serah Terima Mandiri | ⚪ Belum Dimulai | Installer final, panduan bergambar, pengujian VM Windows bersih |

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

## 6. Catatan Lingkungan & Perintah Pengujian

- **Sistem Operasi Host:** Windows 10/11 64-bit
- **Inno Setup:** Version 6.7.3 (`ISCC.exe`)
- **PHP:** 8.3.36 (CLI ZTS Visual C++ 2019 x64)
- **Composer:** 2.11.0
- **Node.js:** v24.18.0 / npm: 11.16.0
- **Perintah Pengujian:**
  ```powershell
  # 1. Jalankan pengujian unit dan fitur
  .\vendor\bin\pest

  # 2. Jalankan pemeriksa prasyarat mandiri (mode --cek)
  powershell -ExecutionPolicy Bypass -File deploy\windows\cek-prasyarat.ps1

  # 3. Bangun installer Windows offline
  powershell -ExecutionPolicy Bypass -File deploy\windows\build-installer.ps1
  ```
