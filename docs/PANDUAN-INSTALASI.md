# Panduan Instalasi SIPANDA Offline (Windows)
### Sistem Informasi Pengawasan dan Administrasi Perangkat Pegawai
**Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin**

Dokumen ini ditujukan bagi petugas atau tim pengelola teknologi informasi Lapas untuk melakukan instalasi aplikasi SIPANDA secara mandiri di komputer server lokal tanpa memerlukan koneksi internet (*100% Full Offline*).

---

## 1. Prasyarat Perangkat Keras & Lunak

Sebelum memulai instalasi, pastikan komputer server Lapas memenuhi kriteria berikut:

| Komponen | Spesifikasi Minimum | Rekomendasi |
|---|---|---|
| **Sistem Operasi** | Windows 10 64-bit (Build 17763+) | Windows 10/11 Pro 64-bit / Windows Server 2019+ |
| **Arsitektur CPU** | x64 (64-bit) | x64 Multi-core |
| **Memori (RAM)** | 4 GB | 8 GB atau lebih |
| **Ruang Penyimpanan** | Minimal 20 GB ruang bebas di Drive C:\ | SSD dengan ruang bebas ≥ 50 GB |
| **Jaringan (LAN)** | Kartu Jaringan LAN (Ethernet RJ-45) | IP Statis / DHCP Reservation pada Switch LAN |
| **Akses Pengguna** | Hak Administrator (*Administrator Privileges*) | Akun Administrator Lokal Komputer |
| **Peramban Web** | Google Chrome versi 100+ atau Microsoft Edge | Chrome / Edge versi terbaru |

> [!TIP]
> **Pemeriksaan Kelayakan Otomatis:**
> Sebelum memasang, Anda dapat menjalankan skrip pemeriksa prasyarat `cek-prasyarat.bat` yang tersedia di dalam paket instalasi. Skrip ini akan otomatis memeriksa RAM, ruang disk, versi Windows, port, dan menghasilkan file ringkasan `LAPORAN-PRASYARAT-SIPANDA.txt` langsung di Desktop Anda.

---

## 2. Peringatan Keamanan Windows (SmartScreen & Defender)

Karena pemasang SIPANDA dikompilasi khusus untuk keperluan dinas internal Lapas dan tidak menggunakan sertifikat berbayar komersial (*code-signing certificate*), Windows Defender SmartScreen kemungkinan akan memunculkan jendela proteksi biru:

```text
+-------------------------------------------------------+
|  Windows protected your PC                            |
|  Microsoft Defender SmartScreen prevented an         |
|  unrecognized app from starting.                      |
|                                                       |
|  [ More info ]                          [ Don't run ] |
+-------------------------------------------------------+
```

### Langkah Melewati SmartScreen:
1. Klik tautan bertuliskan **"Informasi selengkapnya"** (*More info*).
2. Tombol baru **"Tetap jalankan"** (*Run anyway*) akan muncul di bagian bawah.
3. Klik tombol **"Tetap jalankan"**.

### Verifikasi Keaslian Berkas (SHA-256 Checksum):
Untuk memastikan berkas instalasi tidak rusak atau dimodifikasi, Anda dapat memverifikasi nilai hash SHA-256 melalui PowerShell:
```powershell
Get-FileHash -Path ".\SIPANDA-Setup-v1.0.0.exe" -Algorithm SHA256
```
Cocokkan nilai hash yang muncul dengan nilai hash resmi yang tercantum pada berkas `CHECKSUM-SHA256.txt` di paket pengiriman.

---

## 3. Langkah Instalasi Berpandu (Wizard 5 Layar)

Jalankan berkas `SIPANDA-Setup-v1.0.0.exe` dengan cara **Klik Kanan → Run as administrator**.

```
+------------------------------------------------------------------------+
|                     PANDUAN WIZARD INSTALASI SIPANDA                   |
|                                                                        |
|  [Layar 1] Selamat Datang & Informasi Sistem                           |
|       ↓                                                                |
|  [Layar 2] Pemindaian Port Jaringan & IP LAN (Port 80 / 8080)          |
|       ↓                                                                |
|  [Layar 3] Pengaturan Instansi & Kata Sandi Administrator              |
|       ↓                                                                |
|  [Layar 4] Pemilihan Lokasi Folder Data (Default C:\SIPANDA-Data)      |
|       ↓                                                                |
|  [Layar 5] Pemasangan Selesai & Pembuatan Pintasan Desktop             |
+------------------------------------------------------------------------+
```

### Layar 1: Selamat Datang
* Pemasang menampilkan informasi ringkas mengenai aplikasi SIPANDA Lapas Narkotika Banjarmasin.
* Klik tombol **Lanjut >**.

### Layar 2: Deteksi Port & Alamat IP Jaringan
* Sistem otomatis mendeteksi ketersediaan port web:
  - Jika **Port 80** bebas: Dipilih sebagai port utama HTTP standar.
  - Jika **Port 80** sedang dipakai (misal IIS atau aplikasi lain): Otomatis beralih ke **Port 8080** tanpa bentrok.
* Alamat IP LAN server ditampilkan (misal: `http://192.168.1.10`). Alamat ini yang nantinya digunakan oleh PC Pos Jaga P2U.
* Klik tombol **Lanjut >**.

