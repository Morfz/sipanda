# Pedoman & Konvensi Pengembangan SIPANDA (CONVENTIONS.md)

Dokumen ini menjadi acuan tunggal untuk seluruh konvensi kode, arsitektur folder, tata nama (*naming conventions*), antarmuka pengguna, serta aturan bisnis yang wajib dipatuhi oleh seluruh agen pembuat (Lead Developer) dan peninjau (Reviewer).

> **Catatan Rebranding (Perubahan N1 / 12 November 2026):**
> Nama merek aplikasi resmi diubah dari SPION menjadi **SIPANDA** (Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin).
> Sesuai Aturan E: Nama tabel dan kolom database tetap dipertahankan (`phone_logs`, `violations`, dll), backing value enum `UserRole::ADMIN_SPION` tetap `'admin_spion'` untuk menjaga integritas data dan migrasi. Token QR mendukung dua prefiks: `SIPANDA-` (baru) dan `SPION-` (mundur).

---

## 1. Aturan Kerja & Filosofi Kode

1. **Satu Sprint Per Sesi:** Kerjakan hanya sprint yang diinstruksikan oleh Project Manager (Claude). Dilarang melompat atau mengerjakan sprint berikutnya mendahului instruksi.
2. **Kode Lengkap & Bersih:** Dilarang menggunakan placeholder, potongan semu, komentar `// TODO`, atau simbol elipsis `...`. Kode harus utuh, fungsional, dan siap pakai.
3. **Penyajian Kode:** Setiap file yang dibuat atau dimodifikasi harus diawali dengan **path lengkap** yang jelas.
4. **Bahasa:**
   - **Antarmuka Pengguna (UI), Pesan Flash, & Notifikasi:** Wajib menggunakan **Bahasa Indonesia** formal, lugas, dan ramah pengguna awam.
   - **Kode, Variabel, Fungsi, Database, & Commit Git:** Wajib menggunakan **Bahasa Inggris** sesuai konvensi standar Laravel.
5. **Keamanan & Privasi Data:**
   - Patuhi UU PDP No. 27/2022: Hanya kumpulkan data yang benar-benar esensial untuk pengawasan administratif. Dilarang membuat fitur pelacakan GPS, pembacaan galeri, pesan, atau log panggilan.
   - Jangan pernah menaruh *hardcoded* kredensial, URL lokal, path direktori absolut mesin pengembang, atau kunci rahasia ke dalam basis kode. Gunakan variabel lingkungan `.env`.
   - Hanya gunakan **data dummy** selama proses pengembangan dan pengujian.
6. **Desain untuk Pengguna Non-Teknis:**
   - Seluruh proses instalasi, perbaikan, pencadangan, dan pemulihan harus dapat berjalan otomatis melalui skrip instalasi (.exe) dan panduan berbahasa awam tanpa memerlukan akses terminal manual oleh pegawai Lapas.

---

## 2. Arsitektur & Struktur Folder Proyek

Mengikuti struktur standar Laravel 13 dengan pengelompokan komponen Livewire, Enums, dan Service Classes:

```text
spion/
├── app/
│   ├── Enums/                     # Enum PHP 8.3 untuk status & tipe domain
│   │   ├── AnomalyType.php        # UNKNOWN_QR, INACTIVE_PHONE, DOUBLE_SCAN, STILL_INSIDE, OVER_LIMIT, MANUAL_FLAG
│   │   ├── Direction.php          # IN, OUT
│   │   ├── InspectionResult.php   # OK, FLAGGED
│   │   ├── PhoneStatus.php        # PENDING, APPROVED, REJECTED, REVOKED
│   │   ├── UserRole.php           # SUPER_ADMIN, ADMIN_SPION, PETUGAS_P2U, VALIDATOR, PIMPINAN, PEGAWAI
│   │   └── ValidationStatus.php   # PENDING, VALIDATED, REJECTED
│   ├── Http/
│   │   ├── Controllers/           # Controller standar (Auth, Export/Download file)
│   │   └── Middleware/            # Role & permission middleware
│   ├── Livewire/                  # Komponen Livewire 3
│   │   ├── Auth/                  # Login, Profile
│   │   ├── Dashboard/             # Monitoring Dashboard
│   │   ├── Employees/             # CRUD Pegawai & Impor
│   │   ├── Phones/                # Registrasi HP & Cetak QR
│   │   ├── Scan/                  # Layar Scan Utama P2U
│   │   ├── Logs/                  # Riwayat Scan & Deteksi Anomali
│   │   ├── Validations/           # Validasi Harian Ka.KPLP
│   │   └── System/                # Status Sistem & Diagnosa (M10)
│   ├── Models/                    # Eloquent Models (netral database)
│   │   ├── User.php
│   │   ├── Employee.php
│   │   ├── Phone.php
│   │   ├── PhoneLog.php
│   │   ├── DailyValidation.php
│   │   ├── Violation.php
│   │   └── Setting.php
│   └── Services/                  # Logika bisnis terisolasi
│       ├── ScanService.php        # Validasi scan, penentuan arah, double-scan check
│       ├── AnomalyService.php     # Evaluasi & pencatatan anomali
│       ├── QrCodeService.php      # Pembuatan token & rendering QR Code
│       └── SystemHealthService.php# Cek disk, database WAL, backup status
├── database/
│   ├── migrations/                # Migrasi skema database netral
│   ├── seeders/                   # Seeder akun demo per role & data dummy
│   └── factories/                 # Model factories untuk testing
├── deploy/
│   ├── docker/                    # Jalur D (Cadangan): docker-compose & Dockerfile
│   └── windows/                   # Jalur I (Utama): Skrip Inno Setup (.iss), installer helper, service runner
├── docs/                          # Dokumentasi & memori proyek
│   ├── BRIEF.md                   # Sumber kebenaran proyek
│   ├── CONVENTIONS.md             # Pedoman kode & arsitektur (dokumen ini)
│   ├── DECISIONS.md               # Log keputusan arsitektur (ADR)
│   └── PROGRESS.md                # Pelacak progres sprint & acceptance criteria
├── resources/
│   └── views/                     # Blade templates & Livewire views
├── routes/
│   ├── web.php                    # Web routes terproteksi middleware role
│   └── console.php                # Jadwal scheduler harian (Laravel 13)
└── tests/                         # Pengujian otomatis Pest / PHPUnit
    ├── Feature/                   # Pengujian logika scan, auth, role, export/import
    └── Unit/                      # Pengujian unit service & aturan bisnis
```

