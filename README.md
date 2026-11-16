# SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin

**SIPANDA** (*Sistem Informasi Pengawasan dan Administrasi Perangkat*) adalah aplikasi web pencatatan, pengawasan, dan administrasi keluar-masuk handphone pribadi milik **pegawai** di Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin (Kantor Wilayah Kementerian Hukum dan HAM / Kementerian Imigrasi dan Pemasyarakatan Kalimantan Selatan). Sistem menggunakan teknologi barcode/QR Code yang dipindai di Pos Pintu Utama (P2U) untuk mencatat lalu lintas perangkat secara real-time pada jaringan lokal (LAN) instansi dengan zona waktu **WITA (Asia/Makassar)**.

---

## ⚠️ Batasan & Prinsip Privasi (Yang BUKAN SIPANDA)

Untuk menghindari kesalahpahaman dan mematuhi **UU Pelindungan Data Pribadi (UU PDP) No. 27 Tahun 2022**:
- **BUKAN spyware / penyadapan:** Tidak membaca isi pesan, kontak, riwayat panggilan, atau galeri HP.
- **BUKAN MDM (*Mobile Device Management*):** Tidak ada perangkat lunak atau agen yang dipasang pada HP pribadi pegawai.
- **BUKAN pelacak lokasi:** Tidak menggunakan GPS maupun pelacakan koordinat fisik.
- **BUKAN pengawas warga binaan:** Khusus untuk administrasi HP dinas/pribadi pegawai yang memiliki izin resmi masuk ke dalam lingkungan Lapas.

---

## 🛠️ Stack Teknologi

