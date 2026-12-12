# SIPANDA — Lapas Kelas II Banjarmasin (v1.4.2)

**SIPANDA** (*Sistem Informasi Pengawasan dan Administrasi Perangkat*) adalah aplikasi web pencatatan, pengawasan, dan administrasi keluar-masuk handphone pribadi maupun dinas milik **pegawai** di lingkungan **Lapas Kelas II Banjarmasin** (Kantor Wilayah Kementerian Imigrasi dan Pemasyarakatan Kalimantan Selatan). Pemindaian barcode/QR Code dilakukan di Pos Pintu Utama (P2U) secara *real-time* pada jaringan lokal (LAN) maupun daring dengan zona waktu **WITA (Asia/Makassar)**.

---

## ⚠️ Prinsip Privasi & Batasan Sistem

Mematuhi **UU Pelindungan Data Pribadi (UU PDP) No. 27 Tahun 2022**, SIPANDA dirancang semata-mata sebagai pencatat administrasi perangkat pegawai di pintu masuk:
- **BUKAN spyware / penyadapan:** Tidak membaca isi pesan, kontak, riwayat panggilan, atau galeri handphone.
- **BUKAN MDM (*Mobile Device Management*):** Tidak ada aplikasi atau agen tambahan yang dipasang di handphone pegawai.
- **BUKAN pelacak lokasi:** Tidak memakai GPS maupun pelacakan koordinat fisik.
- **Khusus perangkat pegawai:** Mencatat izin dan lalu lintas masuk-keluar handphone milik pegawai yang memiliki izin resmi.

---

## 🛠️ Stack Teknologi

