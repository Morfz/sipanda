# Log Keputusan Arsitektur & Bisnis (DECISIONS.md)

Dokumen ini mencatat seluruh keputusan arsitektur, teknologi, dan aturan bisnis proyek SPION. Keputusan yang dicatat di sini tidak boleh diubah tanpa persetujuan Project Manager (Claude) dan Pemilik Produk. Setiap penambahan atau perubahan pustaka/arsitektur wajib dicatat di sini.

---

## Daftar Keputusan

### D-001: Penentuan Prioritas Scope Rilis 1.0 (P1, P2, P3)
- **Tanggal:** 2026-10-29
- **Status:** Disetujui
- **Sumber Brief:** Bagian 2.4
- **Keputusan:**
  - **P1 (Wajib Rilis 1.0):** M1 (Auth & Role), M2 (Master Pegawai), M3 (Registrasi HP & QR), M4 (Layar Scan P2U), M5 (Log & Anomali), Dashboard ringkas, Backup otomatis + restore, M10 (Status Sistem & Diagnosa), serta Pemasang Windows offline + paket serah terima. Bagian P1 tidak boleh dikorbankan demi P2/P3.
  - **P2 (Rilis 1.0 jika kapasitas muat):** Grafik dashboard lengkap, audit log menyeluruh.
  - **P3 (Rilis 1.1 / Permintaan Perubahan):** M7 (Validasi harian Ka.KPLP), M8 (Laporan otomatis PDF & Excel).
  - Setiap penambahan di luar P1 diperlakukan sebagai permintaan perubahan berbiaya.
- **Alasan:** Menjaga fokus penyelesaian sistem utama di tengah batasan anggaran awal proposal (±Rp4 juta untuk pengembangan aplikasi) dan risiko teknis implementasi di lapangan.

---

### D-002: Pemilihan Stack Backend Laravel (Awal: Laravel 11 -> Diperbarui: Laravel 13) dan PHP 8.3
- **Tanggal:** 2026-10-29 (Diperbarui 2026-11-01)
- **Status:** Digantikan oleh D-026 (Migrasi ke Laravel 13 pasca EOL Laravel 11)
- **Sumber Brief:** Bagian 3.1
- **Keputusan:** Backend awalnya menggunakan Laravel 11 dengan runtime PHP 8.3, kemudian dinaikkan ke Laravel 13 (v13.39.0) sesuai D-026.
- **Alasan:** Mempercepat implementasi CRUD, sistem autentikasi, otorisasi berbasis peran (RBAC), serta pembuatan laporan. Ekosistem PHP sangat umum dan mudah dirawat oleh instansi pemerintah di kemudian hari. Migrasi ke Laravel 13 menjamin patch keamanan resmi hingga Februari 2028.

---

### D-003: SQLite Mode WAL sebagai Default Database dengan Arsitektur Netral
- **Tanggal:** 2026-10-29
- **Status:** Disetujui
- **Sumber Brief:** Bagian 3.1 & 7
- **Keputusan:**
  - Database bawaan (default) adalah SQLite yang dikonfigurasi dalam mode WAL (*Write-Ahead Logging*) dengan `busy_timeout` yang memadai untuk menangani konkurensi (minimal 5 pengguna simultan).
  - Opsi koneksi ke MySQL 8 / MariaDB tetap disediakan melalui konfigurasi `.env`.
  - Seluruh query wajib netral database (menggunakan Eloquent ORM atau Query Builder standar, tanpa klausa SQL spesifik vendor).
- **Alasan:** Menghilangkan kebutuhan instalasi server basis data terpisah (seperti MySQL Service) di PC klien Lapas yang non-teknis. Backup data menjadi sangat sederhana (cukup menyalin berkas database). Skala data (±500 HP dan ratusan scan/hari) sangat aman ditangani oleh SQLite mode WAL.

---

### D-004: Frontend TALL Stack (Blade + Livewire 3 + Tailwind CSS + Alpine.js) & Chart.js
- **Tanggal:** 2026-10-29
- **Status:** Disetujui
- **Sumber Brief:** Bagian 3.1
- **Keputusan:**
  - Antarmuka dibangun dengan Blade, Livewire 3, Tailwind CSS, dan Alpine.js.
  - Visualisasi grafik dashboard menggunakan Chart.js (dibundel lokal/offline).
  - Pembaruan real-time dashboard menggunakan polling Livewire berkala (interval 5–10 detik), bukan WebSocket.
- **Alasan:** Menghadirkan antarmuka reaktif dan interaktif tanpa kerumitan arsitektur SPA terpisah. Polling interval 5–10 detik sangat memadai untuk beban ratusan scan per hari di LAN lokal tanpa membebani server.

---

### D-005: Pustaka Pendukung Resmi
- **Tanggal:** 2026-10-29
- **Status:** Disetujui
- **Sumber Brief:** Bagian 3.1
- **Keputusan:** Mengadopsi paket-paket standar berikut:
  - Autentikasi & Role: `laravel/breeze` dan `spatie/laravel-permission`
  - Audit Trail: `spatie/laravel-activitylog`
  - Backup Otomatis: `spatie/laravel-backup`
  - Generator QR: `simplesoftwareio/simple-qrcode`
  - Ekspor PDF: `barryvdh/laravel-dompdf`
  - Impor & Ekspor Excel: `maatwebsite/excel`
  - Framework Pengujian: Pest / PHPUnit
- **Alasan:** Paket-paket tersebut merupakan standar industri yang stabil, terdokumentasi dengan baik, dan mudah diintegrasikan ke Laravel 11.

---

### D-006: Jalur Distribusi: Pemasang Windows Offline (Jalur I) sebagai Jalur Utama
- **Tanggal:** 2026-10-29
- **Status:** Disetujui
- **Sumber Brief:** Bagian 3.1, 9A.1, 9A.2, 9A.3
- **Keputusan:**
  - **Jalur I (Utama):** Pemasang offline satu berkas `SPION-Setup-vX.Y.Z.exe` (menggunakan Inno Setup). Aplikasi, PHP, web server ringan (Caddy/Nginx), dan SQLite dibundel sepenuhnya sehingga dapat dipasang tanpa koneksi internet.
  - Aplikasi dijalankan sebagai **Windows Service** (auto-start saat booting, restart otomatis bila gagal).
  - **Jalur D (Cadangan):** `docker-compose.yml` untuk lingkungan Linux atau staf teknis.
  - **Jalur H (Cloud Hosting): Dilarang/Tidak Dikerjakan** karena belum ada izin resmi penyimpanan data kepegawaian Lapas di luar fasilitas.
- **Alasan:** Pengembang tidak dapat hadir di lokasi Lapas dan akses jarak jauh (remote desktop) tidak diizinkan. Klien adalah staf non-teknis, sehingga instalasi harus sepenuhnya otomatis dan mandiri.

---

### D-007: Prinsip Mandiri: Pasang Sendiri, Pulihkan Sendiri, Diagnosis Sendiri
- **Tanggal:** 2026-10-29
- **Status:** Disetujui
- **Sumber Brief:** Bagian 9A.1, 9A.3, 9A.4, M10
- **Keputusan:**
  - Pemasang menyertakan mode pemeriksa prasyarat `--cek` sebelum instalasi.
  - Desktop PC klien dilengkapi pintasan: "Buka SPION", "Layar Scan", "Perbaiki SPION" (self-heal service/DB check), dan "Kirim Diagnosa" (menghasilkan berkas ZIP anonim tanpa data pribadi untuk bantuan teknis).
  - Modul M10 (Status Sistem & Diagnosa) menyediakan indikator visual kesehatan sistem berbasis bahasa awam.
- **Alasan:** Menjamin operasional aplikasi tetap berkelanjutan tanpa ketergantungan kehadiran fisik developer.

---

### D-008: Keputusan Operasional dari Pemilik Proposal
- **Tanggal:** 2026-10-29
- **Status:** Disetujui
- **Sumber Brief:** Bagian 11.1
- **Keputusan:**
  - SPION dibangun dari nol (belum ada prototipe sebelumnya).
  - Sistem Operasi target PC server adalah Windows 64-bit.
  - Repositori kode berada di GitHub Private (`https://github.com/Morfz/spion`). Token/kredensial dilarang disimpan di dalam repositori.
  - Perawatan berkala pasca serah terima menjadi tanggung jawab pemilik proposal.
- **Alasan:** Menyesuaikan dengan kesepakatan dan batasan infrastruktur riil di Lapas Narkotika Kelas IIA Banjarmasin.

---

### D-009: Pemilihan Inno Setup 6 dan Native C# Windows Service Wrapper
- **Tanggal:** 2026-10-29
- **Status:** Digantikan oleh D-016
- **Sumber Brief:** Bagian 3.1, 9 (Tugas 2, 5), 9A.3
- **Keputusan:**
  - Pemasang Windows offline dibangun menggunakan **Inno Setup 6** (arsitektur 64-bit, kompresi LZMA2, wizard 5 langkah Bahasa Indonesia).
  - Pembungkus layanan Windows sebelumnya direncanakan menggunakan eksekutor **C# Native Windows Service (`spion-service.exe`)**. *(Catatan: Telah dipensiunkan pada Sprint 1.2 dan digantikan oleh layanan native Apache httpd `SPION-Web` pada D-016)*.
- **Alasan:** Inno Setup 6 tetap dipertahankan sebagai standar installer offline industri, sedangkan service runner C# digantikan agar Apache berjalan langsung sebagai Windows Service.

---

### D-010: Web Server Windows & Logika Deteksi Port Otomatis (Port 80 -> 8080)
- **Tanggal:** 2026-10-29
- **Status:** Digantikan oleh D-016
- **Sumber Brief:** Bagian 3.1, 9 (Tugas 4, 5), 9A.3
- **Keputusan:**
  - Pemasang offline memeriksa ketersediaan Port 80 secara otomatis sebelum instalasi.
  - Jika Port 80 sedang digunakan oleh aplikasi lain (misalnya IIS bawaan Windows atau Skype), sistem secara otomatis memilih **Port 8080** sebagai port alternatif dan memperbarui konfigurasi service, firewall, serta tautan desktop.
  - Server web sebelumnya menggunakan `artisan serve`. *(Catatan: Telah digantikan oleh Apache 2.4 multi-threaded pada D-016)*.
- **Alasan:** Logika fallback port 80 ke 8080 tetap dipertahankan, namun web server diganti ke Apache 2.4 untuk mendukung konkurensi penuh.

---

### D-011: Bundel Offline Visual C++ Redistributable 2015–2022 (x64) & Batasan Versi Windows
- **Tanggal:** 2026-10-29
- **Status:** Disetujui PM
- **Sumber Brief:** Bagian 7, 9 (Tugas 5), 9A.3
- **Keputusan:**
  - Build PHP 8.3 untuk Windows (ZTS Visual C++ 2019 x64) dan Apache 2.4 VS16 mewajibkan tersedianya **Microsoft Visual C++ 2015–2022 Redistributable (x64)** di mesin target.
  - Skrip pemeriksa prasyarat `--cek` memeriksa registry runtime VC++ ini. Jika belum ada, paket pemasang offline menyertakan berkas `vc_redist.x64.exe` untuk dipasang secara pasif tanpa memerlukan internet.
  - Versi minimum Windows yang disarankan adalah **Windows 10 Build 17763 (Version 1809) ke atas** atau **Windows Server 2019 ke atas (64-bit)**. Sesuai arahan PM, deteksi versi Windows di bawah build tersebut ditampilkan sebagai **peringatan tegas (*warning*)**, bukan penolakan instalasi.
- **Alasan:** Menjamin kepastian kompatibilitas biner PHP 8.3 dan Apache 2.4 pada instalasi Windows bersih tanpa koneksi internet, sekaligus fleksibel saat diuji di berbagai lingkungan VM Windows.

