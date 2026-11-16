# Panduan Build Pemasang Windows & Integritas Rantai Pasok (BUILD.md)
**Sistem Informasi Pengawasan dan Administrasi Perangkat Pegawai (SIPANDA)**  
**Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin**

Dokumen ini memuat spesifikasi komponen vendor pihak ketiga, rekam jejak integritas kriptografis (SHA-256), ketentuan lisensi, serta prosedur perakitan (*build*) pemasang offline Windows (`SIPANDA-Setup-vX.Y.Z.exe`).

---

## 1. Daftar Komponen Biner Pihak Ketiga (Third-Party Vendors)

Semua biner vendor yang dibundel ke dalam pemasang SIPANDA wajib berasal dari sumber resmi terpercaya dan diverifikasi menggunakan hash SHA-256 sebelum proses pengemasan Inno Setup.

| Komponen | Nama Berkas | Versi | Sumber Resmi | Hash SHA-256 Resmi | Lisensi |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Apache HTTP Server** | `httpd-2.4.57-win64-VS16.zip` | 2.4.57 Win64 (VS16) | [Apache Lounge VS16 Archive](https://www.apachelounge.com/download/VS16/) | `210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2` | Apache License 2.0 (Bundled: OpenSSL, APR, PCRE) |
| **PHP Runtime (ZTS)** | `php-8.3.16-Win32-vs16-x64.zip` | 8.3.x Thread Safe (ZTS) x64 | [PHP for Windows Archive](https://windows.php.net/downloads/releases/archives/) | Terverifikasi via direktori sistem / rilis resmi | The PHP License v3.01 |
| **Visual C++ Redist** | `VC_redist.x64.exe` | 2015-2022 (v14.40+) | [Microsoft Official Link](https://aka.ms/vs/17/release/vc_redist.x64.exe) | Terverifikasi via Microsoft digital signature | Microsoft Software License Terms |

---

## 2. Langkah Unduh Manual Komponen Vendor

Bila biner vendor belum tersedia di lingkungan build, unduh secara manual mengikuti instruksi berikut:

### A. Apache HTTP Server 2.4 (Apache Lounge)
1. Kunjungi tautan arsip resmi Apache Lounge: `https://www.apachelounge.com/download/VS16/`
2. Unduh berkas biner `httpd-2.4.57-win64-VS16.zip`.
3. Validasi checksum berkas dengan PowerShell:
   ```powershell
   Get-FileHash -Path "httpd-2.4.57-win64-VS16.zip" -Algorithm SHA256
   ```
   Pastikan hash persis: `210B8D3610729B5DA8B223CE914EAF5F553D77F8EEE106B5804E6271C3AB15E2`.
4. Letakkan berkas zip tersebut ke folder `deploy/windows/vendor/`.

### B. PHP 8.3 Thread Safe (ZTS) x64
1. Kunjungi repositori resmi PHP untuk Windows: `https://windows.php.net/downloads/releases/archives/` (atau direktori unduhan aktif).
2. Unduh paket build **VS16 x64 Thread Safe** (ZTS) untuk memastikan ketersediaan modul integrasi Apache `php8apache2_4.dll`.
3. Letakkan biner PHP di `deploy/windows/vendor/` atau pastikan CLI `php.exe` (versi ZTS) terdaftar di sistem PATH / WinGet.

### C. Microsoft Visual C++ 2015-2022 Redistributable (x64)
1. Unduh installer resmi langsung dari Microsoft: `https://aka.ms/vs/17/release/vc_redist.x64.exe`.
2. Simpan di direktori `deploy/windows/vendor/` bila ingin disertakan langsung ke dalam bundel distribusi offline.

---

## 3. Penegakan Verifikasi SHA-256 Otomatis pada Skrip Build

Skrip build `deploy/windows/build-installer.ps1` secara otomatis memvalidasi hash SHA-256 biner vendor sebelum ekstraksi bundel:
- Jika hash berkas biner berbeda dari nilai acuan di atas, skrip langsung memutus proses build (`throw`) dengan pesan galat keamanan rantai pasok (*supply chain tampering alert*).
- Proses kompilasi Inno Setup tidak akan dieksekusi bila ada ketidaksesuaian biner vendor.

---

## 4. Prosedur Menjalankan Build Pemasang SIPANDA

1. Buka PowerShell sebagai Administrator.
2. Navigasi ke direktori root proyek:
   ```powershell
   cd "path\ke\folder\sipanda"
   ```
3. Eksekusi skrip build:
   ```powershell
   powershell -ExecutionPolicy Bypass -File deploy\windows\build-installer.ps1 -Version "1.0.0"
   ```
4. Output installer akan tersimpan di `deploy/windows/Output/SIPANDA-Setup-v1.0.0.exe` disertai pencatatan hash SHA-256 rilis.