| Komponen | Teknologi |
|---|---|
| **Framework Backend** | [Laravel 13](https://laravel.com) (PHP 8.3 ZTS) |
| **Database** | SQLite mode WAL (*Write-Ahead Logging*) secara default |
| **Frontend** | Blade + [Livewire 3](https://livewire.laravel.com) + [Tailwind CSS](https://tailwindcss.com) + [Alpine.js](https://alpinejs.dev) |
| **Visualisasi Data** | Chart.js (offline bundle) |
| **Manajemen Peran & Akses** | `spatie/laravel-permission` (3 Role aktif: `admin_spion`, `petugas_p2u`, `validator`) |
| **Audit & Log Perubahan** | `spatie/laravel-activitylog` |
| **Generator QR & Dokumen** | `simplesoftwareio/simple-qrcode`, `barryvdh/laravel-dompdf`, `maatwebsite/excel` |
| **WhatsApp Gateway** | Node.js + `@whiskeysockets/baileys` (multi-device lokal pada port `3721`) |
| **Konektivitas Daring** | Cloudflare Tunnel (`cloudflared`) tanpa konfigurasi router/IP publik |
| **Desktop Control Panel** | Native .NET WPF (`SIPANDA-Panel.exe`) |
| **Distribusi Produksi** | Installer offline Windows (`SIPANDA-Setup-v*.exe` via Inno Setup 6, Apache 2.4 Windows Service) |

---

## 📥 1. Instalasi & Menjalankan Sistem

### A. Server Produksi Lapas (Rekomendasi Utama — Installer Offline `.exe`)

Gunakan berkas installer **`SIPANDA-Setup-v1.4.2.exe`** dari [GitHub Releases](https://github.com/Morfz/sipanda/releases/latest) untuk memasang aplikasi secara penuh dan terisolasi di PC Server Lapas:

1. Klik kanan **`SIPANDA-Setup-v1.4.2.exe`** ➔ pilih **Run as administrator**.
2. Ikuti wizard instalasi: tentukan folder aplikasi (mis. `C:\SIPANDA` atau `D:\SIPANDA`), folder data terpisah (default `C:\SIPANDA-Data`), port HTTP otomatis (`80` / `8080`), dan **kata sandi awal akun Admin** (minimal 10 karakter).
3. Pemasang otomatis memasang Apache 2.4 + PHP 8.3 ZTS sebagai layanan Windows (**`SIPANDA-Web`**), aturan Firewall, serta jadwal pencadangan dan deteksi otomatis melalui Task Scheduler.
4. Setelah selesai, kelola seluruh sistem lewat aplikasi desktop **Panel Kontrol SIPANDA** (`SIPANDA-Panel.exe`) dari Start Menu:
   - **Web Server:** Mulai, hentikan, atau restart layanan Apache/Laravel.
   - **Notifikasi WA:** Jalankan gateway Baileys & pindai QR Code WhatsApp dinas langsung di panel.
   - **Link Online Antar-Jaringan:** Aktifkan Cloudflare Tunnel dan bagikan URL HTTPS / QR Code untuk PC P2U atau Kasubsi Keamanan yang berbeda jaringan.
   - **Pemeliharaan & Pembaruan:** Cek Pembaruan otomatis ke GitHub Releases, Perbaiki Sistem (`perbaiki-sipanda`), Pulihkan Backup (`pulihkan-backup`), Kirim Diagnosa anonim (`kirim-diagnosa`), hingga Uninstall (`hapus`).
5. **Akses dari Komputer Lain (LAN):**
   - **PC Admin / Kasubsi Keamanan:** `http://[IP-PC-SERVER]` *(atau URL Cloudflare Tunnel bila beda jaringan)*
   - **PC Pos Jaga P2U:** `http://[IP-PC-SERVER]/scan`

> [!NOTE]
> Seluruh database SQLite, foto pegawai, log operasional, dan file backup disimpan terpisah di `C:\SIPANDA-Data` sehingga aman saat upgrade versi atau instalasi ulang.

---

### B. Evaluasi Cepat / Mode Pengembangan Lokal

Untuk mencoba langsung dari repositori tanpa memasang Windows Service:

1. **Peluncur 1-Klik (`*.bat`):**
   - **`mulai-dev.bat`**: Menyalakan Web Server Laravel (`http://127.0.0.1:8000`) dan WhatsApp Gateway (`http://127.0.0.1:3721`).
   - **`bagikan-link.bat`**: Membuka terowongan Cloudflare Tunnel untuk tautan publik HTTPS sementara.
   - **`berhenti-dev.bat`**: Menghentikan server Laravel, WhatsApp Gateway, dan `cloudflared`.
2. **Manual CLI Pengembang:**
   ```bash
   git clone https://github.com/Morfz/sipanda.git
   cd sipanda
   cp .env.example .env
   composer install
   npm install
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   php artisan serve
   ```

---

## 🔐 2. Peran Pengguna & Akun Masuk

SIPANDA menggunakan **3 peran aktif**:

| Peran (*Role*) | Kode Role | Username Dev | Password Dev (`local/testing`) | Hak Akses Utama |
|---|---|---|---|---|
| **Admin** | `admin_spion` | `admin` | `PasswordSPION2026!` | Kelola pegawai, registrasi HP (langsung aktif), cetak stiker QR, pengguna, pengaturan instansi, backup/restore, audit log, laporan |
| **Petugas P2U** | `petugas_p2u` | `p2u` | `PasswordSPION2026!` | Layar scan barcode/QR keluar-masuk (`/scan`) & pencarian manual `F2` |
| **Kasubsi Keamanan** | `validator` | `validator` | `PasswordSPION2026!` | Monitoring dashboard, verifikasi & penguncian validasi harian, penanganan anomali, laporan |

> [!IMPORTANT]
> Pada instalasi **produksi** melalui installer `.exe`, **akun demo tidak dibuat otomatis**—hanya akun Admin awal yang Anda tentukan sandinya saat wizard instalasi.

---

## 📱 3. Alur & Fitur Utama

1. **Data Pegawai & Handphone (`/employees`, `/phones`)**: Input pegawai manual atau impor Excel/CSV, daftarkan handphone pegawai (langsung berstatus aktif tanpa antrean persetujuan terpisah), lalu cetak stiker QR satuan (`64mm × 38mm`) maupun massal lembar A4.
2. **Layar Scan P2U (`/scan`)**: Pemindaian QR barcode USB di Pos Pintu Utama dengan umpan balik visual & audio (chime sukses / buzzer anomali) serta pencarian manual (`F2`).
3. **Deteksi Anomali & Validasi Harian (`/violations`, `/validations`)**: Deteksi otomatis *Double Scan*, *Over Limit*, dan *HP Belum Keluar* (`STILL_INSIDE`), diikuti pemeriksaan serta penguncian log harian oleh **Kasubsi Keamanan**.
4. **Laporan Resmi & Pengiriman WhatsApp (`/reports`)**: Ekspor laporan **PDF** berkop dinas **Lapas Kelas II Banjarmasin** dan **Excel (.xlsx)**, serta kirim ringkasan rekap harian langsung ke WhatsApp.
5. **Sistem & Pencadangan (`/system/settings`, `/system/status`, `/system/audit-log`)**: Pengaturan jam kerja/notifikasi, pemeriksaan kesehatan database SQLite, backup/restore manual maupun terjadwal, dan paket diagnosa tanpa data pribadi.

---

## 🏗️ 4. Kompilasi Installer Windows (Pengembang)

Untuk membangun ulang `SIPANDA-Setup-v1.4.2.exe` di Windows (membutuhkan PHP 8.3 ZTS, Composer, Inno Setup 6, dan `.NET Framework 4.8 csc.exe`):

```powershell
# Klik ganda / jalankan lewat PowerShell:
powershell -NoProfile -ExecutionPolicy Bypass -File deploy\windows\build-installer.ps1 -Version "1.4.2"
# atau jalankan deploy\windows\build-installer.bat
```

Skrip akan membuat bundel produksi bebas dependensi dev (`composer install --no-dev --optimize-autoloader`), memverifikasi SHA-256 biner Apache, mengompilasi `SIPANDA-Panel.exe`, dan menghasilkan berkas `.exe` di `deploy\windows\Output\`.

---

## 🧪 5. Pengujian Otomatis

Seluruh rangkaian pengujian aplikasi dan skrip deployment Windows diverifikasi lulus:

```bash
# Pengujian Unit & Fitur Laravel (Pest)
php -d memory_limit=512M vendor/bin/pest --compact
```
- **Hasil Pest:** `292 passed (1.609 assertions)`

```powershell
# Pengujian Konfigurasi & Skrip Deployment Windows
powershell -NoProfile -ExecutionPolicy Bypass -File deploy\windows\tests\Deployment.Tests.ps1
```
- **Hasil Deployment Tests:** `41/41 lulus`

---

## 📑 Dokumentasi Tambahan

- [docs/PANDUAN-PENGGUNA.md](docs/PANDUAN-PENGGUNA.md): Panduan operasional per peran (*Admin, Petugas P2U, Kasubsi Keamanan*).
- [docs/PANDUAN-INSTALASI.md](docs/PANDUAN-INSTALASI.md): Panduan instalasi offline Windows & penggunaan Panel Kontrol.
- [docs/PANDUAN-BACKUP-PULIHKAN.md](docs/PANDUAN-BACKUP-PULIHKAN.md): Prosedur pencadangan dan pemulihan data SQLite.
- [docs/TROUBLESHOOTING.md](docs/TROUBLESHOOTING.md): Penanganan kendala umum operasional & WhatsApp Gateway.
- [docs/BUILD.md](docs/BUILD.md): Spesifikasi teknis build installer produksi & integritas SHA-256 vendor.
- [docs/CHANGELOG.md](docs/CHANGELOG.md): Riwayat perubahan versi aplikasi.

---

*Dikembangkan untuk **Lapas Kelas II Banjarmasin** oleh **[MorfzStudio](https://morfz.github.io/)**.*