| Komponen | Teknologi |
|---|---|
| **Framework Backend** | [Laravel 11](https://laravel.com) (PHP 8.3) |
| **Database** | SQLite mode WAL (*Write-Ahead Logging*) sebagai default; opsi MySQL 8 via `.env` |
| **Frontend** | Blade + [Livewire 3](https://livewire.laravel.com) + [Tailwind CSS](https://tailwindcss.com) + [Alpine.js](https://alpinejs.dev) |
| **Visualisasi Data** | Chart.js (offline bundle) |
| **Manajemen Peran & Akses** | `spatie/laravel-permission` (6 Role: `super_admin`, `admin_spion`, `petugas_p2u`, `validator`, `pimpinan`, `pegawai`) |
| **Audit & Log Perubahan** | `spatie/laravel-activitylog` |
| **Pencadangan Data** | `spatie/laravel-backup` |
| **Generator QR & Dokumen** | `simplesoftwareio/simple-qrcode`, `barryvdh/laravel-dompdf`, `maatwebsite/excel` |
| **WhatsApp Gateway** | Node.js + `@whiskeysockets/baileys` (Multi-device, lokal mandiri) |
| **Pengujian Otomatis** | Pest 3 / PHPUnit 11 (274 tests, 1.666 assertions) |
| **Distribusi & Deploy** | **Jalur I (Utama):** Installer Windows offline (.exe via Inno Setup + Windows Service)<br>**Jalur D (Cadangan):** Docker Compose |

---

## 📥 1. Panduan Instalasi (Install)

### A. Prasyarat Sistem
Pastikan komputer server atau mesin pengembang telah terpasang:
- **PHP 8.3** (dengan ekstensi wajib: `pdo_sqlite`, `sqlite3`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `zip`)
- **Composer 2.x**
- **Node.js 20+** & **npm**
- **Git**

### B. Langkah Instalasi Langkah demi Langkah

```bash
# 1. Klon repositori dari GitHub
git clone https://github.com/Morfz/sipanda.git
cd sipanda

# 2. Siapkan berkas konfigurasi lingkungan (.env)
cp .env.example .env

# 3. Pasang seluruh dependensi PHP (Backend)
composer install

# 4. Pasang seluruh dependensi JavaScript (Frontend)
npm install

# 5. Pasang dependensi layanan WhatsApp Gateway (Lokal)
cd services/whatsapp
npm install
cd ../..

# 6. Buat kunci enkripsi aplikasi (Application Key)
php artisan key:generate

# 7. Siapkan basis data SQLite awal
# Opsi A (Produksi / Database Bersih - Direkomendasikan):
php artisan migrate --seed

# Opsi B (Pengujian / Mengisi Data Demo Pegawai & Riwayat Dummy):
php artisan migrate --seed --demo

# 8. Buat tautan simbolis penyimpanan publik (Storage Link)
php artisan storage:link

# 9. Kompilasi aset frontend (CSS & JS)
npm run build
```

> [!NOTE]
> Untuk instalasi lingkungan produksi Windows menggunakan installer berpandu tanpa command line (*Wizard Installer .exe*), silakan merujuk ke panduan terpisah di [docs/PANDUAN-INSTALASI.md](file:///docs/PANDUAN-INSTALASI.md).

---

## ▶️ 2. Panduan Memulai (Memulai / Start)

Aplikasi SIPANDA terdiri dari **Web Server (Laravel)**, **Layanan WhatsApp Gateway**, dan **Pemeriksa Jadwal Otomatis (Scheduler)**. Jalankan komponen berikut:

### A. Menjalankan Server Utama Web
Buka terminal dan jalankan:
```bash
php artisan serve
```
Aplikasi web dapat langsung diakses melalui browser pada alamat:
👉 **`http://localhost:8000`** *(atau gunakan IP komputer lokal server pada jaringan LAN, contoh: `http://192.168.1.10:8000`)*.

### B. Menjalankan Layanan Notifikasi WhatsApp (Opsional / Dianjurkan)
Untuk mengaktifkan pengiriman notifikasi pemindaian, pengingat validator, dan pengiriman rekap PDF otomatis ke WhatsApp:
```bash
cd services/whatsapp
npm start
```
*Pada terminal WhatsApp akan muncul QR Code interaktif. Pindai QR Code tersebut menggunakan aplikasi WhatsApp di ponsel pengirim resmi instansi.*

### C. Menjalankan Penjadwal Otomatis (*Scheduler*)
Agar pengingat validator harian dan pengiriman laporan harian otomatis dikirim sesuai jam yang diatur di menu Pengaturan:
```bash
php artisan schedule:work
```
*(Pada lingkungan server Windows produksi, jadwal ini didaftarkan via Windows Task Scheduler).*

### D. Akun Masuk Bawaan (*Default Login Credentials*)

Setelah migrasi awal, akun bawaan berikut siap digunakan:

| Peran (*Role*) | Username | Password Bawaan | Hak Akses Utama |
|---|---|---|---|
| **Super Admin** | `superadmin` | `password` | Pengaturan instansi, kelola pengguna, audit log, backup, reset data demo |
| **Admin SIPANDA** | `admin` | `password` | Master pegawai, registrasi & persetujuan HP, cetak stiker QR, laporan |
| **Petugas P2U** | `p2u` | `password` | Layar pemindaian QR masuk/keluar, pencarian manual darurat (F2) |
| **Validator Harian** | `validator` | `password` | Pengesahan rekapitulasi harian (Ka. KPLP), penanganan anomali |
| **Pimpinan** | `pimpinan` | `password` | Dashboard eksekutif, rekapitulasi, dan monitoring berkala (Kalapas) |

> [!IMPORTANT]
> Segera ganti kata sandi bawaan pada saat pertama kali sistem diimplementasikan di lingkungan produksi melalui menu **Profil**.

---

## 📱 3. Panduan Menggunakan (Menggunakan / Alur Operasional)

### Alur Kerja Operasional Harian:

```
[1. PENGATURAN INSTANSI] ──> Lengkapi nama Lapas, Kanwil Kalsel, logo, NIP pejabat, jam reminder WA
          │
[2. DATA PEGAWAI & HP]  ──> Input pegawai & perangkat HP ──> Setujui (Approve) ──> Cetak Stiker QR
          │
[3. POS JAGA P2U]       ──> Pegawai datang/pulang ──> Scan QR HP (Masuk/Keluar) ──> Feedback Suara
          │
[4. PENGAWASAN ANOMALI] ──> Deteksi otomatis: Over Limit, Double Scan, HP Belum Keluar
          │
[5. VALIDASI KA. KPLP]  ──> Validator menerima notifikasi WA ──> Periksa & Sahkan Rekap Harian (Kunci Log)
          │
[6. LAPORAN & REKAP]    ──> Otomatis terkirim ke WA Kalapas/Grup + Cetak Naskah Dinas PDF / Excel
```

### Rincian Penggunaan Fitur Utama:

1. **Pengaturan Instansi Fleksibel (`/system/settings`)**:
   - Dapat diakses oleh `super_admin`.
   - Mengatur hierarki kementerian (*Kementerian Imigrasi dan Pemasyarakatan*), Kantor Wilayah (*Kalimantan Selatan*), Nama Lapas (*Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin*), alamat, nomor telepon, logo instansi, serta NIP dan nama pejabat penandatangan.
   - Mengatur **jam pengiriman reminder validator** dan **jam pengiriman laporan harian otomatis**.
   - Menyediakan fitur **Pembersihan Data Demo** dengan konfirmasi kata sandi untuk mengosongkan data transaksi uji coba tanpa merusak akun login sistem.

2. **Pendaftaran Pegawai & Registrasi Handphone (`/employees` & `/phones`)**:
   - Daftarkan pegawai secara manual atau melalui impor massal Excel.
   - Daftarkan perangkat handphone pegawai (Merek, Tipe, Warna, IMEI).
   - Setujui (*Approve*) perangkat dan cetak stiker QR:
     - **Cetak Satuan:** Ukuran saku label 64mm × 38mm.
     - **Cetak Massal A4:** Memuat 15 label per lembar lengkap dengan garis potong.

3. **Layar Pemindaian Pos Pintu Utama (`/scan`)**:
   - Petugas P2U membuka layar pemindaian dalam mode layar penuh (*fullscreen*).
   - Arahkan barcode scanner USB ke stiker QR handphone pegawai:
     - 🟢 **Hijau (Berhasil):** Nada chime ganda berbunyi, arah MASUK/KELUAR tercatat otomatis, kartu pegawai ditampilkan.
     - 🔴 **Merah (Anomali/Ditolak):** Nada buzzer peringatan berbunyi (QR tidak dikenal, izin ditolak/dicabut, atau pemindaian ganda).
   - **Pencarian Manual (F2):** Fitur cadangan jika kode QR stiker rusak atau scanner terkendala.

4. **Validasi Harian & Penanganan Anomali (`/validations` & `/violations`)**:
   - Setiap akhir hari operasional, Ka. KPLP memeriksa statistik harian.
   - Menekan tombol **Sahkan Validasi** untuk mengunci log pada tanggal tersebut agar tidak dapat diubah kembali.
   - Menindaklanjuti temuan anomali atau HP yang belum keluar saat jam dinas berakhir.

5. **Laporan & Distribusi WhatsApp (`/reports`)**:
   - Mengunduh laporan rekapitulasi berkala dalam format **PDF Resmi** (lengkap dengan kop surat dinas dan barcode verifikasi) atau format **Excel (.xlsx)**.
   - Menekan tombol **Kirim Rekap ke WhatsApp** untuk mengirim ringkasan teks lengkap dengan **lampiran berkas PDF laporan** secara langsung ke nomor validator atau grup dinas.

---

## ⏹️ 4. Panduan Mengakhiri (Mengakhiri / Stop & Pemeliharaan)

### A. Menghentikan Layanan Aplikasi
Jika Anda menjalankan aplikasi dalam mode pengembangan lokal:
1. Pindah ke jendela terminal tempat `php artisan serve` berjalan, lalu tekan:
   ```
   Ctrl + C
   ```
2. Pindah ke jendela terminal layanan WhatsApp Gateway dan Scheduler, lalu tekan:
   ```
   Ctrl + C
   ```
*(Jika menggunakan installer Windows Service, layanan berjalan di latar belakang secara otomatis dan dapat dikelola melalui menu `services.msc` atau pintasan Kontrol Layanan SIPANDA).*

### B. Prosedur Keluar Akun (*Logout*) yang Aman
- Klik nama akun Anda pada sudut kanan atas bilah navigasi.
- Pilih menu **Keluar (Logout)**.
- Tindakan ini akan mengakhiri sesi aktif (*session flush*) dan mencegah akses tidak sah oleh petugas lain pada komputer bersama.

### C. Pencadangan Data Mandiri Sebelum Mematikan / Pembaruan (*Backup*)
Sebelum melakukan pembaruan kode atau mematikan server dalam waktu lama, sangat disarankan melakukan pencadangan:
```bash
# Melalui terminal:
php artisan sipanda:backup

# Atau melalui peramban:
# Masuk sebagai Super Admin -> Menu Pengaturan / Status Sistem -> Klik "Mulai Pencadangan Manual"
```
Berkas cadangan berupa arsip ZIP berisi basis data SQLite dan berkas konfigurasi akan tersimpan aman di direktori `storage/app/backups/`.

### D. Pemulihan Data (*Restore*)
Jika dibutuhkan pemulihan data dari berkas cadangan:
```bash
php artisan sipanda:restore {nama-berkas-backup.zip}
```

### E. Pembersihan Cache (*Cache Optimization*)
Jika terjadi perubahan konfigurasi atau pembaruan kode aplikasi:
```bash
php artisan optimize:clear
```

---

## 🧪 Menjalankan Pengujian Otomatis

Aplikasi ini dilengkapi pengujian menyeluruh dengan standar integritas tinggi:

```bash
# Jalankan seluruh rangkaian 274 pengujian fitur dan unit
php -d memory_limit=512M artisan test
```

Seluruh pengujian dirancang mencakup otorisasi peran (RBAC), alur scan P2U, deteksi anomali, validasi harian, integrasi WhatsApp, ekspor dokumen, pengamanan audit trail, hingga skenario pencadangan dan pemulihan.

---

## 📑 Dokumentasi & Referensi Lanjutan

Informasi teknis dan panduan operasional lebih mendalam tersedia pada direktori [`docs/`](file:///docs):
- [docs/PANDUAN-PENGGUNA.md](file:///docs/PANDUAN-PENGGUNA.md): Buku panduan operasional lengkap untuk masing-masing peran pengguna (*Petugas P2U, Admin, Ka.KPLP, Kalapas, Super Admin*).
- [docs/PANDUAN-INSTALASI.md](file:///docs/PANDUAN-INSTALASI.md): Panduan instalasi mandiri offline untuk server Windows (Inno Setup & Apache Service).
- [docs/PANDUAN-BACKUP-PULIHKAN.md](file:///docs/PANDUAN-BACKUP-PULIHKAN.md): Prosedur standar operasional (SOP) pencadangan darurat dan pemulihan bencana.
- [docs/BRIEF.md](file:///docs/BRIEF.md): Kerangka acuan kerja (*Terms of Reference*) dan arsitektur sistem.
- [docs/CONVENTIONS.md](file:///docs/CONVENTIONS.md): Standar kode, konvensi penamaan, dan aturan bisnis.
- [docs/CHANGELOG.md](file:///docs/CHANGELOG.md): Catatan riwayat rilis dan penambahan fitur pada setiap sprint.

---

*Hak Cipta © 2026 Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin. Dikembangkan untuk ketertiban, keamanan, dan transparansi administrasi kedinasan.*