---

## 3. Konvensi Database & Model

1. **Netralitas Database (Database Agnostic):**
   - Dilarang keras menulis raw SQL yang spesifik vendor tertentu (misal sintaks khusus MySQL).
   - Selalu gunakan Laravel Schema Builder, Eloquent ORM, atau Query Builder standar.
   - Kolom boolean harus kompatibel dengan SQLite (integer 0/1) dan MySQL (tinyint).
2. **Kaidah Mutabilitas Data:**
   - `employees`, `phones`, & `users`: Wajib mendukung **Soft Deletes** (`SoftDeletes` trait) agar riwayat tidak putus. Pengguna tanpa riwayat dapat dihapus permanen, sedangkan pengguna dengan riwayat diarsipkan secara aman (D-023).
   - `phone_logs`: **Bersifat Append-Only & Immutable**. Tidak boleh ada fitur update atau delete baik di antarmuka maupun route/controller untuk menjaga integritas barang bukti audit.
   - `activity_log`: Dikelola otomatis oleh `spatie/laravel-activitylog` untuk memantau perubahan data master, persetujuan, dan validasi.
3. **Konkurensi SQLite:**
   - SQLite wajib dikonfigurasi pada mode **WAL (Write-Ahead Logging)** dengan opsi timeout:
     ```php
     'options' => [
         PDO::ATTR_TIMEOUT => 60,
     ],
     ```
   - Jalankan `PRAGMA journal_mode=WAL;` dan `PRAGMA synchronous=NORMAL;` pada boot database.

---

## 4. Konvensi Antarmuka & Layar Scan P2U

1. **Pola Layar Scan P2U (Modul M4):**
   - Mode layar penuh (*fullscreen*) dengan teks berukuran besar dan kontras tinggi.
   - Menggunakan elemen `<input>` tunggal yang **selalu autofocus** (didukung script Alpine.js untuk mengembalikan fokus otomatis dalam 100ms pasca scan).
   - Tidak memerlukan driver/SDK khusus (memanfaatkan emulasi keyboard HID dari scanner USB).
   - Menyediakan fitur cadangan (*fallback*) berupa pencarian manual pegawai (NIP/Nama) bila stiker QR rusak atau kotor.
2. **Respons Visual & Audio:**
   - **Sukses:** Latar belakang hijau terang, informasi foto pegawai, nama, NIP, unit, merek/model HP, dan arah (`MASUK` atau `KELUAR`). Disertai suara konfirmasi positif (beep nada tinggi).
   - **Gagal/Anomali:** Latar belakang merah terang, pesan kesalahan jelas (misal: "QR Tidak Dikenal", "HP Belum Disetujui", "Scan Ganda Terdeteksi"). Disertai suara peringatan (buzzer nada rendah).
   - Hasil scan tertahan di layar minimal 2–3 detik sebelum otomatis siap menerima scan berikutnya.
   - Menampilkan tabel mini berisi **10 pemindaian terakhir**.

---

## 5. Konvensi Logika Bisnis & Deteksi Anomali