### Layar 3: Pengaturan Instansi & Kata Sandi Super Admin
*(Hanya muncul saat instalasi baru. Jika melakukan pembaruan/upgrade, layar ini otomatis dilewati).*
* **Nama Instansi:** Bawaan terisi `Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin`.
* **Kata Sandi Super Administrator:** Masukkan kata sandi administrator awal (minimal 10 karakter).
  > [!IMPORTANT]
  > Catat kata sandi ini dengan aman. Kata sandi ini digunakan untuk login perdana dengan username/email: `admin` / `admin@sipanda.local`.

### Layar 4: Pemilihan Folder Penyimpanan Data
* **Folder Data Utama:** Standar adalah `C:\SIPANDA-Data`.
  - Berisi basis data SQLite (`database\database.sqlite`), berkas log sistem, foto pegawai, dan folder cadangan (`backups\`).
  - Folder data sengaja dipisahkan dari folder program aplikasi (`C:\SIPANDA`) agar **data tetap utuh dan aman** saat aplikasi diperbarui atau dicopot.
* **Folder Cadangan Kedua (Opsional):** Disarankan mengarahkan ke drive eksternal atau flashdisk (misal: `D:\SIPANDA-Backup`).
* Klik **Lanjut >** lalu klik **Pasang**.

### Layar 5: Pemasangan Selesai
* Pemasang akan otomatis:
  1. Mengekstrak berkas aplikasi Laravel 11, web server Apache 2.4 Win64, dan runtime PHP 8.3 ZTS.
  2. Mengonfigurasi berkas lingkungan `.env` dan membangkitkan `APP_KEY` unik.
  3. Menjalankan migrasi skema tabel basis data SQLite (mode WAL).
  4. Mendaftarkan dan mengaktifkan Windows Service **SIPANDA-Web** (berjalan otomatis di latar belakang saat komputer hidup).
  5. Mendaftarkan **Task Scheduler** untuk auto-run scheduler per menit dan backup otomatis harian tiap pukul 02:00 WITA.
  6. Menambahkan aturan izin masuk pada **Windows Firewall** untuk port HTTP yang dipilih.
  7. Membuat berkas `ALAMAT-SIPANDA.txt` serta 4 pintasan mandiri di Desktop komputer.
* Centang opsi *"Buka SIPANDA di Peramban Web Sekarang"* dan klik **Selesai**.

---

## 4. Berkas `ALAMAT-SIPANDA.txt` & Akses Pos Jaga P2U

Setelah instalasi selesai, sebuah berkas teks bernama `ALAMAT-SIPANDA.txt` akan dibuat secara otomatis di Desktop komputer server. Berkas ini memuat:

```text
===============================================================================
                 ALAMAT AKSES APLIKASI SIPANDA (LAN POS JAGA)                  
               Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin               
===============================================================================

Alamat untuk PC ini (Server)   : http://localhost (atau http://localhost:8080)
Alamat untuk PC Pos Jaga (P2U) : http://192.168.1.XX (atau :8080)
Alamat Layar Scan Langsung     : http://192.168.1.XX/scan

Kredensial Super Admin Awal:
- Username / Email : admin / admin@sipanda.local
- Password         : (Sesuai kata sandi yang diisi saat instalasi)

CARA MENGAKSES DARI PC POS JAGA / KLIEN LAIN:
1. Pastikan PC Pos Jaga dan PC Server terhubung ke kabel LAN / switch yang sama.
2. Buka peramban Google Chrome atau Microsoft Edge di PC Pos Jaga.
3. Ketikkan alamat IP server di atas.
4. Buat bookmark/pintasan di browser untuk memudahkan petugas regu jaga P2U.
===============================================================================
```

---

## 5. Pintasan Mandiri di Desktop Server

Pemasang menyediakan pintasan resmi di Desktop untuk kemudahan operasional:

1. **Buka SIPANDA:** Membuka dashboard utama sistem di peramban web.
2. **Layar Scan SIPANDA:** Membuka langsung antarmuka pemindaian Pos P2U mode layar penuh.
3. **Perbaiki SIPANDA (`perbaiki-sipanda.bat`):** Alat diagnostik mandiri 1-klik untuk memeriksa keutuhan basis data (`PRAGMA integrity_check`), ruang disk, dan merestart layanan otomatis jika terhenti.
4. **Pulihkan SIPANDA dari Cadangan (`pulihkan-backup.bat`):** Wizard pemulihan mandiri untuk merestore data dari berkas ZIP cadangan.
5. **Kirim Diagnosa SIPANDA (`kirim-diagnosa.bat`):** Mengumpulkan berkas ZIP diagnosa teknis di Desktop (bebas dari data pribadi pegawai) untuk dikirimkan ke pihak pendamping teknis jika diperlukan.
6. **Peluncur Portabel Cepat (`mulai-dev.bat`, `bagikan-link.bat`, `berhenti-dev.bat`):** Untuk evaluasi cepat tanpa memasang Windows Service, cukup ekstrak folder dan klik ganda `mulai-dev.bat` untuk menjalankan Web + WhatsApp Baileys, serta `bagikan-link.bat` untuk membuat link online Cloudflare Tunnel dan mengirimkan tautan beserta QR code ke WhatsApp.
