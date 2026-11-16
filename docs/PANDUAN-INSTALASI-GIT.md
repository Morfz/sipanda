# PANDUAN INSTALASI & PEMELIHARAAN SIPANDA (JALUR B: GIT & ZIP)
**Sistem Informasi Pengawasan Handphone (SIPANDA)**  
*Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin*

---

## 1. Pendahuluan & Ringkasan Arsitektur

SIPANDA mendukung metode pemasangan **Jalur B (Distribusi Branch Release)** selain pemasang berkas tunggal (`.exe`). Jalur ini ditujukan bagi Administrator IT Lapas yang memerlukan pemasangan cepat, pembaruan otomatis via Git, atau instalasi di komputer server tanpa menjalankan installer visual.

### Pemisahan Folder Aplikasi dan Data (Data-Safe Architecture)

Untuk menjamin keamanan data operasional, riwayat pengawasan, dan cadangan basis data, SIPANDA menerapkan pemisahan direktori mutlak:

```
+-------------------------------------------------------------+
| C:\SIPANDA (Folder Aplikasi / Program)                     |
| - Berkas PHP, Apache 2.4, vendor Laravel, skrip .bat & .ps1 |
| - Dapat diperbarui, ditimpa, atau di-reset kapan saja       |
| - Tidak memuat riwayat data maupun kredensial sensitif      |
+-------------------------------------------------------------+
                              |
                     (Membaca & Menulis)
                              v
+-------------------------------------------------------------+
| C:\SIPANDA-Data (Folder Data Operasional)                   |
| +-- database\database.sqlite (Basis Data Utama)             |
| +-- backups\ (Cadangan Harian & Pra-Pembaruan)              |
| +-- logs\ (Catatan Aktivitas, Audit & Pemasangan)           |
| +-- storage\ (Foto Handphone Pegawai)                       |
| -> AMAN: Tidak pernah tersentuh oleh 'git reset' / upgrade  |
+-------------------------------------------------------------+
```

> [!IMPORTANT]
> Seluruh data operasional (database, log pengawasan, dan foto handphone) disimpan di luar folder aplikasi (`C:\SIPANDA-Data`). Menjalankan pembaruan atau `git reset --hard` pada folder `C:\SIPANDA` **tidak akan pernah menghapus data pengawasan**.

---

## 2. Perbandingan Dua Varian Pemasangan

| Parameter | Varian A: Git Clone | Varian B: Download ZIP |
| :--- | :--- | :--- |
| **Kebutuhan Perangkat Lunak** | Git for Windows terpasang | Hanya utilitas bawaan Windows (Ekstrak ZIP) |
| **Kecepatan Unduh** | Sangat Cepat (hanya branch `release`) | Cepat (1 berkas arsip .zip) |
| **Proses Pembaruan** | Otomatis 1-klik (`perbarui.bat` via Git) | Unduh ZIP baru -> Timpa berkas -> `perbarui.bat` |
| **Rekomendasi Pengguna** | Server yang memiliki akses internet berkala | Server offline / air-gapped atau tanpa Git CLI |

---

## 3. Varian A: Pemasangan Menggunakan Git Clone

Diagram alur pemasangan Varian A:

```
[1. Siapkan Akun GitHub]
         |
         v
[2. Pasang Git for Windows] -> Login via Git Credential Manager
         |
         v
[3. Git Clone Branch 'release'] -> git clone -b release ... C:\SIPANDA
         |
         v
[4. Jalankan pasang.bat] (Run as Administrator)
         |
         +--> Periksa Prasyarat & Buat C:\SIPANDA-Data
         +--> Konfigurasi .env, Apache 2.4 & PHP 8.3
         +--> Pasang Layanan Windows: SIPANDA-Web
         +--> Pasang Tugas Terjadwal (Scheduler & Backup)
         +--> Buka Port Firewall & Buat Pintasan Desktop
         |
         v
[5. Hapus Kredensial Git] -> Lindungi Akun GitHub di Komputer Server
```

### Langkah 1: Mendapatkan Akses Repositori GitHub
1. Pastikan akun GitHub Anda telah ditambahkan sebagai kolaborator pada repositori SIPANDA (`https://github.com/Morfz/sipanda.git`).
2. Buat Personal Access Token (PAT) jika organisasi Anda mewajibkan autentikasi berbasis token:
   - Masuk ke **GitHub -> Settings -> Developer Settings -> Personal access tokens -> Tokens (classic)**.
   - Berikan hak akses `repo` (Full control of private repositories).