1. **Arah Otomatis:**
   - Jika `phones.current_location == 'outside'`, arah scan berikutnya otomatis `IN`.
   - Jika `phones.current_location == 'inside'`, arah scan berikutnya otomatis `OUT`.
2. **Pencegahan Scan Ganda (Double Scan):**
   - Pemindaian pada token yang sama dalam selang waktu `< 10 detik` ditolak otomatis sebagai `DOUBLE_SCAN` tanpa mencatat perubahan arah lokasi.
3. **Penanganan Token QR:**
   - Token QR berupa string acak unik aman (UUID v4 atau ULID bertaraf kriptografis, contoh format: `SPION-01J...`).
   - Token **tidak boleh** memuat data pribadi pegawai secara langsung.
   - Token lama wajib dibatalkan saat dilakukan pencetakan ulang atau penggantian perangkat.
4. **Validasi Harian Ka.KPLP:**
   - Saat status tanggal divalidasi (`VALIDATED`) oleh Ka.KPLP, seluruh log pada tanggal tersebut dikunci.

---

## 6. Konvensi Pengujian (Testing)

1. Semua skenario aturan bisnis pemindaian (Bagian 5 BRIEF) wajib diuji melalui Feature Tests otomatis.
2. Setiap pengujian endpoint harus memverifikasi bahwa otorisasi peran (*role-based access*) berfungsi dengan benar (menghasilkan status HTTP 403 bagi peran yang tidak berwenang).
3. Pengujian impor data Excel wajib mencakup uji validasi format kolom, duplikasi NIP, dan penanganan baris gagal.

---

## 7. Konvensi Batasan Akun Pengguna & Entitas Pegawai (MVP SPION)

1. **Pemisahan Entitas:** Pegawai Lapas merupakan entitas **DATA** murni pada tabel `employees`, bukan akun pengguna (`users`).
2. **5 Peran Akun MVP:** Sistem hanya mengizinkan akun login untuk 5 peran pengawasan fungsional: `super_admin`, `admin_spion`, `petugas_p2u`, `validator`, dan `pimpinan`.
3. **Role `pegawai` Dicadangkan untuk Fase 2:** Baris role `pegawai` pada tabel `roles` tetap dipertahankan untuk kesiapan Fase 2 (Portal Mandiri Pegawai). Pada fase MVP ini:
   - Dilarang membuat akun ber-role `pegawai` di seeder maupun factory.
   - Peran `pegawai` dihilangkan dari antarmuka Kelola Pengguna (`users.create`, `users.edit`, dan filter `users.index`).
   - Server wajib menolak (HTTP 422) setiap permintaan pembuatan atau pengubahan akun dengan peran `pegawai`.
   - Akun yang kebetulan memiliki peran `pegawai` diblokir total: ditolak saat autentikasi login dan ditolak HTTP 403 Forbidden pada seluruh rute melalui middleware `EnsureNotPegawai`.
4. **Isolasi Operasional:** Pembuatan, pembaruan, maupun pengimporan data pada tabel `employees` dan pendaftaran perangkat pada tabel `phones` tidak pernah dan tidak boleh memicu pembuatan entitas `User`.

---

## 8. Konvensi Penghapusan & Pengarsipan Akun Pengguna (Perbaikan R2 & D-023)

1. **Penggantian Aturan Akun:** Aturan lama *"akun tidak pernah dihapus"* telah digantikan oleh kebijakan *smart deletion* (D-023):
   - Akun tanpa riwayat transaksi operasional dihapus permanen (`forceDelete`).
   - Akun dengan riwayat operasional (`phone_logs.scanned_by`, `daily_validations.validated_by`, `phones.approved_by`, `violations.handled_by`, `activity_log.causer_id`) wajib diarsipkan (`soft delete` + `is_active = false`).
2. **Matriks Otorisasi Penghapusan (UserPolicy):**
   - Menghapus akun sendiri: DILARANG KERAS (HTTP 403).
   - Menghapus `super_admin` aktif terakhir: DILARANG KERAS (HTTP 403).
   - `super_admin`: Berwenang menghapus semua peran lain (dan sesama super_admin bila masih ada super admin aktif lainnya).
   - `admin_spion`: Hanya berwenang menghapus `petugas_p2u`, `validator`, dan `pimpinan`. DILARANG menghapus `super_admin` maupun sesama `admin_spion` (HTTP 403).
3. **Verifikasi Kata Sandi & Terminasi Sesi:**
   - Aksi penghapusan wajib menyertakan validasi kata sandi pelaku (`current_password`).
   - Seluruh sesi login akun target pada tabel `sessions` wajib langsung dihapus saat akun dihapus atau diarsipkan.