---

### D-012: Mekanisme Diagnosa Mandiri Anonim & Pemulihan Layanan
- **Tanggal:** 2026-10-29
- **Status:** Disetujui PM
- **Sumber Brief:** Bagian 9A.4, M10
- **Keputusan:**
  - Disediakan dua skrip pemeliharaan mandiri di Desktop klien:
    1. **"Perbaiki SPION" (`perbaiki-spion.bat`):** Memeriksa status service `SPION-Web`, memulai ulang jika berhenti, memeriksa ruang disk, serta memvalidasi keutuhan database SQLite (`PRAGMA integrity_check`).
    2. **"Kirim Diagnosa" (`kirim-diagnosa.bat`):** Mengompresi log sistem, log web Apache, log PHP, dan 500 baris terakhir log aplikasi menjadi berkas `SPION-Diagnosa-YYYYMMDD-HHMM.zip` di Desktop.
  - **Prinsip Privasi:** Berkas ZIP diagnosa **dilarang keras** memuat data pegawai, NIP, nomor telepon, password, atau berkas database SQLite.
- **Alasan:** Memungkinkan tim pengembang memberikan dukungan teknis jarak jauh secara efektif tanpa melanggar kebijakan larangan remote desktop dan UU PDP No. 27/2022.

---

### D-013: Penegasan Hardening Pemasang Windows, Sinkronisasi Folder Data, dan Inisialisasi Database
- **Tanggal:** 2026-10-29
- **Status:** Disetujui PM
- **Sumber Brief:** Bagian 0 (Aturan 5, 10), 3.1, 9A.3, 10
- **Keputusan:**
  1. **Generasi Kunci Aplikasi & Mode Produksi Otomatis:** Skrip build dan installer Windows secara otomatis mengeksekusi `artisan key:generate --force` dan menyetel `APP_ENV=production` serta `APP_DEBUG=false` guna menjamin keamanan instalasi di PC klien bersih.
  2. **Inisialisasi Database & Super Admin Mandiri:** Disediakan console command `spion:init-admin` yang dipanggil langsung oleh installer pada tahap pasca-instalasi untuk mengeksekusi `migrate --force`, menginisialisasi role `super_admin` Spatie, dan mendaftarkan akun super admin awal.
  3. **Sinkronisasi Folder Data Kustom:** Installer menulis berkas `port.txt` dan `datadir.txt`, serta memperbarui entri `DB_DATABASE` pada `.env` secara dinamis ke lokasi data yang dipilih klien (default `C:\SPION-Data\database\database.sqlite`).
  4. **Hak Akses Direktori Ketat (Least Privilege):** Direktori data dan database diatur dengan izin `admins-full system-full` pada Windows (mencabut `users-full`), serta `chmod -R 775` dengan kepemilikan `www-data:www-data` pada Dockerfile Jalur D guna mematuhi prinsip perlindungan integritas data audit dan UU PDP.
- **Alasan:** Menutup seluruh temuan kritis hasil review Sprint 0b agar aplikasi dapat beroperasi stabil, aman, dan tanpa intervensi manual pada komputer klien Lapas.

---

### D-014: Penegasan Standar Konvensi Domain, Mode Offline Murni, dan Otomasi Pengujian Deployment
- **Tanggal:** 2026-10-29
- **Status:** Disetujui PM
- **Sumber Brief:** Bagian 0 (Aturan 4, 9), 3.1, 4, 5, 7, CONVENTIONS Bagian 1, 2, 3
- **Keputusan:**
  1. **Enums Domain Terstandardisasi:** Disediakan 6 Enum PHP 8.3 (`AnomalyType`, `Direction`, `InspectionResult`, `PhoneStatus`, `UserRole`, `ValidationStatus`) lengkap dengan label formal Bahasa Indonesia di `app/Enums/`.
  2. **Penegasan Mode Offline Intranet Murni:** Seluruh tautan font eksternal (`fonts.bunny.net`) dan fallback CDN diputus dari antarmuka web, digantikan dengan font stack sistem operasi lokal serta bundel Vite lokal.
  3. **Penegasan SQLite WAL & Timeout PDO di Provider:** Ditambahkan konfigurasi `PDO::ATTR_TIMEOUT => 60` pada `config/database.php` dan penegakan `PRAGMA journal_mode = WAL;`, `synchronous = NORMAL;`, `busy_timeout = 60000;` saat boot di `AppServiceProvider.php`.
  4. **Penyempurnaan Skrip Pemeliharaan Desktop:** Skrip `perbaiki-spion.ps1` dan `kirim-diagnosa.ps1` membaca lokasi folder data dinamis via `datadir.txt`, memperbaiki penelusuran path database/log, dan menyertakan log Apache & PHP dalam arsip diagnosa anonim.
  5. **Bahasa Antarmuka Pemasang Inno Setup:** Tombol dan pesan wizard standar Inno Setup diterjemahkan penuh ke dalam Bahasa Indonesia melalui blok `[Messages]`.
  6. **Suite Pengujian Komprehensif:** Ditambahkan pengujian unit Pest untuk seluruh domain Enums, pengujian query PRAGMA WAL SQLite nyata, serta suite pengujian PowerShell `Deployment.Tests.ps1` (8/8 lulus) untuk memvalidasi skrip deployment secara otomatis.
- **Alasan:** Menuntaskan seluruh temuan review prioritas sedang dan rendah demi kesempurnaan fondasi aplikasi.

---

### D-015: Arsitektur Autentikasi, Kontrol Akses Berbasis Peran (RBAC), dan Tata Letak Sidebar Dinamis
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM
- **Sumber Brief:** Bagian 1.5, 3.1, 9 (Sprint 1), AC M1
- **Keputusan:**
  1. **Tumpukan Autentikasi Laravel Breeze (Blade + Alpine.js):** Breeze dipasang menggunakan stack Blade + Alpine.js yang selaras dengan arsitektur TALL tanpa ketergantungan framework frontend berat. Seluruh antarmuka autentikasi, status sesi, dan profil diterjemahkan ke dalam Bahasa Indonesia formal.
  2. **Pengamanan Jalur Registrasi Publik:** Rute pendaftaran mandiri publik (`/register`), verifikasi email, dan lupa kata sandi email dinonaktifkan demi keamanan instalasi lokal Lapas tanpa server email.
  3. **Penegakan 6 Peran RBAC & Middleware:** 6 role resmi (`super_admin`, `admin_spion`, `petugas_p2u`, `validator`, `pimpinan`, `pegawai`) ditegakkan menggunakan pustaka `spatie/laravel-permission` melalui alias middleware `role`. Percobaan akses langsung ke URL rute di luar wewenang menghasilkan respons 403 Forbidden.
  4. **Tata Letak Sidebar Dinamis:** Antarmuka aplikasi menggunakan layout sidebar terkelompok secara dinamis sesuai peran aktif pengguna (`@hasanyrole` / `@role`), dilengkapi lencana peran berbahasa Indonesia, penanda rute aktif, dan drawer responsif perangkat mobile.
  5. **Modul Kelola Pengguna (M1):** Administrator (`super_admin` dan `admin_spion`) dapat mengelola akun petugas, mengubah wewenang, mengaktifkan/menonaktifkan, dan mereset kata sandi dengan kata sandi sementara yang wajib diganti saat login berikutnya. `admin_spion` diblokir keras (403) dari mengelola atau membuat akun `super_admin`.
- **Alasan:** Memenuhi Acceptance Criteria M1 secara menyeluruh dengan perlindungan akses ketat, antarmuka ramah pengguna awam, dan performa pengujian otomatis berkecepatan tinggi.

---