### Langkah 2: Pemasangan Git for Windows
1. Unduh penginstal resmi dari [git-scm.com](https://git-scm.com/download/win).
2. Jalankan penginstal. Gunakan pengaturan default dengan memastikan opsi **Git Credential Manager** dicentang.

### Langkah 3: Melakukan Kloning Branch Rilis
Buka **PowerShell** atau **Command Prompt**, lalu jalankan:

```powershell
# Kloning hanya branch release ke direktori C:\SIPANDA
git clone -b release --single-branch https://github.com/Morfz/sipanda.git C:\SIPANDA
```

Saat diminta autentikasi, jendela **Git Credential Manager** akan muncul:
- Pilih **Sign in with your browser** atau masukkan username dan Personal Access Token (PAT) Anda.

### Langkah 4: Menjalankan Pemasangan Otomatis
1. Buka File Explorer dan arahkan ke folder `C:\SIPANDA`.
2. Klik kanan pada berkas `pasang.bat`, lalu pilih **Run as administrator** (Jalankan sebagai administrator).
3. Skrip akan otomatis:
   - Memeriksa hak akses administrator.
   - Menginisialisasi folder data di `C:\SIPANDA-Data`.
   - Mengonfigurasi web server Apache 2.4 dan runtime PHP 8.3 ZTS.
   - Mendaftarkan layanan Windows Service `SIPANDA-Web` (berjalan di bawah akun aman `NT AUTHORITY\LocalService`).
   - Mendaftarkan tugas terjadwal antrean dan cadangan harian.
   - Membuka port Windows Firewall (Port 80 atau Port 8080).
   - Menempatkan pintasan aplikasi dan berkas petunjuk `ALAMAT-SIPANDA.txt` di Desktop.

### Langkah 5: Praktik Keamanan — Menghapus Kredensial Git
Demi kepatuhan terhadap keamanan data dan perlindungan repositori di server pos jaga, hapus kredensial akun GitHub setelah proses kloning selesai:

```cmd
:: Buka Command Prompt dan jalankan:
cmdkey /delete:git:https://github.com
```
*(Atau buka **Windows Credential Manager** -> **Windows Credentials** -> cari `git:https://github.com` -> klik **Remove**).*

---

## 4. Varian B: Pemasangan Tanpa Git (Download ZIP)

Varian ini cocok untuk komputer server yang tidak memiliki Git for Windows atau komputer yang berada di jaringan tertutup (air-gapped).

### Langkah 1: Mengunduh Berkas ZIP Rilis
1. Buka peramban ke halaman repositori: `https://github.com/Morfz/sipanda`.
2. Pada pemilih branch di sebelah kiri atas, pilih branch **`release`**.
3. Klik tombol hijau **`Code`**, kemudian klik **`Download ZIP`**.
   *(Atau unduh berkas ZIP rilis resmi dari halaman Releases).*

### Langkah 2: Membuka Blokir Windows (Unblock-File) — PENTING!
Sistem operasi Windows menandai berkas yang diunduh dari internet dengan label "Zone.Identifier" (blokir keamanan). Agar skrip `.bat` dan `.ps1` dapat berjalan lancar tanpa terhalang Defender/SmartScreen:

#### Cara 1: Menggunakan PowerShell (Paling Cepat)
Buka PowerShell di folder Downloads, lalu jalankan:
```powershell
Unblock-File -Path "$env:USERPROFILE\Downloads\sipanda-release.zip"
```

#### Cara 2: Melalui File Explorer
1. Klik kanan pada berkas ZIP yang baru diunduh, pilih **Properties**.
2. Pada tab **General** di bagian bawah, beri tanda centang pada opsi **Unblock** (Buka Blokir).
3. Klik **Apply** lalu **OK**.

### Langkah 3: Ekstraksi Berkas ke C:\SIPANDA
1. Ekstrak seluruh isi arsip ZIP ke folder `C:\SIPANDA`.
2. Pastikan berkas `pasang.bat`, `artisan`, folder `apache`, dan folder `php` berada langsung di dalam `C:\SIPANDA` (bukan bersarang di dalam subfolder ekstraksi).

### Langkah 4: Menjalankan Pemasangan
1. Klik kanan pada berkas `pasang.bat` di dalam `C:\SIPANDA`.
2. Pilih **Run as administrator**.
3. Jika muncul peringatan **Windows SmartScreen** ("Windows protected your PC" / "Windows melindungi PC Anda"):
   - Klik teks **More info** (Informasi selengkapnya).
   - Klik tombol **Run anyway** (Tetap jalankan).
4. Skrip akan menyelesaikan seluruh konfigurasi secara mandiri.

---

## 5. Tata Cara Pembaruan Aplikasi (Update)

Pembaruan aplikasi dirancang idempoten, cepat, dan dilengkapi proteksi pemulihan otomatis (*auto-rollback*).

### Alur Pembaruan Otomatis:
```
1. Otomatis membuat cadangan pra-pembaruan di C:\SIPANDA-Data\backups\pre_upgrade_*.sqlite
2. Menghentikan sementara layanan SIPANDA-Web
3. Memperbarui berkas program ke versi terbaru (Git Pull / Timpa ZIP)
4. Mengeksekusi migrasi skema basis data ('artisan migrate --force')
5. Jika migrasi gagal -> OTOMATIS ROLLBACK ke database cadangan & aktifkan layanan kembali
6. Jika migrasi sukses -> Bersihkan cache ('artisan optimize:clear') & nyalakan layanan
```

### Prosedur Pembaruan Varian A (Git):
Cukup buka folder `C:\SIPANDA`, klik kanan berkas **`perbarui.bat`**, lalu pilih **Run as administrator**. Skrip akan otomatis menarik commit rilis terbaru via `git fetch` dan menyelaraskan sistem.

### Prosedur Pembaruan Varian B (ZIP):
1. Unduh berkas ZIP versi rilis baru dari GitHub.
2. Buka blokir berkas via `Unblock-File`.
3. Ekstrak dan salin isi ZIP baru ke folder `C:\SIPANDA` (pilih opsi *Replace the files in the destination*).
4. Klik kanan berkas **`perbarui.bat`**, lalu pilih **Run as administrator**.

---

## 6. Prosedur Pencopotan Aman (Data-Safe Uninstallation)

Bila sistem perlu dicopot atau dipindahkan:
1. Klik kanan pada berkas `hapus.bat` di folder `C:\SIPANDA`.
2. Pilih **Run as administrator**.
3. Sistem akan menampilkan dialog konfirmasi retensi data:
   ```
   PEMBERITAHUAN PENYIMPANAN DATA PENGGUNA:
   Apakah Anda ingin TETAP MEMPERTAHANKAN seluruh basis data dan riwayat log di 'C:\SIPANDA-Data'?
   [Y] Ya, pertahankan data (Direkomendasikan) / [T] Tidak, hapus permanen:
   ```
4. Tekan `Y` (atau Enter). Seluruh layanan Windows Service, tugas terjadwal, aturan firewall, dan pintasan desktop akan dicopot, namun **seluruh riwayat pengawasan di `C:\SIPANDA-Data` tetap utuh**.

---

## 7. Panduan Diagnosa & Pemulihan Kendala (Troubleshooting)

| Gejala Kendala | Solusi Penanganan Awam |
| :--- | :--- |
| **Aplikasi tidak dapat dibuka di browser (`Unable to connect`)** | Klik kanan **`perbaiki-sipanda.bat`** -> *Run as administrator*. Skrip akan memeriksa layanan Apache dan memulihkan service yang terhenti. |
| **Sistem lambat atau port bentrok** | Jalankan **`cek.bat`** untuk memeriksa kesehatan port jaringan, ketersediaan RAM, dan status Visual C++ runtime. |
| **Data basis data rusak atau terhapus tidak sengaja** | Klik kanan **`pulihkan-backup.bat`** -> *Run as administrator*. Pilih salah satu berkas cadangan otomatis untuk dikembalikan secara instan. |
| **Butuh bantuan teknis / diagnosa jarak jauh** | Klik ganda **`kirim-diagnosa.bat`**. Berkas ZIP laporan diagnosa (tanpa memuat data identitas pegawai maupun data pribadi) akan dibuat di Desktop dan siap dikirimkan ke tim teknis. |
| **Windows SmartScreen / Antivirus memblokir skrip** | Buka PowerShell sebagai Administrator dan jalankan: `Set-ExecutionPolicy RemoteSigned -Scope LocalMachine` serta pastikan berkas ZIP telah di-unblock (`Unblock-File`). |

---

## 8. Mode Portabel Cepat 1-Klik (`mulai-dev.bat`, `bagikan-link.bat`, `berhenti-dev.bat`)

Bagi pengembang atau tim evaluasi yang mengekstrak ZIP repositori dan ingin langsung menjalankan aplikasi tanpa memasang Windows Service:

1. **`mulai-dev.bat` (Mulai Sekali Klik):**
   - Otomatis mendeteksi PHP dan Node.js (sistem maupun folder portable).
   - Menyiapkan konfigurasi `.env` dan dependensi WhatsApp secara otomatis.
   - Menjalankan WhatsApp Baileys di port 3721 dan Laravel Server di port 8000.
2. **`bagikan-link.bat` (Bagikan Link Online & QR Code ke WhatsApp):**
   - Mengaktifkan Cloudflare Tunnel instan tanpa konfigurasi IP publik atau router.
   - Menampilkan QR Code ASCII di layar terminal dan menyalin link publik HTTPS ke clipboard.
   - Menyediakan menu interaktif untuk **mengirimkan tautan resmi dan QR code langsung ke WhatsApp** (via Baileys API atau link WhatsApp Web 1-klik).
   - Menyediakan tombol pemantauan dan pengiriman langsung di halaman web `/system/status`.
3. **`berhenti-dev.bat` (Hentikan Sekali Klik):**
   - Menutup semua proses Laravel, WhatsApp, dan Cloudflare Tunnel sekaligus dengan aman.

---
*Dokumen ini merupakan bagian dari Dokumentasi Resmi SIPANDA Lapas Narkotika Kelas IIA Banjarmasin.*