4. **Pencadangan Username & NIP:**
   - Username, NIP, dan Email dari akun terarsip tetap dicadangkan dan tidak boleh dipakai ulang oleh akun baru maupun akun yang diedit.
   - Penolakan harus menghasilkan pesan galat yang jelas: `"Username/NIP/Email ini telah dicadangkan oleh akun yang diarsipkan dan tidak dapat digunakan kembali."`
5. **Relasi Log Aman Soft Delete:**
   - Seluruh relasi pemindai, validator, approver, dan handler wajib memakai `->withTrashed()`.
   - Tampilan nama petugas terarsip wajib diberi label aman `(diarsipkan)` tanpa memicu galat `null`.

---

## 9. Konvensi Keamanan, Performa Kueri, & Privasi Data (Perbaikan R5 & D-027)

1. **Otorisasi Ganda & Sumber Kebenaran Tunggal (T-01):**
   - Wewenang sistem didefinisikan sebagai Gates terpusat pada `AppServiceProvider` (`manage-employees`, `manage-phones`, `perform-scan`, `validate-daily`, `view-logs`, `view-reports`, `manage-system`, `manage-system-settings`, `view-audit-log`, `trigger-backup`, `manage-users`).
   - Setiap rute wajib dilindungi middleware `can:<gate-name>`.
   - Di DALAM komponen Livewire, setiap metode `mount()` dan awal setiap aksi publik yang memutasi data wajib memanggil `Gate::authorize('<gate-name>')`. Dilarang mengandalkan proteksi rute semata.
2. **Penyimpanan Foto Pegawai Terisolasi (UU PDP):**
   - Berkas foto pegawai dilarang keras disimpan pada direktori publik atau disk yang dapat diakses publik (`public`).
   - Seluruh foto disimpan pada disk `'private'` (`storage/app/private`, dengan `'serve' => false`) dan disajikan secara terkontrol melalui rute terotorisasi `GET /employees/{employee}/photo` menggunakan `Storage::disk('private')->response()`.
   - Pemasang Inno Setup tidak boleh lagi membuat symlink `storage:link`.
3. **Pencegahan Injeksi Formula Excel (T-04):**
   - Seluruh kelas ekspor spreadsheet (`Maatwebsite\Excel`) wajib mengimplementasikan `WithCustomValueBinder` menggunakan `ExplicitStringValueBinder`.
   - Nilai sel teks bertipe string wajib diikat secara eksplisit sebagai `DataType::TYPE_STRING` tanpa menambahkan karakter visual tanda kutip tunggal (`'`).
4. **Optimasi Performa Kueri & Agregasi SQL (T-07, T-11):**
   - Tabel berskala besar (`phone_logs`) dilarang dihidrasi sebagai koleksi model Eloquent ke dalam memori PHP untuk kebutuhan analitik dashboard atau verifikasi rentang tanggal.
   - Kolom turunan terindeks `scanned_date` (string `Y-m-d`) dan `scanned_hour` (integer `0-23`) wajib diisi otomatis saat insert dalam zona waktu `Asia/Jakarta`.
   - Perhitungan metrik dan tren wajib menggunakan ANSI SQL murni (`COUNT(*) GROUP BY`) dengan indeks komposit.
   - Metrik dan data grafik dashboard wajib dibungkus `Cache::remember` minimal 30 detik. Target respons dashboard wajib < 500 ms pada 100.000 rekaman log.
5. **Penyamaran Data Barang Bukti pada Log Aktivitas (T-06):**
   - Token fisik perangkat (`qr_token`) dilarang dicatat secara utuh pada `activity_log.properties` maupun deskripsi kejadian.
   - Deskripsi log hanya boleh menampilkan 10 karakter pertama diikuti tanda bintang `****` (contoh: `SPION-2026****`).
6. **Masa Aktif Sesi & Penanganan Kedaluwarsa di Pos P2U:**
   - Masa aktif sesi (`SESSION_LIFETIME`) ditetapkan 720 menit (12 jam, setara 1 shift jaga).
   - Antarmuka layar scan wajib memasang hook event Livewire untuk mendeteksi status 419/401/403 dan segera menampilkan overlay layar penuh *"Sesi berakhir, silakan masuk kembali"* dengan tautan login untuk mencegah pemindaian hampa tanpa rekaman.

---

## 10. Standar Keamanan Runtime & Deployment Offline Windows (Perbaikan R6 & D-028)

1. **Akun Layanan Berhak Minimum (Least Privilege Service Account):**
   - Layanan Windows Service `SPION-Web` (Apache 2.4) dan tugas terjadwal Task Scheduler (`SPION-Scheduler` dan `SPION-Backup-Harian`) dilarang keras dijalankan di bawah akun `NT AUTHORITY\SYSTEM`.
   - Seluruh proses latar belakang wajib menggunakan akun berhak minimum yang seragam: **`NT AUTHORITY\LocalService`**.
   - Hak akses sistem berkas (ACL) ditegakkan via `icacls.exe`:
     - Folder Aplikasi (`{app}`): Hanya diberikan izin `ReadAndExecute` (`RX`) untuk `LocalService`.
     - Folder Data (`{data}`): Diberikan izin ubah `Modify` (`M`) untuk `LocalService`, serta hak penuh `Administrators:F` dan `SYSTEM:F`.
   - Penyeragaman akun menjamin kepemilikan berkas basis data SQLite (`database.sqlite`, `-wal`, `-shm`) konsisten dan bebas benturan hak tulis antara Apache dan Task Scheduler.