### D-016: Web Server Produksi Windows Menggunakan Apache httpd 2.4 (VS16 Win64) + mod_php (PHP 8.3 ZTS) dan Task Scheduler Otomatis
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Sprint 1.2)
- **Sumber Brief:** Bagian 3.1, 9 (Sprint 1.2), Catatan Keputusan PM D-016
- **Keputusan:**
  1. **Migrasi Web Server Produksi:** Menggantikan `artisan serve` dan wrapper biner `spion-service.exe` dengan **Apache httpd 2.4 (Win64 VS16)** biner resmi Apache Lounge (`httpd-2.4.57-win64-VS16.zip`, SHA-256: `210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2`).
  2. **Integrasi mod_php:** Memanfaatkan modul native Apache `php8apache2_4.dll` yang dimuat langsung ke dalam worker pool Apache mpm_winnt bersama runtime PHP 8.3 ZTS yang sudah dibundel. Caddy + php-cgi dijadikan opsi cadangan bila Apache terbukti gagal.
  3. **Konfigurasi Server Terisolasi:** Konfigurasi `httpd.conf` menetapkan `DocumentRoot` ke direktori `public/`, `AllowOverride All`, blokir akses di luar `public/` (`Require all denied`), penyesuaian port dinamis (80 atau 8080 fallback), dan pemisahan berkas log ke folder data (`apache-access.log` dan `apache-error.log`).
  4. **Pemasangan Layanan Windows Native:** Dipasang langsung sebagai Windows Service bernama `SPION-Web` via `httpd.exe -k install -n SPION-Web`, dikonfigurasi auto-start (`sc.exe config SPION-Web start= auto`), dan pemulihan otomatis saat gagal (`sc.exe failure SPION-Web reset= 86400 actions= restart/5000/restart/5000/restart/10000`).
  5. **Konfigurasi php.ini Produksi:** Mengaktifkan seluruh ekstensi yang dibutuhkan (`pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `intl`, `curl`), OPcache aktif, `display_errors = Off`, `log_errors = On` ke `php-error.log`, batas unggah `upload_max_filesize` dan `post_max_size` 20M, `max_execution_time = 60`, `memory_limit = 256M`, dan timezone `Asia/Jakarta`.
  6. **Task Scheduler Otomatis:** Pemasang secara otomatis mendaftarkan dua jadwal tugas Windows (Task Scheduler) di bawah akun `NT AUTHORITY\SYSTEM`:
     - `SPION-Scheduler`: Mengeksekusi `php artisan schedule:run` setiap 1 menit.
     - `SPION-Backup-Harian`: Mengeksekusi `php artisan backup:run` setiap hari pukul 02:00 pagi.
  7. **Kerahasiaan Kata Sandi Instalasi:** Kata sandi administrator dari wizard tidak lagi dikirimkan melalui argumen baris perintah melainkan disimpan ke dalam berkas sementara ber-ACL ketat (hanya `NT AUTHORITY\SYSTEM` dan `BUILTIN\Administrators`) yang dibaca lalu segera dihapus oleh perintah console `spion:init-admin` pada seluruh jalur eksekusi (baik sukses maupun gagal).
  8. **Hasil Uji Konkurensi:** Terbukti bahwa saat permintaan lambat (10 detik) sedang berlangsung, endpoint `/login` dan `/up` tetap merespons cepat masing-masing dalam 780 ms dan 878 ms (< 1 detik).
- **Alasan:** Menghilangkan risiko bottle-neck antrean pemindaian barcode di Pos P2U akibat pembagian thread tunggal pada `artisan serve`, serta menjamin automasi pemeliharaan backup harian dan perlindungan kredensial administrator.

---

### D-017: Arsitektur Master Data Pegawai (M2), Livewire 3 CRUD, Manajemen Foto, & Impor Massal Excel/CSV Berkinerja Tinggi
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Sprint 2)
- **Sumber Brief:** Bagian 2.1 (M2), 3.1, 4, 9 (Sprint 2), AC M2
- **Keputusan:**
  1. **Skema & Model `employees`:** Menggunakan kolom `id`, `nip` (string unik 30), `full_name`, `position`, `unit`, `phone_number`, `photo_path`, `is_active` (boolean default true), timestamps, dan `softDeletes()`. Soft delete menjamin riwayat keluar-masuk barang bukti di Pos P2U tidak putus saat pegawai dimutasi/pensiun.
  2. **Komponen Livewire 3 Penuh (`App\Livewire\Employees\Index`):** Mengelola tabel data pegawai dengan pencarian instan (nama/NIP), filter unit kerja, filter status aktif/nonaktif, paginasi responsif, modal tambah/ubah pegawai, toggle status aktif/nonaktif 1-klik, dan modal konfirmasi soft delete.
  3. **Unggah & Pratinjau Foto Pegawai:** Menggunakan trait Livewire `WithFileUploads` dengan validasi gambar (maksimal 2 MB), pratinjau instan sebelum disimpan, dan penyimpanan terisolasi di disk `public/employees/photos`. Foto ini menjadi dasar pencocokan visual petugas di Layar Scan P2U (Modul M4).
  4. **Impor Massal Excel/CSV (`maatwebsite/excel`):** Menggunakan class `EmployeesImport` berbasis `ToCollection` dengan transaksi database batch (chunk 100 baris). Mendukung deteksi duplikasi NIP internal berkas maupun terhadap database, validasi format, dan penyusunan laporan rincian kesalahan baris demi baris secara transparan di antarmuka web.
  5. **Unduhan Format Template:** Disediakan rute `/employees/template` yang menghasilkan berkas Excel `Template_Import_Pegawai_SPION.xlsx` terformat dengan contoh data riil untuk memudahkan petugas administrasi Lapas.
  6. **Seeder 30 Pegawai Dummy:** Menyiapkan 30 data pegawai realistis khas Lapas Narkotika Kelas IIA Banjarmasin yang mencakup 5 seksi/unit utama (KPLP, Kamtib, Binadik, Giatja, Tata Usaha).
  7. **Audit Trail Spatie Activitylog:** Setiap aksi manipulasi data pegawai (tambah, ubah, hapus soft delete, pengalihan status, serta impor massal) dicatat otomatis di tabel `activity_log`.
  8. **Pemenuhan Acceptance Criteria AC M2:** NIP unik terjamin oleh constraint skema dan validasi; uji kinerja impor 100 baris selesai dalam waktu 0.20 detik (jauh di bawah batas AC < 10 detik); baris gagal dilaporkan dengan nomor baris dan alasan spesifik.
- **Alasan:** Memenuhi seluruh spesifikasi fungsional Modul M2 dengan arsitektur reaktif, aman, dan berkinerja tinggi pada jaringan lokal offline.

---

### D-018: Arsitektur Registrasi Handphone (M3), Siklus Hidup Izin (Pending/Approved/Rejected/Revoked), Token QR Kriptografis, & Generator Stiker PDF (Tunggal & Massal A4)
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Sprint 3)
- **Sumber Brief:** Bagian 2.1 (M3), 3.1, 3.3, 4, 9 (Sprint 3), AC M3
- **Keputusan:**
  1. **Skema & Model `phones` & `settings`:**
     - Tabel `settings` menyimpan parameter konfigurasi dinamis sistem dengan helper `Setting::get()` dan `Setting::set()`, termasuk batasan default `max_phones_per_employee = 2`.
     - Tabel `phones` memuat: `employee_id` (foreign key), `brand`, `model`, `color`, `imei` (opsional sesuai UU PDP), `phone_number` (opsional), `qr_token` (string unik), `status` (Enum `PhoneStatus`), `current_location` (default 'outside'), `registered_at`, `approved_by`, `approved_at`, `notes`, timestamps, dan `softDeletes()`.
  2. **Siklus Hidup Status Izin Bawa HP:**
     - `PENDING`: Status awal saat pendaftaran diajukan. Token QR belum aktif di Pos P2U.
     - `APPROVED`: Disetujui oleh admin/super_admin. Mencatat ID penyetujui dan stempel waktu. Stiker QR resmi aktif untuk pemindaian di Pos P2U.
     - `REJECTED`: Permohonan ditolak oleh admin dengan rekaman alasan penolakan pada catatan.
     - `REVOKED`: Izin dicabut oleh admin jika pegawai dimutasi, purnatugas, melanggar tata tertib, atau perangkat rusak/hilang.
  3. **Format & Keamanan Token QR Kriptografis:**
     - Token QR berupa string acak alfanumerik huruf besar berawalan `SPION-` (contoh: `SPION-01JABC...`). Token bebas dari data pribadi langsung pegawai.
     - Disediakan fitur **Reissue / Ganti Token QR**: token lama langsung dibatalkan dan digantikan token baru tanpa menghapus data riwayat perangkat.
  4. **Penegakan Batas Kepemilikan HP per Pegawai:**
     - Pendaftaran HP baru otomatis memvalidasi jumlah HP `APPROVED` dan `PENDING` milik pegawai bersangkutan terhadap nilai `max_phones_per_employee`. Pendaftaran ditolak tegas jika melampaui batas.
     - Batas maksimal dapat disesuaikan langsung oleh administrator melalui antarmuka sistem.
  5. **Pencetakan Stiker QR (PDF):**
     - Menggunakan integrasi `simplesoftwareio/simple-qrcode` (render SVG base64) dan `barryvdh/laravel-dompdf`.
     - **Stiker Tunggal:** Ukuran saku label fisik 75mm x 45mm landscape dengan kontras tinggi, bingkai resmi, QR Code, nama pegawai, NIP, unit kerja, merek/model HP, dan kode token.
     - **Cetak Massal A4:** Dokumen lembar kerja A4 dengan grid 3 x 7 (21 stiker per lembar) dengan garis potong putus-putus (*cut marks*) untuk efisiensi kertas stiker dinas.
  6. **Audit Trail Spatie Activitylog:** Setiap registrasi, persetujuan, penolakan, pencabutan izin, penerbitan ulang token, dan pembaruan batas tercatat di `activity_log`.
- **Alasan:** Memenuhi seluruh Acceptance Criteria AC M3 dan menjamin integritas keamanan fisik pengawasan barang bawaan pegawai di Lapas.

---

### D-019: Arsitektur Layar Scan P2U (M4), Log Append-Only (M5), Logika Bisnis Bagian 5, Sintesis Audio Web API, dan Deteksi Anomali STILL_INSIDE
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Sprint 4)
- **Sumber Brief:** Bagian 2.1 (M4, M5), Bagian 5 (Aturan Bisnis Scan), Bagian 9 (Sprint 4), AC M4, AC M5
- **Keputusan:**
  1. **Layar Scan P2U Layar Penuh & Autofokus Konstan (`App\Livewire\Scan\Index`):**
     - Antarmuka dirancang khusus untuk Pos P2U dengan tampilan lebar terpusat, indikator status warna besar (Hijau: Masuk/Keluar Sukses, Merah: QR Tidak Dikenal/Nonaktif/Ganda, Kuning: Melebihi Batas/Perlu Perhatian), dan tabel 10 scan terkini.
     - Menggunakan Alpine.js watcher untuk mengembalikan fokus kursor input teks secara otomatis (`$refs.barcodeInput.focus()`) setelah setiap aksi atau klik luar, sehingga kompatibel 100% dengan scanner USB fisik berkabel (tipe keyboard-wedge emulated).
  2. **Umpan Balik Suara Mandiri via Web Audio API:**
     - Menggunakan API Audio bawaan peramban (`window.AudioContext`) tanpa memerlukan unduhan berkas MP3/WAV eksternal (100% offline-ready).
     - *Chime Positif:* Gelombang sinus frekuensi tinggi harmonis 880 Hz (A5) untuk scan berhasil.
     - *Buzzer Peringatan:* Gelombang *sawtooth* frekuensi rendah 220 Hz (A3) untuk scan gagal atau anomali.
  3. **Penegakan Menyeluruh Logika Bisnis Scan (Bagian 5):**
     - Seluruh logika bisnis dipusatkan pada layanan mandiri `App\Services\ScanService`.
     - `UNKNOWN_QR`: QR token tidak ditemukan di tabel `phones` -> status `FAILED`, warna merah, catat ke `phone_logs` dan buat kasus pelanggaran di `violations`.
     - `INACTIVE_PHONE`: Handphone belum `APPROVED` (masih `PENDING`, `REJECTED`, atau `REVOKED`) atau pegawai nonaktif -> status `FAILED`, warna merah, catat anomali.
     - `DOUBLE_SCAN`: Pemindaian berulang dalam rentang waktu < 10 detik dihitung menggunakan `abs(now()->diffInSeconds(...))` -> status `DOUBLE_SCAN`, suara buzzer, lokasi perangkat tidak dibalik.
     - **Penentuan Arah Otomatis:** Perangkat di `outside` otomatis tercatat `IN` dan lokasi berubah menjadi `inside`. Perangkat di `inside` otomatis tercatat `OUT` dan lokasi berubah menjadi `outside`.
     - `OVER_LIMIT`: Bila pegawai membawa masuk HP kedua saat HP pertamanya masih tercatat di `inside` -> tercatat `IN` namun diberi label anomali `OVER_LIMIT` (peringatan kuning) dan didaftarkan ke `violations`.
     - **Verifikasi Fisik & Penandaan Manual Petugas:** Petugas dapat menekan `[OK]` untuk kembali siaga, atau menekan `[Tandai Bermasalah]` untuk membuka modal catatan khusus, mengubah hasil fisik menjadi `FLAGGED`, mencatat anomali `MANUAL_FLAG`, dan membuat berkas pelanggaran terbuka (*open violation*).
  4. **Pencarian Cadangan Manual (*Fallback Search*):**
     - Jika stiker QR tergores, kotor, atau kamera scanner gagal membaca, petugas dapat membuka modal *Cari Manual* untuk mengetik nama atau NIP pegawai (minimal 2 karakter), melihat daftar HP disetujui, dan mengeksekusi pemindaian langsung.
  5. **Audit Trail Tak Terubah (*Append-Only & Immutable* Modul M5):**
     - Tabel `phone_logs` tidak menggunakan `SoftDeletes` dan tidak menyediakan rute `PUT`/`PATCH`/`DELETE` di antarmuka maupun backend Laravel. Seluruh riwayat pemindaian bersifat permanen sebagai alat bukti sah.
     - Modul M5 (`App\Livewire\Logs\Index`) menyediakan filter komprehensif berdasarkan rentang tanggal, kata kunci (nama/NIP/merek/token), arah (IN/OUT), status anomali, unit kerja, dan petugas pemeriksa, dilengkapi modal rincian audit trail dan fitur **Ekspor Excel (.xlsx)** via `App\Exports\PhoneLogsExport`.
  6. **Penjadwalan Otomatis Penutup Hari `STILL_INSIDE` Pukul 21:00:**
     - Perintah console `php artisan spion:detect-still-inside` didaftarkan pada `routes/console.php` untuk berjalan setiap hari pukul 21:00.
     - Setiap handphone berstatus `APPROVED` yang pada akhir hari masih berstatus `inside` otomatis dicatat anomali `STILL_INSIDE` pada `phone_logs` dan didaftarkan sebagai pelanggaran baru di tabel `violations` untuk ditinjau oleh Ka.KPLP.
- **Alasan:** Memenuhi seluruh Acceptance Criteria AC M4 & AC M5 sebagai inti utama operasional pengawasan SPION di Pos P2U Lapas Narkotika Kelas IIA Banjarmasin.

---

### D-020: Arsitektur Dashboard Monitoring (M6), Visualisasi Chart.js Offline, Polling Real-Time, dan Validasi Harian Pengunci Log Ka.KPLP (M7)
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Sprint 5)
- **Sumber Brief:** Bagian 1.5, Bagian 2.1 (M6, M7), Bagian 3.1 (TALL + Chart.js offline), Bagian 9 (Sprint 5), AC M6, AC M7
- **Keputusan:**
  1. **Dashboard Monitoring Real-Time (`App\Livewire\Dashboard\Index`):**
     - Menggantikan halaman dashboard statis menjadi komponen Livewire reaktif yang terintegrasi pada rute `/dashboard` untuk seluruh pengguna terautentikasi.
     - **5 Kartu Metrik Utama:**
       1. *HP di Dalam:* Menghitung perangkat berstatus `APPROVED` yang berada di `inside`.
       2. *Masuk Hari Ini:* Menghitung volume scan arah `IN` pada hari kalender aktif.
       3. *Keluar Hari Ini:* Menghitung volume scan arah `OUT` pada hari kalender aktif.
       4. *Anomali Terbuka:* Menghitung total kasus pelanggaran pada tabel `violations` yang berstatus `open`.
       5. *% Pegawai Terdaftar:* Rasio pegawai aktif yang telah memiliki minimal 1 handphone berstiker izin disetujui terhadap total pegawai aktif Lapas.
     - **Pembaruan Real-Time Ringan via Polling Livewire:**
       - Menggunakan mekanisme `wire:poll.10s` (D-004) yang dapat dijeda (*pause*) atau dilanjutkan (*resume*) melalui tombol kontrol antarmuka tanpa membebani server lokal LAN.
  2. **Visualisasi Data Chart.js Dibundel Mandiri (100% Offline):**
     - Pustaka `chart.js/auto` dibundel langsung ke dalam bundel JavaScript Vite (`resources/js/app.js` -> `window.Chart`) tanpa ketergantungan CDN internet.
     - Inisialisasi dan rendering grafik dikelola via Alpine.js component `spionDashboardCharts`:
       1. *Tren Harian 30 Hari:* Grafik garis (*line chart*) dua sumbu membandingkan volume scan Masuk (Hijau) vs Keluar (Indigo).
       2. *Distribusi per Unit:* Grafik donat (*doughnut chart*) menampilkan proporsi kepemilikan handphone pegawai berdasarkan unit kerja (`KPLP`, `Kamtib`, `Binadik`, `Giatja`, `Tata Usaha`).
       3. *Jam Tersibuk Pos P2U:* Grafik batang (*bar chart*) menganalisis konsentrasi pemindaian per jam kerja (06:00 s.d. 20:00 WIB) selama 30 hari terakhir.
  3. **Tabel Pemantauan & Penanganan Anomali Cepat di Dashboard:**
     - Menampilkan tabel 10 transaksi pemindaian barcode terakhir di Pos P2U dengan penanda arah dan status anomali.
     - Menampilkan daftar insiden anomali terbuka (*open violations*) lengkap dengan tombol tindak lanjut modal untuk memasukkan catatan klarifikasi petugas dan menandai status menjadi `handled`.
  4. **Validasi Harian Ka.KPLP & Penguncian Log Transaksi (`App\Livewire\Validations\Index`):**
     - Hak akses rute `/validations` dibatasi ketat khusus untuk peran `validator` (Ka.KPLP) dan `super_admin`. Peran lain ditolak tegas dengan kode HTTP 403 Forbidden.
     - **Sinkronisasi Otomatis:** Sistem mendeteksi seluruh tanggal yang memiliki catatan log pemindaian dalam 60 hari terakhir dan mendaftarkannya ke tabel `daily_validations` berstatus awal `PENDING`.
     - **Tinjau Rekapitulasi Berita Acara:** Modal peninjauan harian menampilkan ringkasan angka Masuk, Keluar, Total Scan, rincian kasus anomali hari terkait, dan 20 cuplikan log scan.
     - **Keputusan Validasi & Penguncian Permanen (Lock):**
       - Saat Ka.KPLP menekan tombol *Validasi & Kunci*, status tanggal berubah menjadi `VALIDATED`, mencatat identitas validator, waktu stempel, dan catatan berita acara.
       - Seluruh `phone_logs` pada tanggal terkait otomatis dikaitkan ke `validation_id` record tersebut.
       - **Log Terkunci Permanen:** Log yang berada pada tanggal tervalidasi tidak dapat lagi diflag atau diubah (ditegakkan pada model `PhoneLog::isLocked()` dan komponen `Scan/Index::saveFlag`), menjamin kepatuhan alat bukti audit internal pemasyarakatan.
     - **Keputusan Penolakan Wajib Catatan (AC M7):**
       - Ka.KPLP dapat menolak rekapitulasi harian (`REJECTED`) dengan **kewajiban mengisi catatan alasan penolakan** (minimal 5 karakter) untuk ditindaklanjuti oleh regu pengamanan P2U.
     - Seluruh aksi validasi dan penolakan tercatat dalam Spatie Activitylog untuk auditabilitas pimpinan.
- **Alasan:** Memenuhi seluruh Acceptance Criteria AC M6 & AC M7, memberikan visibilitas komprehensif bagi Kalapas dan Ka.KPLP, serta menegakkan rantai komando pengawasan keamanan fisik di pintu masuk Lapas.

---

### D-021: Arsitektur Cadangan Otomatis & Pemulihan Mandiri (Backup & Restore), Status Sistem M10, Audit Trail Terpadu M9, Pelaporan Eksekutif DomPDF/Excel M8, dan Pengaturan Instansi
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Sprint 6)
- **Sumber Brief:** Bagian 1.5, Bagian 2.1 (M8, M9, M10), Bagian 4.1 (Backup), Bagian 4.2 (Troubleshooting), Bagian 5 (Aturan Bisnis), Bagian 9 (Sprint 6), AC M8, AC M9, AC M10
- **Keputusan:**
  1. **Cadangan Otomatis & Pemulihan Mandiri (`App\Services\BackupService` & Perintah Console):**
     - **SQLite WAL Atomic Snapshot:** Menggunakan perintah native `VACUUM INTO` untuk menghasilkan berkas snapshot SQLite yang bersih, terdefragmentasi, dan konsisten tanpa ketergantungan biner CLI eksternal `sqlite3.exe`.
     - **Bundling Berkas Arsip:** Arsip cadangan `spion-backup-YYYY-MM-DD_His.zip` memuat berkas basis data `database.sqlite`, berkas manifest `metadata.json` (waktu pencadangan, versi SPION, hash SHA-256 berkas database, dan ukuran), serta seluruh lampiran berkas `storage/app/public`.
     - **Retensi Cadangan Otomatis:** Sistem secara berkala membersihkan berkas cadangan lama dan mempertahankan 10 berkas cadangan terakhir pada folder `backups` untuk mencegah kehabisan kapasitas penyimpanan server.
     - **Penjadwalan Otomatis Pukul 02:00 WIB:** Perintah `spion:backup` didaftarkan pada `routes/console.php` dan Task Scheduler Windows untuk dieksekusi setiap malam pukul 02:00 WIB.
     - **Pemulihan Mandiri Aman (*Safe Restore*):** Perintah `spion:restore` dan skrip interaktif Windows `pulihkan-backup.bat` / `pulihkan-backup.ps1` memverifikasi integritas arsip ZIP dan validitas database (`PRAGMA integrity_check`) sebelum menimpa berkas operasional, didukung penghentian dan penyalaan otomatis layanan `SPION-Web`.
     - **Ekspor Diagnosa Mandiri Aman UU PDP:** Metode `createDiagnosticZip` menghasilkan arsip `SPION-Diagnosa-YYYYMMDD-HHmm.zip` yang memuat log Apache/PHP dan diagnosa lingkungan dengan masking kata sandi/kredensial, dan secara tegas TIDAK menyertakan basis data atau data pribadi pegawai/token handphone sesuai UU Perlindungan Data Pribadi No. 27/2022.
  2. **Pusat Status Sistem & Diagnosa M10 (`App\Services\SystemHealthService` & `App\Livewire\System\Status`):**
     - Menyediakan 4 kartu indikator lampu lalu lintas (*traffic lights*):
       - *Koneksi Database:* Status koneksi SQLite, mode WAL, dan integritas berkas basis data (`PRAGMA integrity_check`).
       - *Cadangan Terakhir:* Hijau (<24 jam), Kuning (24–48 jam), Merah (>48 jam atau cadangan gagal).
       - *Kapasitas Ruang Disk:* Kapasitas bebas drive sistem (Hijau >20 GB, Kuning 10–20 GB, Merah <10 GB).
       - *Waktu & Lingkungan Server:* Jam server lokal, sinkronisasi zona waktu (Asia/Jakarta / WIB), versi PHP, ekstensi aktif, dan web server.
     - Menyediakan aksi mandiri bagi Super Admin: *Buat Cadangan Sekarang*, *Unduh Cadangan Terakhir*, dan *Unduh Berkas Diagnosa*.
     - **Banner Peringatan Dini Dashboard:** Komponen `App\Livewire\Dashboard\Index` menampilkan banner peringatan mencolok di bagian atas dashboard jika status sistem, cadangan, atau disk berstatus *Warning* atau *Critical*.
  3. **Audit Trail Terpadu M9 (`App\Livewire\System\AuditLog`):**
     - Menampilkan visualisasi tabel riwayat aktivitas Spatie Activitylog untuk peran `super_admin` pada rute `/system/audit-log`.
     - Filter pencarian komprehensif berdasarkan kata kunci (deskripsi/pengguna/subjek), modul/log name (`auth`, `employee`, `phone`, `scan`, `validation`, `backup`), jenis aksi/event (`created`, `updated`, `deleted`, `login`, `logout`), dan rentang tanggal.
     - Modal inspeksi detail membandingkan atribut sebelum (*old attributes*) dan sesudah (*new attributes*) perubahan, lengkap dengan data pengguna dan alamat IP.
  4. **Mesin Pelaporan Eksekutif DomPDF & Excel M8 (`App\Services\ReportService`, `App\Exports\PhoneReportExport`, `App\Livewire\Reports\Index`):**
     - Mendukung 6 jenis laporan pemasyarakatan resmi: Laporan Harian, Laporan Mingguan, Laporan Bulanan, Laporan per Pegawai, Laporan per Unit Kerja, dan Laporan Rekapitulasi Anomali.
     - **Layout PDF Resmi Landscape (DomPDF):** Dilengkapi Kop Surat Resmi Instansi Lapas, periode laporan, kartu ringkasan eksekutif (Total Scan, Masuk, Keluar, Anomali, Persentase Kepatuhan), tabel rincian transaksi scan, serta blok tanda tangan resmi ganda Ka.KPLP dan Kepala Lapas (Kalapas) beserta NIP.
     - **Ekspor Excel (.xlsx):** Dieksekusi melalui `App\Exports\PhoneReportExport` dengan header instansi dan styling tabel profesional.
     - **Otomasi Pelaporan Harian Pukul 23:55 WIB:** Perintah `spion:generate-daily-report` dieksekusi secara otomatis setiap malam pukul 23:55 WIB via scheduler untuk mengarsipkan PDF laporan harian di `storage/app/reports/daily/`.
  5. **Halaman Pengaturan Instansi & Batas Maksimal HP (`App\Livewire\System\Settings`):**
     - Dikelola khusus peran `super_admin` pada rute `/system/settings` untuk mengonfigurasi identitas instansi (Kop Surat, Alamat, Telepon, Nama Pos Jaga), pejabat penandatangan laporan (Kalapas & Ka.KPLP beserta NIP), dan batas maksimal handphone aktif per pegawai (1 sampai 5 perangkat) yang langsung tersimpan di tabel `settings`.
- **Alasan:** Memenuhi seluruh Acceptance Criteria AC M8, AC M9, dan AC M10, memastikan keandalan operasional mandiri di Lapas Narkotika Kelas IIA Banjarmasin tanpa ketergantungan internet dan siap pulih dari bencana perangkat keras secara cepat.

---

### D-022: Penegasan Batasan Peran Pengguna — Tidak Ada Akun Pegawai Biasa di MVP SPION
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Perbaikan R1)
- **Sumber Brief:** Bagian 1.5, Bagian 2.1 (M1), Perbaikan R1
- **Keputusan:**
  1. **Pegawai Hanya Sebagai Data Operasional:** Pegawai Lapas hanya tercatat sebagai entitas data pada tabel `employees` dan pemilik perangkat pada tabel `phones`, bukan sebagai akun pengguna (`users`) yang memiliki akses masuk ke sistem.
  2. **Pembatasan 5 Peran Akun MVP:** Akun pengguna sistem SPION secara eksklusif hanya diperuntukkan bagi 5 peran fungsional pengawasan: `super_admin`, `admin_spion`, `petugas_p2u`, `validator`, dan `pimpinan`.
  3. **Isolasi Mutlak Entitas Pegawai:** Pembuatan data pegawai baru secara manual maupun proses impor massal spreadsheet Excel/CSV tidak boleh dan tidak pernah memicu pembuatan akun `users`.
  4. **Pembersihan & Validasi Ketat Kelola Pengguna:**
     - Peran `pegawai` dihilangkan dari opsi pilihan formulir Kelola Pengguna (`users.create`, `users.edit`, dan filter `users.index`).
     - Validasi server pada `store()` dan `update()` secara tegas memvalidasi peran terhadap whitelist `UserRole::allowedValues()` dan menolak peran `pegawai` dengan respon HTTP 422 Unprocessable Content.
  5. **Pemblokiran Total Akses Role Pegawai:**
     - Baris role `pegawai` dipertahankan pada tabel `roles` Spatie untuk kesiapan Fase 2 (Portal Mandiri Pegawai di masa depan).
     - Seluruh upaya login oleh akun ber-role `pegawai` ditolak langsung pada `LoginRequest::authenticate()`.
     - Akses rute web oleh akun ber-role `pegawai` diblokir total dengan respon HTTP 403 Forbidden melalui middleware `EnsureNotPegawai`.
  6. **Perintah Penonaktifan Mandiri:** Disediakan perintah console `php artisan spion:deactivate-pegawai-accounts` dengan opsi `--dry-run` untuk menonaktifkan akun warisan pegawai secara aman tanpa menghapus baris data (menjaga integritas audit trail).
- **Alasan:**
  1. **SOP Pemasyarakatan Tidak Mengharuskan:** Alur kerja pengawasan di Pos P2U bersifat satu arah di mana petugas jaga yang melakukan pemindaian stiker QR HP pegawai. Pegawai biasa tidak memiliki tugas administratif dalam sistem.
  2. **Beban Reset Kata Sandi:** Membuka akun bagi ratusan pegawai Lapas akan membebani administrator dengan permintaan reset kata sandi, terutama di jaringan intranet LAN yang tidak memiliki server email SMTP publik.
  3. **Meminimalkan Permukaan Serangan (*Attack Surface*):** Menghilangkan akun pegawai biasa secara drastis mengurangi titik masuk potensial terhadap serangan kredensial, brute-force, dan pencurian sesi di PC publik.

---

### D-023: Kebijakan Penghapusan & Pengarsipan Akun Pengguna (Soft Delete vs Force Delete) Menggantikan Aturan Lama "Akun Tidak Pernah Dihapus"
- **Tanggal:** 2026-10-30
- **Status:** Disetujui PM & Diimplementasikan (Perbaikan R2)
- **Sumber Brief:** Bagian M1 (Diperbarui), Perbaikan R2
- **Keputusan:**
  1. **Penggantian Aturan Lama:** Keputusan ini secara resmi menggantikan aturan lama *"akun tidak pernah dihapus, hanya dinonaktifkan"* (dari Sprint 1.1). Akun pengguna kini dapat dihapus dengan mekanisme perlindungan ganda (*smart deletion*).
  2. **Soft Delete pada Tabel `users`:**
     - Menambahkan kolom `deleted_at` pada tabel `users` dan trait `SoftDeletes` pada model `App\Models\User`.
  3. **Mekanisme Penghapusan Cerdas Berbasis Riwayat Operasional:**
     - **Akun TANPA Riwayat:** Jika akun belum pernah terlibat dalam transaksi operasional apa pun (tidak pernah tercatat sebagai pemindai di `phone_logs.scanned_by`, validator di `daily_validations.validated_by`, approver di `phones.approved_by`, penindak di `violations.handled_by`, maupun pelaku di `activity_log.causer_id`), akun akan **dihapus secara permanen (`forceDelete`)**.
     - **Akun DENGAN Riwayat:** Jika akun memiliki salah satu riwayat operasional di atas, sistem secara otomatis hanya **mengarsipkan akun (`soft delete` + `is_active = false`)**. Hal ini menjamin log transaksi yang bersifat append-only tidak rusak dan relasi audit trail tetap utuh.
     - **Dialog Konfirmasi Transparan:** Modal konfirmasi penghapusan di antarmuka web secara eksplisit mendeteksi dan memberi tahu pelaku apakah akun target akan **DIARSIPKAN** atau **DIHAPUS PERMANEN**.
  4. **Matriks Otorisasi & Perlindungan Akun Terakhir (Enforced via `UserPolicy` & 403):**
     - Dilarang keras menghapus akun milik sendiri (403).
     - Dilarang keras menghapus akun `super_admin` aktif terakhir (403).
     - `super_admin` berwenang menghapus seluruh peran lain (dan sesama super_admin bila masih ada super admin aktif lainnya).
     - `admin_spion` hanya berwenang menghapus akun dengan peran `petugas_p2u`, `validator`, dan `pimpinan`. Upaya menghapus `super_admin` maupun sesama `admin_spion` ditolak tegas dengan kode HTTP 403 Forbidden.
  5. **Konfirmasi Kata Sandi Pelaku:** Setiap tindakan penghapusan/pengarsipan wajib memvalidasi kata sandi akun pelaku yang sedang aktif (`current_password`).
  6. **Terminasi Sesi Seketika:** Seluruh sesi login yang sedang aktif dari akun target yang dihapus atau diarsipkan segera diakhiri dari tabel `sessions`.
  7. **Daftar Pengguna, Filter Arsip & Pemulihan (Restore):**
     - Daftar pengguna secara default menyembunyikan akun yang diarsipkan.
     - Disediakan filter status `archived` untuk menampilkan daftar akun terarsip.
     - Disediakan tombol aksi *Pulihkan* (*Restore*) khusus bagi peran `super_admin`.
     - Username, NIP, dan Email milik akun terarsip tetap dicadangkan (*reserved*) dan tidak dapat didaftarkan ulang; percobaan pendaftaran ulang ditolak dengan pesan kesalahan yang jelas dan spesifik.
  8. **Integritas Relasi Log & Tampilan Nama Petugas:**
     - Relasi `scanner()` pada `PhoneLog`, `validator()` pada `DailyValidation`, `approver()` pada `Phone`, dan `handler()` pada `Violation` menggunakan `->withTrashed()` agar tidak memicu galat saat berelasi dengan akun yang telah diarsipkan.
     - Nama petugas terarsip pada seluruh log, laporan PDF, dan ekspor Excel tetap ditampilkan dengan penanda aman `(diarsipkan)`.
  9. **Pencatatan Jejak Audit Permanen:** Setiap tindakan penghapusan permanen, pengarsipan, maupun pemulihan dicatat ke dalam `activity_log` dengan menyimpan metadata snapshot nama, username, NIP, dan peran target pada properti log sehingga jejak audit tidak pernah hilang.
- **Alasan:**
  1. Memberikan fleksibilitas bagi administrator untuk membersihkan akun uji coba / akun tanpa riwayat tanpa meninggalkan sampah data.
  2. Menjaga kepatuhan audit forensik dan keabsahan alat bukti berita acara pemasyarakatan dengan mencegah penghapusan fisik pada akun yang telah menandatangani atau memindai berkas.
  3. Mencegah eskalasi hak istimewa (*privilege escalation*) dan penghapusan tanpa sengaja terhadap akun administrator terakhir.

---

### D-024: Arsitektur Pembaruan di Tempat (In-Place Upgrade), Rollback Otomatis, & Pencopotan Aman Data (Data-Safe Uninstall)
- **Tanggal:** 2026-10-31
- **Status:** Disetujui
- **Sumber Brief:** Bagian 9A.3 & Sprint 7
- **Keputusan:**
  1. **Deteksi Instalasi Sebelumnya:**
     - Skrip pemasang Windows Inno Setup (`spion-setup.iss`) secara proaktif mendeteksi keberadaan instalasi lama melalui registri sistem (`HKLM\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\{AppId}_is1`) atau keberadaan berkas `datadir.txt` dan `artisan`.
     - Jika terdeteksi, pemasang otomatis beralih ke **Mode Pembaruan (Upgrade)**.
  2. **Preservasi Kredensial & Pengaturan:**
     - Pada Mode Pembaruan, layar pembuatan kata sandi administrator awal otomatis dilewati (*skipped*) sehingga kredensial akun administrator lama tidak terhapus atau tertimpa.
     - Parameter lokasi data dibaca langsung dari `datadir.txt` aktif.
  3. **Pencadangan Pra-Pembaruan (*Pre-Upgrade Backup*) & Rollback Otomatis:**
     - Sebelum berkas biner disalin, sistem secara otomatis mencadangkan basis data SQLite ke berkas `<SelectedDataDir>\backups\pre_upgrade_backup_<timestamp>.sqlite` dan ke folder temp.
     - Eksekusi migrasi skema dijalankan otomatis (`php artisan migrate --force`).
     - Jika proses migrasi skema gagal, pemasang secara otomatis melakukan **Rollback** mengembalikan basis data dari berkas cadangan pra-pembaruan dan menampilkan pesan peringatan yang informatif bagi pengguna.
  4. **Pencopotan Pemasangan yang Aman bagi Data (*Data-Safe Uninstall*):**
     - Pada prosedur *uninstall*, sistem menampilkan dialog konfirmasi interaktif: *"Apakah Anda ingin tetap mempertahankan seluruh basis data, log pengawasan, dan berkas cadangan SPION di C:\SPION-Data?"*.
     - Opsi bawaan yang disarankan adalah **YA (Pertahankan Data)**. Penghapusan folder data hanya dapat terjadi jika pengguna secara eksplisit memilih TIDAK dan mengonfirmasi peringatan kedua.
- **Alasan:** Menjamin bahwa proses pembaruan versi perangkat lunak di masa depan dapat dilakukan sendiri oleh petugas Lapas non-teknis tanpa risiko kehilangan rekaman log, data pegawai, atau rusaknya struktur basis data.

---

### D-025: Pemisahan Seeder Produksi Bersih (ProductionSeeder) Bebas Data Dummy
- **Tanggal:** 2026-10-31
- **Status:** Disetujui
- **Sumber Brief:** Bagian 0 (Aturan 9), 9A.3, 9A.10, & Sprint 7
- **Keputusan:**
  1. **Pemisahan Jalur Seeding:**
     - Lingkungan pengembangan dan pengujian lokal menggunakan `DatabaseSeeder` yang memuat data dummy realistis (`RoleAndUserSeeder`, `EmployeeSeeder`, `PhoneSeeder`, `PhoneLogSeeder`).
     - Lingkungan produksi menggunakan **`ProductionSeeder`** yang berdiri sendiri.
  2. **Spesifikasi `ProductionSeeder`:**
     - Murni hanya menginisialisasi 6 peran resmi Spatie Permission (`super_admin`, `admin_spion`, `petugas_p2u`, `validator`, `pimpinan`, `pegawai`).
     - Menginisialisasi pengaturan default instansi di tabel `settings` (Kop Lapas Narkotika Banjarmasin, batas maksimal 2 HP per pegawai, retensi cadangan 30 hari).
     - **100% Bebas Data Dummy:** Tidak membuat akun demo, tidak membuat pegawai contoh, tidak membuat ponsel dummy, dan tidak membuat rekaman log palsu.
  3. **Integrasi Perintah Inisialisasi:**
     - Console command `spion:init-admin` secara otomatis memanggil `ProductionSeeder` saat inisialisasi instalasi awal dijalankan oleh installer.
- **Alasan:** Menjamin kepatuhan terhadap prinsip serah terima bersih (*clean release*), di mana server produksi Lapas yang baru dipasang berada dalam kondisi murni tanpa residu data uji coba pengembang.

---

### D-026: Pembaruan Dependensi Rentan & Migrasi ke Laravel 13 (Perbaikan R4 & R4b)
- **Tanggal:** 2026-10-31 (R4), diperbarui 2026-11-01 (R4b)
- **Status:** Disetujui PM & Diimplementasikan Penuh (Menggantikan ketetapan sementara Laravel 12)
- **Sumber Brief:** Bagian 3.1, Catatan PM (31 Okt 2026), Arahan R4b PM
- **Keputusan:**
  1. **Tabel Rekonsiliasi Integritas Advisory Keamanan (Audit Sebelum):**
     - Sesuai berkas audit mentah resmi `..\audit-sebelum.json`, total kerentanan asli pada Laravel 11 adalah tepat **9 advisory**:

| Paket | ID Advisory | Keparahan (Audit Mentah) | Deskripsi Kerentanan | Status / Dampak di SPION | Koreksi Terhadap Laporan Lama |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `laravel/framework` | `CVE-2026-114509` | **Critical** | TokenGuard authentication bypass pada database MySQL/MariaDB tertentu | Tidak berdampak langsung (SPION memakai SQLite dan guard web sesi), namun wajib ditutup | **Koreksi:** Sebelumnya dilaporkan HIGH 8.1 (bukan Medium). Data mentah audit adalah Critical. |
| `laravel/framework` | `GHSA-5vg9-5847-vvmq` | **High** | Email validation CRLF injection pada komponen validator | Ditutup pada Laravel 12 & 13 | Sesuai audit mentah |
| `laravel/framework` | `CVE-2026-48019` | **High** | FriendsOfPHP CRLF security advisory | Ditutup pada Laravel 12 & 13 | Sesuai audit mentah |
| `laravel/framework` | `GHSA-crmm-hgp2-wgrp` | **Medium** | Signed URL path confusion | Ditutup pada Laravel 12 & 13 | Sesuai audit mentah |
| `laravel/framework` | `CVE-2026-102279` | **Low** | Reflected XSS pada debug error page | Ditutup pada Laravel 12 & 13 (serta APP_DEBUG=false) | Sesuai audit mentah |
| `livewire/livewire` | `CVE-2025-54068` | **Critical** (CVSS 9.8) | Remote Code Execution via unauthenticated component hydration | Berdampak kritis di LAN; ditutup penuh dengan upgrade ke Livewire 3.8.x | Sesuai audit mentah |
| `livewire/livewire` | `CVE-2024-47823` | **High** | Remote Code Execution via file upload handler | Ditutup sejak Livewire 3.5.2 (terpasang 3.8.11) | Diperbaiki di Livewire 3.5.2 |
| `livewire/livewire` | `CVE-2026-81887` | **Medium** | DOM-based Cross-Site Scripting (XSS) | Ditutup pada Livewire 3.8.x | Sesuai audit mentah |
| `phpunit/phpunit` | `CVE-2026-24765` | **High** | PHPT code coverage file deserialization | Alat dev; ditutup pada PHPUnit 12.x dan tidak ikut dibundel produksi | Sesuai audit mentah |

     - **Koreksi Terhadap Nomor Non-Audit:** Empat nomor CVE non-audit yang sempat tercantum pada draf lama telah dibuang seluruhnya dari dokumentasi resmi proyek.
  2. **Pembersihan Dependensi Mati (`spatie/laravel-backup`):**
     - Paket `spatie/laravel-backup` dan konfigurasi `config/backup.php` dibuang via `composer remove spatie/laravel-backup`.
     - Analisis kode membuktikan bahwa SPION sepenuhnya menggunakan `BackupService` internal berbasis SQLite `VACUUM INTO` dan kompresi native ZIP PHP (`app/Console/Commands/BackupDatabaseCommand.php` / `spion:backup`), sehingga pembuangan paket ini tidak memengaruhi fungsionalitas pencadangan, pemulihan, maupun Windows Task Scheduler.
  3. **Pembaruan Harness Pengujian (Pest 4 & PHPUnit 12):**
     - `pestphp/pest` dinaikkan ke `^4.0` (terpasang `v4.7.8`).
     - `pestphp/pest-plugin-laravel` dinaikkan ke `^4.0` (terpasang `v4.1.0`).
     - `phpunit/phpunit` otomatis terangkat ke `12.5.33` (menutup `CVE-2026-24765`).
  4. **Pembaruan Livewire ke 3.8.x:**
     - `livewire/livewire` dinaikkan ke `^3.8` (terpasang `v3.8.11`).
     - Menutup total `CVE-2025-54068` (RCE unauthenticated), `CVE-2024-47823` (RCE upload), dan `CVE-2026-81887` (DOM XSS).
  5. **Migrasi Penuh ke Laravel 13 (`^13.30` - Terpasang v13.39.0) & Tinker 3 (`v3.0.2`):**
     - **Siklus Dukungan Resmi Laravel (Tanpa Istilah LTS):** Laravel tidak pernah lagi memiliki rilis LTS sejak versi 6.0; penyebutan "LTS" dilarang di seluruh dokumen SPION.
       - *Laravel 11:* End of Bug Fixes 12 September 2025, End of Security Fixes 12 Maret 2026 (EOL).
       - *Laravel 12:* End of Bug Fixes 24 Agustus 2026, End of Security Fixes 24 Februari 2027.
       - *Laravel 13:* End of Bug Fixes Agustus 2027, End of Security Fixes **Februari 2028**.
     - **Alasan Pemilihan Laravel 13 Sekarang:** Menghindari beban teknis pada klien Lapas (yang tidak memiliki akses pendampingan jarak jauh) sebelum tenggat Februari 2027. Seluruh dependensi produksi SPION terbukti 100% mendukung Laravel 13.
  6. **Pengerasan Skrip Perakitan Installer Windows (`deploy/windows/build-installer.ps1`):**
     - Mewajibkan Composer CLI di sistem; build langsung gagal (`throw`) jika tidak tersedia.
     - Menegakkan `composer install --no-dev --optimize-autoloader` secara murni tanpa skrip penghapusan manual.
     - Memvalidasi bahwa `vendor/composer/installed.json` tidak memuat paket pengujian dev (`phpunit`, `pestphp`, `mockery`, `fakerphp`).
     - Memverifikasi eksekusi `php artisan --version` dan respons endpoint health check `/up` (`Application up`) langsung pada direktori bundel aplikasi sebelum pembuatan paket Inno Setup.
  7. **Hasil Audit Keamanan:** Perintah `composer audit --format=json` (disimpan di `..\audit-laravel13.json`) menghasilkan 0 advisories (`{"advisories":[]}`).
- **Alasan:** Menjamin keamanan jangka panjang aplikasi SPION di server lokal Lapas hingga Februari 2028, membuang kode dependensi mati, dan memastikan bundel instalasi produksi sepenuhnya bersih, teruji, dan bebas dari dependensi dev.

---

### D-027: Tindak Lanjut Peninjauan Keamanan, Optimasi Performa Dashboard, dan Pengerasan Sistem (Perbaikan R5)
- **Tanggal:** 2026-11-01
- **Status:** Disetujui PM & Diimplementasikan Penuh
- **Sumber Brief:** LAPORAN-TEMUAN.md, Catatan & Arahan R5 PM (1 Nov 2026)
- **Keputusan:**
  1. **Otorisasi Publik Komponen Livewire & Middleware Rute (T-01):**
     - Membangun satu sumber kebenaran otorisasi (*single source of truth*) pada `AppServiceProvider` melalui serangkaian Gate bernama: `manage-employees`, `manage-phones`, `perform-scan`, `validate-daily`, `view-logs`, `view-reports`, `manage-system`, `manage-system-settings`, `view-audit-log`, `trigger-backup`, dan `manage-users`.
     - Seluruh middleware rute di `routes/web.php` beralih ke `can:<gate-name>`.
     - Setiap aksi publik dan metode `mount()` pada seluruh komponen Livewire (`Employees`, `Phones`, `Scan`, `Validations`, `Reports`, `Logs`, `System/Status`, `System/Settings`, `System/AuditLog`, dan `UserController`) memanggil `Gate::authorize('<gate-name>')` di awal fungsi, menjamin penolakan 403 Forbidden terhadap role tak berhak, termasuk saat ditembak langsung via `POST /livewire/update` dengan sesi nyata.
  2. **Penegakan Akun Nonaktif & Pengakhiran Sesi (T-02):**
     - Mendaftarkan middleware grup web `EnsureUserIsActive` yang memvalidasi bahwa `Auth::user()->is_active === true` dan `!Auth::user()->trashed()`. Bila akun dinonaktifkan atau terarsip, sesi langsung diinvalidasi, pengguna di-logout, dan dialihkan ke `/login` dengan pesan status: *"Akun Anda dinonaktifkan."*.
     - Setiap aksi nonaktifkan, hapus permanen, maupun pengarsipan pengguna di `UserController::toggleStatus` dan `destroy` secara otomatis menghapus rekaman sesi aktif milik pengguna di tabel `sessions`.
  3. **Penegakan Penggantian Kata Sandi Sementara (T-05):**
     - Mendaftarkan middleware `EnsurePasswordChanged` pada grup web. Pengguna dengan bendera `must_change_password === true` secara ketat dialihkan ke form `/profile` (rute ganti kata sandi) untuk semua permintaan selain `profile.*`, `password.*`, `logout`, `/up`, dan Livewire request.
     - Bendera `must_change_password` otomatis dihapus (`false`) setelah pengguna berhasil memperbarui kata sandinya.
  4. **Penyimpanan Foto Pegawai ke Disk Private (UU PDP):**
     - Mengonfigurasi disk `'private'` pada `config/filesystems.php` mengarah ke `storage/app/private` dengan parameter `'serve' => false`.
     - Seluruh foto pegawai baru disimpan ke disk private. Foto disajikan secara terotorisasi melalui rute `GET /employees/{employee}/photo` menggunakan `Storage::disk('private')->response()`.
     - Membuat console command `spion:migrate-photos` (dengan opsi `--dry-run`) untuk memindahkan foto lama dari `storage/app/public/employees/photos` ke `storage/app/private/employees/photos` dan memperbarui basis data.
     - Pemasang Inno Setup resmi tidak lagi membutuhkan perintah `storage:link`.
  5. **Mitigasi Formula Injection Excel (T-04):**
     - Mengimplementasikan `ExplicitStringValueBinder` pada seluruh kelas ekspor Maatwebsite Excel (`PhoneLogsExport`, `PhoneReportExport`, `EmployeeTemplateExport`) yang menerapkan `WithCustomValueBinder`.
     - Seluruh sel teks secara eksplisit ditetapkan bertipe string murni (`DataType::TYPE_STRING`) tanpa menambahkan tanda kutip tunggal (`'`) yang tampak pada tampilan visual sel Excel.
  6. **Pengamanan Header Layout Utama (T-06):**
     - Mengubah berkas `resources/views/layouts/app.blade.php` untuk memvalidasi apakah `$header` merupakan instance `Htmlable`. Bila bukan (misalnya string judul biasa), Blade merendernya dengan escaping aman `{{ $header }}` untuk mencegah injeksi HTML/XSS.
  7. **Header Keamanan Standar HTTP (T-08):**
     - Mendaftarkan middleware `SecurityHeaders` pada grup web yang mengirimkan header: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, dan `Referrer-Policy: same-origin`.
     - Pemeriksaan terhadap `deploy/windows/conf/httpd.conf.template` membuktikan bahwa Apache tidak mengirimkan header tersebut, sehingga tidak timbul duplikasi header HTTP. Kebijakan CSP ketat tidak dipasang agar tidak merusak inline scripts Livewire/Chart.js.
  8. **Optimasi Performa Dashboard & Validasi Harian (T-07, T-11):**
     - Membuat migrasi `add_scanned_date_and_hour_to_phone_logs_table` yang menambahkan kolom turunan terindeks `scanned_date` (string `Y-m-d`) dan `scanned_hour` (unsigned tinyint `0-23`) pada tabel `phone_logs`, dengan indeks komposit `['scanned_date', 'direction']`, `['scanned_date', 'scanned_hour']`, dan `scanned_date`.
     - Menambahkan mutator dan hook model `creating` pada `PhoneLog` yang secara otomatis mengisi kolom turunan dalam zona waktu `Asia/Jakarta` (WIB), memperhitungkan batas pergantian hari `23:59:59` dan `00:00:00`.
     - Menggantikan hidrasi puluhan ribu model Eloquent pada `Dashboard/Index.php` dan `Validations/Index.php` dengan agregasi SQL ANSI standar `COUNT(*) GROUP BY` yang netral database.
     - Membungkus seluruh perhitungan kartu metrik, tren 30 hari, jam tersibuk, dan distribusi unit ke dalam `Cache::remember` selama 30 detik.
     - **Hasil Uji Benchmark (100.000 log):**
       - Metode lama: Kehabisan memori PHP (Fatal Error: Out of Memory > 128 MB exhausted).
       - Metode baru: Selesai hanya dalam **276.73 ms** (jauh di bawah target < 500 ms) dengan 0.00 MB memori tambahan dan keakuratan angka 100%. Pada cache hit berikutnya, respons berlangsung < 1 ms.
  9. **Halaman Galat Kustom Indonesia Berpita Biru Tua (T-09):**
     - Menyiapkan berkas tampilan galat statis murni tanpa query database pada `resources/views/errors/`: `404.blade.php`, `419.blade.php` (dilengkapi tombol "Muat Ulang Halaman" dan penjelasan sesi kedaluwarsa), `500.blade.php`, `503.blade.php`, serta memperbarui `403.blade.php`.
     - Seluruh halaman galat mengusung identitas visual pita resmi biru tua Lapas Narkotika Kelas IIA Banjarmasin.
  10. **Layar Scan: Overlay Sesi Berakhir & Masa Aktif Sesi 720 Menit:**
      - Menambahkan pendengar hook kegagalan permintaan Livewire (`fail` callback untuk status 419, 401, 403) pada `resources/views/livewire/scan/index.blade.php` yang menampilkan modal overlay layar penuh *"Sesi berakhir, silakan masuk kembali"* dengan tautan langsung ke halaman login.
      - Menetapkan `SESSION_LIFETIME = 720` menit (12 jam kerja, mencakup 1 shift penuh pos jaga P2U) pada `config/session.php`, `.env.example`, dan `.env`.
  11. **Lokalisasi Lengkap Bahasa Indonesia (T-10):**
      - Membuat berkas penerjemahan `lang/id/pagination.php` dan `lang/id/validation.php` secara lengkap tanpa dependensi pustaka luar, menerjemahkan seluruh aturan validasi Laravel ke dalam Bahasa Indonesia formal dengan substitusi atribut ramah pengguna Lapas.
  12. **Penyamaran Token QR di Activity Log (T-06):**
      - Mengeluarkan atribut `qr_token` dari daftar pelacakan `logOnly` pada `app/Models/Phone.php`.
      - Menyamarkan nilai token pada deskripsi aktivitas menjadi 10 karakter pertama + `****` (contoh: `SPION-2026****`) demi menjaga kerahasiaan token fisik barcode barang bukti.
  13. **Verifikasi Indeks Sekunder Database Pengembangan (T-03):**
      - Terkonfirmasi bahwa `.env` mengarahkan database ke `database/database.sqlite` secara default. Ketiadaan indeks sekunder pada DB pengembangan lama disebabkan oleh eksekusi seeder awal batch 1, sedangkan pengujian bersih pada migrasi fresh dan lingkungan pengujian menghasilkan 29 indeks sekunder secara lengkap. Database pengembangan dipertahankan utuh sesuai instruksi PM.
  14. **Matriks Akses Rute Sesi Nyata:**
      - Membuat berkas pengujian otomatis `tests/Feature/RouteAccessMatrixTest.php` yang memverifikasi matriks otorisasi seluruh rute HTTP (GET, POST, PUT, DELETE, unduhan) untuk semua 6 peran pengguna menggunakan autentikasi sesi nyata (`POST /login`).
- **Alasan:** Menutup seluruh celah keamanan dan temuan pengujian dari LAPORAN-TEMUAN.md secara komprehensif, mengoptimalkan kecepatan dashboard monitoring menjadi sub-detik, serta menjamin kehandalan sistem pada jaringan LAN Pos Jaga P2U Lapas Banjarmasin.

---

### D-028: Penguatan Pemasang dan Runtime Offline SPION (Perbaikan R6)
- **Tanggal:** 2026-11-01
- **Status:** Disetujui PM & Diimplementasikan (Perbaikan R6)
- **Sumber Brief:** Bagian 3.1 & 3.2, Catatan PM R6
- **Keputusan:**
  1. **Prinsip Hak Akses Minimum Layanan (Least Privilege Service Account):**
     - Mengubah akun eksekusi layanan Windows Service `SPION-Web` (Apache 2.4) dan kedua tugas terjadwal Windows Task Scheduler (`SPION-Scheduler` untuk `schedule:run` per menit dan `SPION-Backup-Harian` untuk `spion:backup` pukul 02:00) dari akun `SYSTEM` (`NT AUTHORITY\SYSTEM`) menjadi akun berhak minimum yang seragam: **`NT AUTHORITY\LocalService`**.
     - Menetapkan izin daftar kendali akses (*Access Control List* / ACL) sistem berkas Windows menggunakan utilitas bawaan `icacls.exe`:
       - Folder aplikasi `{app}`: Diberikan izin hanya-baca dan eksekusi `ReadAndExecute` (`RX`) untuk `NT AUTHORITY\LocalService`.
       - Folder data `{data}` (mencakup subdirektori `database`, `logs`, `backups`, dan `storage` privat): Diberikan izin ubah `Modify` (`M`) untuk `NT AUTHORITY\LocalService`, serta hak penuh `Administrators:F` dan `SYSTEM:F`.
     - Penyeragaman akun layanan ini mengeliminasi risiko benturan kepemilikan berkas basis data SQLite (`database.sqlite`, `database.sqlite-wal`, `database.sqlite-shm`) dan berkas penyimpanan foto bukti antara web server dan scheduler background.
  2. **Verifikasi Integritas Kriptografis Rantai Pasok Vendor (Supply Chain Integrity):**
     - Menerbitkan dokumen spesifikasi resmi `docs/BUILD.md` yang merinci sumber resmi, nomor versi, ketentuan lisensi, langkah unduh manual, dan nilai hash kriptografis SHA-256 untuk seluruh biner pihak ketiga:
       - Apache HTTP Server 2.4.57 Win64 VS16: `210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2`
       - PHP 8.3 Thread Safe (ZTS) x64: Lisensi PHP v3.01
       - Microsoft Visual C++ 2015-2022 Redistributable (x64): Microsoft Software License Terms
     - Menambahkan fungsi validasi integritas otomatis `Assert-VendorFileHash` pada skrip perakitan installer `deploy/windows/build-installer.ps1`. Skrip langsung memutus proses kompilasi (`throw`) jika hash berkas vendor di lingkungan build tidak cocok dengan nilai acuan di `docs/BUILD.md`.
  3. **Pengerasan Konfigurasi Web Server Apache (`httpd.conf`):**
     - Memperbarui template konfigurasi `deploy/windows/conf/httpd.conf.template`:
       - `ServerTokens Prod`: Menyamarkan versi rinci Apache dan pustaka pembangun pada header respons HTTP.
       - `ServerSignature Off`: Menghilangkan jejak tanda tangan server pada halaman kesalahan default.
       - `TraceEnable Off`: Menonaktifkan metode HTTP TRACE guna memitigasi serangan Cross-Site Tracing (XST).
       - `ServerName localhost`: Menetapkan nama server lokal resmi.
       - `Options -Indexes`: Menonaktifkan penjelajahan direktori (*directory listing*) secara global dan pada direktori publik.
       - Menonaktifkan modul tidak terpakai: `mod_autoindex`, `mod_asis`, `mod_isapi`, `mod_actions`, dan `mod_access_compat`.
       - Menegakkan aturan proteksi berkas sensitif: Memblokir akses langsung web terhadap berkas rahasia (`.env`, `*.sqlite`, `*.sqlite-wal`, `*.sqlite-shm`, `*.log`, `*.md`, `*.iss`, `*.bak`, `*.sql`, `*.lock`) dan direktori internal aplikasi (`vendor`, `storage`, `database`).
  4. **Pengerasan Konfigurasi Runtime PHP (`php.ini-production`):**
     - Mengonfigurasi parameter pengerasan runtime pada `deploy/windows/conf/php.ini-production`:
       - `expose_php = Off`: Mencegah pembocoran header `X-Powered-By: PHP/8.3.x`.
       - `display_errors = Off` & `display_startup_errors = Off`: Mencegah pembocoran pesan galat internal ke pengguna.
       - `opcache.enable_cli = 0`: Menghindari anomali cache bytecode pada eksekusi perintah background artisan CLI.
       - `opcache.validate_timestamps = 0`: Mengunci cache bytecode di memori untuk kecepatan maksimal di produksi.
  5. **Pengujian Empiris Performa `PRAGMA synchronous=NORMAL` vs `FULL` pada SQLite WAL:**
     - Menjalankan uji benchmark empiris 200 transaksi penulisan komit individual pada mesin target:
       - `PRAGMA synchronous = NORMAL`: Waktu total **0.0102 detik** (~0.05 ms/transaksi, throughput **19.525 tx/detik**).
       - `PRAGMA synchronous = FULL`: Waktu total **0.0707 detik** (~0.35 ms/transaksi, throughput **2.829 tx/detik**).
       - **Temuan & Keputusan:** Mode `NORMAL` adalah **6.9x lebih cepat** daripada `FULL` karena tidak memaksa flush disk fisik (`fsync`) pada setiap penulisan transaksi WAL. Dokumentasi resmi SQLite menegaskan bahwa `synchronous=NORMAL` pada mode WAL **menjamin integritas basis data** dari korupsi struktur pada kejadian listrik padam mendadak (hanya transaksi terakhir yang belum dicheckpoint yang berpotensi rollback, struktur tabel dan B-Tree tetap 100% konsisten). Mengingat beban pemindaian di Pos Jaga P2U membutuhkan responsivitas tinggi, pengaturan `synchronous = NORMAL` dipertahankan dengan cadangan daya UPS yang direkomendasikan pada server fisik.
  6. **Penyempurnaan Alur Pembaruan Sistem (In-Place Upgrade):**
     - Menyempurnakan alur pembaruan di `deploy/windows/spion-setup.iss` agar selaras dengan `opcache.validate_timestamps=0`:
       1. Hentikan layanan web (`net stop SPION-Web`) sebelum penimpaan berkas biner/program.
       2. Salin berkas rilis baru ke direktori program.
       3. Jalankan migrasi skema database (`php artisan migrate --force`) dengan proteksi rollback otomatis ke backup pra-pembaruan bila gagal.
       4. Jalankan `php artisan optimize:clear` untuk membersihkan seluruh sisa cache view Blade, rute, konfigurasi, dan bytecode OPcache lama.
       5. Segarkan cache produksi (`config:cache`, `route:cache`, `view:cache`).
       6. Nyalakan kembali layanan web (`net start SPION-Web`).
     - Dibuktikan dengan uji otomatis upgrade dari versi 1.0.0 ke 1.0.1: Seluruh data catatan pemindaian lama di SQLite tetap utuh 100% dan berkas program baru langsung aktif digunakan.
  7. **Koreksi Deteksi Sistem Operasi Windows 11:**
     - Memperbaiki algoritma penamaan OS pada `deploy/windows/cek-prasyarat.ps1` dan `deploy/windows/verifikasi-vm.ps1` berdasarkan nomor build (`build >= 22000` diidentifikasi resmi sebagai **Windows 11**), mengatasi anomali registri Microsoft yang tetap mencantumkan `ProductName = Windows 10 ...` pada Windows 11 (seperti build 26200).
  8. **Penyediaan Skrip Audit Lingkungan VM (`verifikasi-vm.ps1`):**
     - Membuat skrip mandiri `deploy/windows/verifikasi-vm.ps1` (dan pintasan eksekusi batch `verifikasi-vm.bat`) yang dapat dijalankan oleh staf teknis Lapas di mesin VM tanpa parameter.
     - Menghasilkan laporan teks komprehensif di Desktop yang mengaudit: versi OS build Windows 11, status layanan `SPION-Web` (akun `LocalService`, restart recovery), tugas terjadwal, port jaringan, versi biner Apache & PHP, respons HTTP `/`, ACL folder data, indeks tabel `phone_logs`, `phones`, `employees` via `artisan db:table`, pencarian residu kata sandi di berkas log, serta penegakan `APP_DEBUG=false` tanpa pernah membocorkan rahasia atau isi berkas `.env`.
- **Alasan:** Menegakkan prinsip keamanan berlapis (*defense-in-depth*) dan pembatasan hak istimewa (*least privilege*) pada sistem operasi server lokal Lapas yang beroperasi sepenuhnya terisolasi secara offline.


---

### D-029: Penggantian Nama Aplikasi dari SPION menjadi SIPANDA dan Kompatibilitas Mundur Penuh (Perubahan N1)
- **Tanggal:** 2026-11-12
- **Status:** Disetujui PM (Perubahan N1)
- **Sumber Brief:** Perubahan N1 (Penggantian Nama Aplikasi SPION ke SIPANDA)
- **Keputusan:**
  1. **Rebranding Nama Aplikasi:**
     - Nama resmi aplikasi diganti secara menyeluruh dari SPION menjadi **SIPANDA** (Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin).
     - Kepanjangan resmi SIPANDA belum ditentukan oleh pihak klien, sehingga dilarang mengarang kepanjangan; subjudul resmi saat ini menggunakan `"Lapas Narkotika Kelas IIA Banjarmasin"` dan penanda `TODO-KEPANJANGAN` disematkan di seluruh kode untuk memudahkan pembaruan kepanjangan di masa depan.
  2. **Ruang Lingkup Perubahan Tampilan (Butir A):**
     - Antarmuka web (Blade/Livewire), title bar/tab peramban, navigasi sidebar dan mobile bottom bar, header, footer, halaman galat kustom (403, 404, 419, 500, 503), template stiker QR PDF, dan nama berkas unduhan/ekspor diperbarui ke SIPANDA.
  3. **Identitas Teknis & Backward-Compatibility CLI (Butir B):**
     - Konfigurasi aplikasi: dibuat `config/sipanda.php`, membaca variabel lingkungan `SIPANDA_*` dengan fallback `SPION_*`.
     - Perintah Artisan: signature utama diubah menjadi `sipanda:*` (`sipanda:backup`, `sipanda:restore`, `sipanda:init-admin`, `sipanda:deactivate-pegawai-accounts`, `sipanda:detect-still-inside`, `sipanda:generate-daily-report`, `sipanda:migrate-photos`) dengan properti alias `$aliases = ['spion:*']` untuk menjamin kompatibilitas mundur skrip atau scheduler lama.
     - Model `Setting` membaca fallback default dari `config('sipanda.*')`.
  4. **Pemasang Windows & Deployment (Butir C):**
     - Konfigurasi Inno Setup menghasilkan `SIPANDA-Setup-v*.exe`.
     - Windows Service utama bernama `SIPANDA-Web` (dengan pembersihan/penghentian otomatis layanan `SPION-Web` lama saat upgrade).
     - Task Scheduler didaftarkan sebagai `SIPANDA-Scheduler` & `SIPANDA-Backup-Harian`.
     - Skrip utilitas desktop: dibuat `ALAMAT-SIPANDA.txt`, `perbaiki-sipanda.ps1` & `.bat`, `kirim-diagnosa.ps1` & `.bat` (menghasilkan arsip `SIPANDA-Diagnosa-*.zip`), dan `pulihkan-backup.ps1` & `.bat`.
     - Nilai AppId GUID Inno Setup (`{{E68A91F2-7A1B-4C2E-8A95-46D98C1234AB}}`) dipertahankan agar pembaruan di atas instalasi beta lama terdeteksi secara otomatis tanpa menduplikasi registri uninstall Windows.
  5. **Token QR Dua Prefiks (Butir D):**
     - Token QR baru yang dihasilkan otomatis berawalan `SIPANDA-` (dibaca dari `config('sipanda.qr_prefix', 'SIPANDA-')`).
     - Komponen pemindai dan `ScanService` menerima validasi token berawalan `SIPANDA-` maupun token lama berawalan `SPION-` sehingga seluruh stiker barcode yang telah dicetak sebelumnya tetap berlaku tanpa perlu dicetak ulang.
  6. **Preservasi Skema Database & Riwayat (Aturan E):**
     - Sesuai instruksi PM, nama tabel dan kolom database (`phone_logs`, `phones`, `employees`, `violations`, dll) tidak disentuh sama sekali demi menjaga stabilitas data.
     - Riwayat migrasi lama tidak dimodifikasi.
     - Backing value enum Spatie Permission `UserRole::ADMIN_SPION` dipertahankan nilainya `'admin_spion'` pada basis data, dengan label antarmuka `'Administrator SIPANDA'`.
     - Entri log keputusan ADR lama (D-001 hingga D-028) dipertahankan utuh sebagai catatan historis.
- **Alasan:** Melakukan standardisasi identitas merek baru instansi sebelum aplikasi diserahterimakan dan dipasang secara resmi di Lapas Narkotika Kelas IIA Banjarmasin, dengan tetap menjaga keamanan data, stabilitas sistem, dan kompatibilitas penuh terhadap aset yang sudah ada.


---

### D-030: Distribusi Jalur B (Branch Release Git & ZIP) dengan Arsitektur Skrip PowerShell Lib Mandiri (Fitur G1)
- **Tanggal:** 2026-11-13
- **Status:** Disetujui PM (Fitur G1)
- **Sumber Brief:** Bagian 9A.12 (Jalur B)
- **Keputusan:**
  1. **Refaktor Logika Pemasangan ke PowerShell Lib Mandiri (`deploy/windows/lib/*.ps1`):**
     - Seluruh logika teknis instalasi, in-place upgrade (backup, migrasi, dan rollback otomatis), pencopotan aman (data-safe uninstallation), pengecekan prasyarat, registrasi layanan Windows Service Apache, tugas terjadwal (Task Scheduler), aturan Windows Firewall, izin sistem berkas (icacls Least Privilege), dan pembuatan pintasan desktop dipindahkan ke pustaka modular di `deploy/windows/lib/` (`Common.ps1`, `Prerequisites.ps1`, `Environment.ps1`, `Database.ps1`, `Services.ps1`, `Tasks.ps1`, `Firewall.ps1`, `Shortcuts.ps1`, `Lifecycle.ps1`, dan `Setup-Helper.ps1`).
     - Berkas Inno Setup (`sipanda-setup.iss` dan `spion-setup.iss`) kini murni berfungsi sebagai antarmuka wizard grafis (.exe) yang mendelegasikan eksekusi langsung ke `Setup-Helper.ps1` via `powershell.exe -NoProfile -ExecutionPolicy Bypass -File ...`.
     - Logika instalasi dijamin 100% konsisten antara penginstal visual (.exe) dan skrip mandiri tanpa duplikasi kode Pascal Script.
  2. **Skrip Klik-Ganda Jalur B (`pasang.bat`, `perbarui.bat`, `hapus.bat`, `cek.bat`):**
     - Disediakan berkas batch berorientasi pengguna awam di `deploy/windows/` (dan disalin ke root rilis) dengan enkoding CRLF dan elevasi hak akses Administrator otomatis (`net session` / `powershell Start-Process cmd -Verb RunAs`).
     - Berjalan secara idempoten (dapat diulang kapan saja tanpa efek samping merusak) dan menuliskan log terperinci ke `C:\SIPANDA-Data\logs\*.log`.
     - Mendukung penanganan path folder berspasi secara aman.
  3. **Penerbitan Branch Rilis Otomatis (`publish-release-branch.ps1`):**
     - Skrip membangun bundel produksi siap pakai yang identik dengan pemasang installer (aplikasi Laravel 13, vendor produksi `--no-dev --optimize-autoloader`, build assets Vite, runtime biner Apache 2.4 VS16 Win64, PHP 8.3 ZTS, template konfigurasi, dan skrip pemeliharaan).
     - Menghasilkan berkas `RELEASE-INFO.txt` memuat versi rilis, hash commit sumber, tanggal build, dan checksum SHA-256 bundel.
     - Melakukan pemindaian keamanan wajib (`Assert-NoSecretsInPath`) terhadap berkas `.env`, token, database SQLite, dan kunci privat, lalu membatalkan publikasi jika terdeteksi.
     - Membuat commit orphan lokal pada branch `release` menggunakan git plumbing (`git add`, `git write-tree`, `git commit-tree`, `git update-ref refs/heads/release`) tanpa beralih branch aktif (`sprint-7` tetap bersih).
     - Mematuhi Aturan 11: Tidak melakukan `git push` otomatis, melainkan mencetak instruksi manual bagi administrator (`git push -f origin release` dan panduan download ZIP).
  4. **Proteksi Keamanan Data Operasional (Data-Safe Architecture):**
     - Folder data (`C:\SIPANDA-Data`) dialokasikan terpisah di luar direktori program (`C:\SIPANDA`).
     - Perintah `git fetch` dan `git reset --hard origin/release` pada pembaruan Jalur B hanya memodifikasi berkas aplikasi di `C:\SIPANDA` dan tidak akan pernah menyentuh atau menghapus database `C:\SIPANDA-Data\database\database.sqlite`.
     - Skrip `hapus.bat` secara default mempertahankan folder `C:\SIPANDA-Data` untuk menjaga kelangsungan riwayat scan bila aplikasi dipasang kembali.
  5. **Pengujian & Dokumentasi:**
     - Seluruh 44 asersi uji deployment lulus di `deploy/windows/tests/Deployment.Tests.ps1`, termasuk uji simulasi dry-run instalasi, pembaruan, pencopotan aman, dan deteksi berkas rahasia.
     - Disediakan panduan instalasi awam lengkap di `docs/PANDUAN-INSTALASI-GIT.md` untuk Varian A (Git Clone) dan Varian B (Download ZIP).
- **Alasan:** Memenuhi kebutuhan distribusi alternatif bagi tim IT Lapas Narkotika Banjarmasin untuk memasang dan memperbarui aplikasi secara instan tanpa tergantung pada berkas installer .exe tunggal, dengan jaminan keamanan data dan otomatisasi pemeliharaan yang setara.