2. **Verifikasi Integritas Rantai Pasok Biner Vendor (Supply Chain Integrity):**
   - Seluruh biner pihak ketiga yang dibundel ke installer offline (Apache Lounge HTTP Server, PHP Runtime ZTS, VC++ Redistributable) wajib didokumentasikan di `docs/BUILD.md` beserta nilai hash SHA-256 resmi.
   - Skrip perakitan `build-installer.ps1` wajib memvalidasi hash SHA-256 biner vendor sebelum ekstraksi dan wajib memutus proses build (`throw`) seketika jika ditemukan perbedaan hash.

3. **Pengerasan Konfigurasi Apache & PHP Produksi:**
   - Berkas `httpd.conf.template` wajib mengonfigurasi `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`, `Options -Indexes`, `ServerName localhost`, serta menonaktifkan modul yang tidak diperlukan (`mod_autoindex`, `mod_asis`, dll).
   - Berkas sensitif (`.env`, `*.sqlite`, `*.log`, `vendor`, `storage`, `database`) wajib diblokir aksesnya secara eksplisit dengan aturan `Require all denied`.
   - Berkas `php.ini-production` wajib mengonfigurasi `expose_php = Off`, `display_errors = Off`, `opcache.enable_cli = 0`, dan `opcache.validate_timestamps = 0`.

4. **Alur Pembaruan Sistem (In-Place Upgrade):**
   - Pembaruan sistem wajib mengikuti urutan: (1) `net stop SPION-Web`, (2) penimpaan berkas program baru, (3) `php artisan migrate --force`, (4) `php artisan optimize:clear`, (5) `net start SPION-Web`.
   - Urutan ini menjamin bytecode OPcache lawas dibersihkan dari memori dan seluruh data pengawasan SQLite tetap utuh 100%.

5. **Sanitasi Kredensial & Audit Lingkungan VM:**
   - Skrip diagnosa, pemeliharaan, dan audit mandiri (`verifikasi-vm.ps1`) dilarang mencetak kata sandi atau mencetak isi berkas `.env` secara utuh.
   - Penentuan versi Windows wajib didasarkan pada nomor build sistem (`build >= 22000` adalah Windows 11).

---

## 11. Konvensi Frontend Alpine.js & Penanganan Pemindaian Pos P2U (Perbaikan Bug B1)

1. **Pencegahan Inisialisasi Alpine Ganda:**
   - Livewire 3 telah membundel dan mengelola siklus hidup Alpine.js secara otomatis.
   - `resources/js/app.js` dilarang mengimpor `alpinejs` secara manual (`import Alpine from 'alpinejs'`), dilarang menetapkan `window.Alpine = Alpine;`, dan dilarang memanggil `Alpine.start()`.
   - Seluruh plugin dan komponen Alpine didaftarkan melalui listener `document.addEventListener('alpine:init', ...)`.
2. **Reaktivitas Layar Scan & Auto-Submit Barcode:**
   - Layar scan Pos P2U tidak boleh diam/beku (*silent freeze*) pada kondisi apapun.
   - Pengiriman otomatis barcode dipicu seketika jika input cocok dengan regex token resmi SPION (`/^SPION-[A-Za-z0-9]{16}$/` = 22 karakter), ATAU melalui jeda diam (debounce) 150 ms tanpa ketikan baru.
   - Penekanan tombol `Enter` manual tetap didukung.
   - Proteksi *double submission* wajib ditegakkan dengan flag internal (`isSubmitting`) dan pembersihan timer debounce.
   - Setiap kondisi (sukses, anomali UNKNOWN_QR, INACTIVE_PHONE, DOUBLE_SCAN, OVER_LIMIT, tanggal terkunci, ditolak otorisasi 403, galat server 5xx, atau sesi habis 419) wajib menampilkan panel visual berbahasa Indonesia dengan warna tegas (hijau/kuning/merah).
3. **Integritas Tabel 10 Pemindaian Terakhir:**
   - Tabel "10 Pemindaian Terakhir" di Pos P2U hanya memuat pemindaian nyata yang dilakukan oleh petugas (`whereNotNull('scanned_by')`).
   - Anomali otomatis sistem (seperti `STILL_INSIDE` pada penutupan operasional pukul 23:59) difilter keluar dari tabel pemantauan layar scan P2U agar tidak mengaburkan lalu lintas riil petugas di pos jaga.
4. **Validasi Penguncian Hari Operasional:**
   - Jika suatu tanggal operasional telah berstatus `VALIDATED` oleh Ka.KPLP, proses pemindaian pada tanggal tersebut ditolak dengan pesan informatif berbahasa Indonesia bahwa data hari tersebut telah divalidasi dan dikunci.
5. **Ketiadaan Aturan Hari Libur / Akhir Pekan:**
   - Pos Pintu Utama (P2U) Lapas beroperasi 24/7 sepanjang tahun.
   - Dilarang menambahkan aturan pemblokiran hari libur atau akhir pekan (`isSunday`, `isWeekend`, `dayOfWeek`, `holiday`, `libur`) pada logika pemindaian. Pemindaian pada hari Minggu tetap sah dan berjalan normal.

---

## 12. Konvensi Antarmuka Mobile & Bilah Navigasi Bawah (M1-mobile)

1. **Sumber Tunggal Definisi Menu (`App\Services\NavigationService`):**
   - Seluruh item navigasi, hak akses Gate/Policy, label, dan ikon didefinisikan terpusat pada satu sumber kebenaran tunggal (`NavigationService::allMenuItems()`).
   - Dilarang menduplikasi daftar role atau pengondisian `@hasanyrole` yang terpisah antara sidebar desktop dan bilah bawah mobile.
2. **Breakpoint Responsif:**
   - Di bawah `md` (< 768px): Sidebar kiri disembunyikan sepenuhnya (`hidden md:flex`), antarmuka beralih ke bilah navigasi bawah tetap (*fixed bottom navigation bar*).
   - Mulai `md` (>= 768px): Bilah navigasi bawah disembunyikan (`md:hidden`), sidebar desktop tampil penuh seperti biasa (`md:flex md:w-72`).
3. **Spesifikasi Bilah Bawah & Palet Warna:**
   - Maksimal 5 slot pada bilah bawah: 4 slot menu utama sesuai peran fungsional pengguna + 1 slot tombol "Lainnya".
   - Susunan slot utama per role:
     - `super_admin`: Dashboard, Scan, Pengguna, Status Sistem
     - `admin_spion`: Dashboard, Scan, Pegawai, Registrasi HP
     - `petugas_p2u`: Scan, Riwayat, Profil (3 slot utama + 1 slot Lainnya)
     - `validator`: Dashboard, Validasi, Log, Laporan
     - `pimpinan`: Dashboard, Laporan, Log, Profil
   - Target sentuh minimal: `44x44 px` (`min-h-[44px] min-w-[44px]`), teks minimal `11px` (`text-[11px] font-semibold`).
   - Status aktif: Teks & ikon Biru Tua `#002060` (`text-[#002060]`), garis aksen atas Emas `#F8A800` (`bg-[#F8A800]`), atribut `aria-current="page"`.
   - Status inaktif: Teks `text-slate-500`.
4. **Panel Slide-Up "Lainnya":**
   - Menggunakan Alpine.js bawaan Livewire (`x-data="{ moreOpen: false }"`), ditutup dengan klik di luar panel (backdrop) atau tombol Tutup.
   - Memuat sisa menu terotorisasi, Profil Saya, dan tombol Keluar (Logout).
5. **Ruang Aman & Viewport:**
   - Meta viewport: `width=device-width, initial-scale=1, viewport-fit=cover`.
   - Padding bawah kontainer konten memperhitungkan tinggi bilah dan `env(safe-area-inset-bottom)` agar konten tidak tertutup.
6. **Integritas Kompilasi Tailwind & Larangan Kelas Dinamis (M1-mobile-fix):**
   - Dilarang keras menyusun nama kelas Tailwind secara dinamis lewat interpolasi atau pemotongan string (misal `class="bg-{{ $color }}"` atau `text-{{ $size }}`). Selalu tuliskan nama kelas literal secara utuh (misal `class="{{ $condition ? 'bg-blue-600' : 'bg-transparent' }}"`).
   - Seluruh direktori yang memuat kelas CSS (termasuk `app/Livewire/**/*.php` dan `app/Services/**/*.php`) wajib terdaftar pada array `content` di `tailwind.config.js`.
   - Kelas breakpoint responsif krusial (`md:hidden`, `md:flex`, `grid-cols-5`, `inset-x-0`, `min-h-[56px]`, `pb-[calc(4.5rem+env(safe-area-inset-bottom))]`, `md:pb-0`) dimasukkan ke daftar `safelist` pada `tailwind.config.js` untuk menjamin ketersediaannya pada hasil build Vite.
   - Setiap perubahan antarmuka atau penambahan kelas utilitas Tailwind wajib diikuti kompilasi aset produksi (`npm run build`) dan diverifikasi keberadaan kelasnya pada berkas CSS terkompilasi (`public/build/assets/*.css`).

---

## 13. Arsitektur Grafik Dashboard: Pulau JavaScript Terisolasi (Decoupled JS Islands) & Non-Reaktif

1. **Grafik sebagai Pulau JS Mandiri (Decoupled JavaScript Island):**
   - Komponen grafik Chart.js diisolasi sepenuhnya dari siklus hidup Livewire.
   - Wadah grafik dibungkus `wire:ignore` dengan `wire:key` tetap (contoh: `wire:key="spion-dashboard-charts-island"`).
   - Tag `x-data` wajib bersifat statis murni tanpa penyisipan dataset besar di atribut (hanya `x-data="spionDashboardCharts()"`).
2. **Penyajian Data lewat Rute JSON Berotorisasi:**
   - Seluruh data grafik dikirimkan melalui rute JSON terdedikasi `GET /dashboard/charts-data` (nama `dashboard.charts.data`), dilindungi middleware `auth` dan otorisasi peran dashboard yang sama (menolak role pegawai 403, tamu 302).
   - Menggunakan agregasi SQL teroptimasi (ANSI GROUP BY) dengan waktu cache 30 detik (`Cache::remember('dashboard.charts_data', 30, ...)`).
   - Struktur respons standar: `{trend: {labels, masuk, keluar}, units: {labels, values}, hours: {labels, values}, generated_at}` dalam zona waktu `Asia/Jakarta`.
3. **Instance Chart.js Non-Reaktif (Anti-Proxy Pattern):**
   - Instance objek Chart.js **dilarang keras disimpan pada `this` di dalam objek Alpine** karena sistem reaktivitas Alpine akan membungkus Chart.js dengan ES6 Proxy, merusak method internal, perhitungan busur doughnut, dan loop animasi Chart.js.
   - Instance Chart.js wajib disimpan dalam variabel closure tingkat fungsi pabrik (non-reaktif) atau dibungkus `Alpine.raw()`.
   - Sebelum instansiasi baru, panggil `Chart.getChart(canvas)?.destroy()` secara defensif.
   - Pembaruan berkala tiap 30 detik memanggil `fetch('/dashboard/charts-data')`, lalu memperbarui `chart.data` secara in-place via `chart.update('none')`.
   - Seluruh timer interval dan instance grafik wajib dibersihkan pada metode `destroy()`.
4. **Penanganan 3 Keadaan Layar (UI States):**
   - **Memuat (*Loading*):** Kerangka visual (*skeleton loader*) dengan animasi pulse.
   - **Data Kosong (*Empty State*):** Ditampilkan teks jelas `"Belum ada data untuk periode ini"`. Kanvas kosong tanpa pesan dilarang keras.
   - **Gagal Memuat (*Error State*):** Ditampilkan pesan `"Data grafik gagal dimuat. Coba lagi."` disertai tombol coba lagi.
5. **Independensi Tombol Kontrol:**
   - Tombol Jeda/Lanjut Polling dan siklus polling Livewire hanya memengaruhi kartu metrik KPI dan tabel aktivitas; pulau grafik berjalan mandiri tanpa terpengaruh.

---

## 14. Otorisasi dan Siklus Hidup Penanganan Anomali (Tindak Lanjut & Buka Kembali)

1. **Otorisasi di Tingkat Server (Defense in Depth):**
   - Hak tindak lanjut kasus anomali (`handle-anomaly`) hanya diberikan kepada `validator` (Ka.KPLP), `admin_spion`, dan `super_admin`. Peran `petugas_p2u` dan `pimpinan` hanya berhak melihat (read-only).
   - Hak buka kembali kasus anomali (`reopen-anomaly`) hanya diberikan kepada `validator` (Ka.KPLP) dan `super_admin`. `admin_spion` dilarang membuka kembali kasus yang telah ditutup.
   - Otorisasi wajib ditegakkan di dalam aksi server (`Gate::authorize()`) pada level method Livewire dan controller, bukan sekadar menyembunyikan tombol di Blade. Permintaan tidak berhak wajib ditolak dengan HTTP 403 Forbidden, termasuk pada endpoint `POST /livewire/update`.
2. **Validasi dan Integritas Catatan:**
   - Tindak lanjut dan pembukaan kembali kasus anomali wajib menyertakan catatan tertulis minimal 10 karakter. Tanpa catatan atau kurang dari 10 karakter ditolak dengan pesan kesalahan bahasa Indonesia yang jelas.
   - Riwayat pemindaian (`phone_logs`) bersifat permanen dan *append-only*; aksi tindak lanjut tidak mengubah rekaman scan. Perubahan status dicatat pada tabel `violations` (`status`, `handled_by`, `handled_at`, `handled_note`).
3. **Idempotensi Tindak Lanjut:**
   - Aksi tindak lanjut kasus ganda pada kasus yang sama bersifat idempoten; jika suatu kasus sudah berstatus `handled`, panggilan susulan tidak boleh menimpa identitas petugas penindak lanjut pertama atau timestamp awal.
4. **Audit Trail (Activity Log):**
   - Setiap aksi penanganan (`handle`) dan pembukaan kembali (`reopen`) wajib dicatat ke Spatie Activity Log (`activity('violations')`), memuat identitas pelaku (`causedBy`), target kasus (`performedOn`), dan properti catatan.
5. **Sinkronisasi Angka Metrik Kasus Terbuka:**
   - Label jumlah kasus terbuka pada header daftar anomali wajib selalu bersumber tunggal dan sinkron dengan kartu KPI 'Anomali Terbuka' (`$metrics['open_anomalies_count']`). Bila daftar dibatasi (misal 5 teratas), gunakan format transparan `X dari Y kasus terbuka` disertai tautan menuju seluruh rekaman anomali di Log & Anomali.






---

## 15. Konvensi Deployment & Distribusi Windows (Jalur B: Branch Release Git & ZIP)

1. **Pustaka PowerShell Modular sebagai Sumber Kebenaran Tunggal (*Single Source of Truth*):**
   - Seluruh logika instalasi, pembaruan (*in-place upgrade* dengan backup pra-pembaruan & rollback otomatis), pencopotan aman (*data-safe uninstall*), registrasi Windows Service Apache, tugas terjadwal (Task Scheduler), konfigurasi Windows Firewall, penegakan hak akses direktori (*icacls Least Privilege*), dan pembuatan pintasan desktop wajib berada di `deploy/windows/lib/*.ps1`.
   - Berkas Inno Setup (`sipanda-setup.iss` dan `spion-setup.iss`) murni bertindak sebagai wizard visual (.exe) yang mendelegasikan eksekusi langsung ke `Setup-Helper.ps1` via `powershell.exe -NoProfile -ExecutionPolicy Bypass -File ...`. Dilarang menduplikasi logika instalasi di skrip Pascal Inno Setup.
2. **Pemisahan Folder Aplikasi dan Folder Data (*Data-Safe Architecture*):**
   - Direktori aplikasi program bawaan: `C:\SIPANDA` (dapat ditimpa atau di-reset kapan saja saat upgrade).
   - Direktori data operasional bawaan: `C:\SIPANDA-Data` (memuat `database\`, `backups\`, `logs\`, dan `storage\`).
   - Berkas data operasional **dilarang keras** diletakkan di dalam direktori aplikasi. Perintah `git fetch` dan `git reset --hard` pada pembaruan Jalur B tidak boleh menyentuh direktori `C:\SIPANDA-Data`.
3. **Standar Skrip Klik-Ganda (.bat):**
   - Skrip batch (`pasang.bat`, `perbarui.bat`, `hapus.bat`, `cek.bat`) wajib menggunakan baris pemisah CRLF (`\r\n`), memeriksa hak akses administrator, dan melakukan elevasi otomatis (`net session` / `Start-Process cmd -Verb RunAs`).
   - Seluruh pemanggilan PowerShell wajib menggunakan parameter `-ExecutionPolicy Bypass`.
   - Skrip wajib mendukung direktori instalasi yang memiliki spasi (`"C:\Program Files\SIPANDA"`).
   - Seluruh eksekusi skrip wajib mencatat log aktivitas ke `C:\SIPANDA-Data\logs\*.log` dan menampilkan pesan galat berbahasa awam bila terjadi kegagalan.
4. **Pencegahan Kebocoran Rahasia pada Bundel Distribusi (*Secret Scanning Guard*):**
   - Setiap bundel rilis wajib melalui pemindaian otomatis `Assert-NoSecretsInPath` sebelum commit rilis dibuat.
   - Bundel distribusi dilarang memuat berkas `.env` aktif (hanya `.env.example`), token/kunci API aktif, berkas database SQLite terisi (`.sqlite`, `.db`), kunci privat (`.pem`, `.key`, `id_rsa`), maupun paket pengujian dev (`phpunit`, `pest`, `mockery`).
5. **Protokol Penerbitan Branch Release (Aturan 11):**
   - Skrip `publish-release-branch.ps1` membuat commit orphan mandiri pada branch lokal `release` menggunakan git plumbing (`git write-tree`, `git commit-tree`, `git update-ref refs/heads/release`) tanpa beralih branch aktif pengembang (`sprint-7` tetap bersih).
   - Sesuai Aturan 11, skrip dilarang melakukan `git push` otomatis atau membuat tag rilis remote; skrip hanya mencetak instruksi manual untuk administrator (`git push -f origin release` dan panduan unduh ZIP dari GitHub).
