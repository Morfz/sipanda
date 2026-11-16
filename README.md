# SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin

**SIPANDA** (*Sistem Informasi Pengawasan dan Administrasi Perangkat*) adalah aplikasi web pencatatan, pengawasan, dan administrasi keluar-masuk handphone pribadi milik **pegawai** di Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin (Kantor Wilayah Kementerian Imigrasi dan Pemasyarakatan Kalimantan Selatan). Sistem menggunakan teknologi barcode/QR Code yang dipindai di Pos Pintu Utama (P2U) untuk mencatat lalu lintas perangkat secara real-time pada jaringan lokal (LAN) maupun daring dengan zona waktu resmi **WITA (Asia/Makassar)**.

---

## ⚡ CARA CEPAT: 1-KLIK LANGSUNG BERJALAN (TANPA RIBET)

Bagi pengguna atau petugas yang ingin langsung mencoba aplikasi setelah mengunduh/mengekstrak berkas ZIP repositori, SIPANDA telah dilengkapi dengan **skrip otomatis 1-klik** pada folder utama:

| Berkas Peluncur | Fungsi Utama | Cara Penggunaan |
|---|---|---|
| 🟢 **`mulai-dev.bat`** | **1-Klik Mulai & Jalankan Sistem:**<br>Otomatis mendeteksi PHP & Node.js (baik versi sistem maupun portable), menyiapkan konfigurasi `.env`, memasang dependensi WhatsApp bila belum ada, lalu menyalakan **Web Server SIPANDA (Port 8000)** dan **Layanan WhatsApp Gateway (Port 3721)** secara bersamaan di jendela terpisah. | **Cukup klik ganda (dobel klik) `mulai-dev.bat`** setelah mengekstrak folder aplikasi. |
| 🌐 **`bagikan-link.bat`** | **1-Klik Bagikan Link Online (Cloudflare Tunnel):**<br>Menghubungkan SIPANDA ke jaringan Cloudflare Tunnel secara instan. Menghasilkan **tautan HTTPS publik resmi & QR Code di terminal**, sehingga aplikasi bisa langsung diakses dari HP pegawai, laptop pimpinan, atau PC Pos P2U **tanpa kabel LAN, tanpa konfigurasi router, dan tanpa IP publik**.<br>*Dilengkapi menu interaktif untuk **mengirim tautan dan QR Code langsung ke WhatsApp** (via Baileys API atau WhatsApp Web 1-klik).* | **Klik ganda `bagikan-link.bat`** saat aplikasi sedang berjalan. Pilih opsi kirim ke WhatsApp atau salin URL/QR Code yang tampil. |
| 🔴 **`berhenti-dev.bat`** | **1-Klik Hentikan Semua Layanan:**<br>Secara otomatis mematikan proses Laravel Server (Port 8000), WhatsApp Service (Port 3721), dan Cloudflare Tunnel (`cloudflared`) dengan bersih dan aman. | **Klik ganda `berhenti-dev.bat`** saat ingin mengakhiri sesi penggunaan. |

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
| **Konektivitas Jaringan** | Cloudflare Tunnel (`cloudflared`) untuk akses daring instan tanpa port-forwarding |
| **Pengujian Otomatis** | Pest 3 / PHPUnit 11 (274 tests, 1.666 assertions 100% lulus) |
| **Distribusi & Deploy** | **Jalur Cepat:** Ekstrak ZIP + `mulai-dev.bat`<br>**Jalur Windows Service (Utama):** Installer .exe / `deploy\windows\pasang.bat`<br>**Jalur Cadangan:** Docker Compose |

---

## 📥 1. Panduan Instalasi (Install)

SIPANDA menyediakan 2 jalur instalasi sesuai kebutuhan:

### Jalur A: Cepat 1-Klik Tanpa Terminal (Rekomendasi Pengguna / Evaluator)
Metode ini adalah cara paling praktis dan cepat untuk langsung menjalankan aplikasi tanpa perlu mengetik perintah terminal atau repot mengatur konfigurasi:
1. **Unduh repositori** dalam bentuk berkas **ZIP** dari GitHub (klik tombol hijau **Code** ➔ **Download ZIP**).
2. **Ekstrak berkas ZIP** ke folder manapun di komputer Anda (misal `D:\SIPANDA`).
3. **Klik ganda (dobel klik) berkas `mulai-dev.bat`** di folder utama.
   - *Skrip peluncur otomatis menangani segalanya:* mendeteksi PHP & Node.js, menyiapkan berkas konfigurasi `.env`, menyiapkan database SQLite, menghubungkan folder penyimpanan, serta menyalakan Web Server SIPANDA (Port 8000) dan Layanan WhatsApp Baileys (Port 3721) secara serentak.
4. Buka peramban web (Google Chrome / Edge) di alamat: **`http://localhost:8000`**. Selesai!

---

### Jalur B: Server Produksi Windows (Layanan Mandiri 24/7 / Windows Service)
**Jalur B ditujukan untuk Komputer Server Tetap di Lapas** yang digunakan untuk operasional dinas sehari-hari:

#### 💡 Apa Bedanya Jalur A dan Jalur B?
* **Jalur A (`mulai-dev.bat`):** Untuk evaluasi/laptop pribadi. Aplikasi berjalan selama jendela terminal hitam terbuka. Jika terminal ditutup atau komputer dimatikan, aplikasi mati. Menggunakan Port 8000.
* **Jalur B (`pasang.bat`):** Untuk Server Resmi Lapas. Aplikasi dipasang sebagai **Layanan Windows Latar Belakang (*Windows Service: SIPANDA-Web*)** berbasis Apache 2.4.
  - **Berjalan Senyap:** Tidak ada jendela terminal hitam yang mengganggu layar.
  - **Otomatis Menyala (*Auto-Start*):** Jika PC server restart atau listrik padam lalu nyala lagi, SIPANDA langsung aktif otomatis tanpa perlu ada orang yang login Windows atau klik apapun.
  - **Pemisahan Data Mutlak (`C:\SIPANDA-Data`):** Kode program berada di `C:\SIPANDA`, sedangkan seluruh database, foto HP pegawai, log audit, dan backup disimpan terpisah di `C:\SIPANDA-Data`. Data dijamin **100% aman dan tidak akan hilang** saat aplikasi di-update atau diinstal ulang.
  - **Port Standar HTTP (Port 80):** Komputer Pos Jaga P2U cukup mengetik IP server (contoh: `http://192.168.1.10/scan`) tanpa embel-embel `:8000`.
  - **Tugas Terjadwal Otomatis (Task Scheduler):** Pencadangan data tiap malam pukul 02:00 WITA dan reminder WhatsApp berjalan otomatis.

#### 📋 Tutorial Langkah demi Langkah Pemasangan Jalur B:
1. **Letakkan Folder:** Pastikan folder aplikasi berada di direktori `C:\SIPANDA` (atau ekstrak berkas ZIP ke `C:\SIPANDA`).
2. **Buka Folder Pemasang:** Masuk ke sub-folder `deploy\windows\`.
3. **Jalankan sebagai Administrator:** Klik kanan pada berkas **`pasang.bat`**, lalu pilih **Run as administrator**.
4. **Atur Kata Sandi Super Admin:** Layar instalasi akan meminta Anda memasukkan kata sandi awal untuk akun `admin` (minimal 8 karakter). Ketik kata sandi lalu tekan **Enter**.
5. **Proses Otomatis Selesai (± 1 Menit):**
   - Apache 2.4 dan PHP 8.3 ZTS didaftarkan sebagai Windows Service (`SIPANDA-Web`).
   - Direktori `C:\SIPANDA-Data` disiapkan secara aman.
   - Port 80 Windows Firewall otomatis dibuka agar komputer lain di jaringan LAN bisa mengakses.
   - Berkas petunjuk `ALAMAT-SIPANDA.txt` dan pintasan dibuat di Desktop server.
6. **Cara Mengakses dari Komputer Lain:**
   - **PC Pos Jaga P2U:** Buka Google Chrome dan ketik `http://[IP-KOMPUTER-SERVER]/scan`
   - **PC Ka. KPLP / Admin:** Buka Google Chrome dan ketik `http://[IP-KOMPUTER-SERVER]`

#### 🛠️ Pemeliharaan Jalur B:
* **Perbarui Aplikasi:** Jika ada pembaruan kode, cukup klik kanan `deploy\windows\perbarui.bat` ➔ *Run as administrator*. Seluruh data di `C:\SIPANDA-Data` tetap aman.
* **Periksa Kesehatan:** Klik kanan `deploy\windows\cek.bat` untuk memverifikasi status Apache, database, dan RAM.
* **Pulihkan Data Cadangan:** Klik kanan `deploy\windows\pulihkan-backup.bat` untuk mengembalikan database dari arsip ZIP cadangan.
* **Copot Pemasangan:** Klik kanan `deploy\windows\hapus.bat` (tersedia opsi mempertahankan data di `C:\SIPANDA-Data`).

---

### 🔧 Opsi Manual Pengembang (Khusus Developer / Terminal CLI)
Bagi pengembang yang ingin memodifikasi kode sumber dari scratch via terminal:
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

## ▶️ 2. Panduan Memulai (Memulai / Start)

### A. Memulai Aplikasi dengan 1-Klik:
1. **Klik ganda berkas `mulai-dev.bat`** di folder utama SIPANDA.
2. Dua jendela terminal akan otomatis terbuka dan memantau layanan:
   - Jendela 1: **Layanan WhatsApp Baileys** (`http://127.0.0.1:3721`)
   - Jendela 2: **Web Server SIPANDA** (`http://127.0.0.1:8000`)
3. Buka peramban (Google Chrome / Edge) dan kunjungi alamat:
   👉 **`http://localhost:8000`** *(atau gunakan IP LAN komputer server, contoh: `http://192.168.1.10:8000`)*.
4. **Pindai QR WhatsApp:** Pada jendela Layanan WhatsApp, pindai QR Code yang tampil menggunakan nomor WhatsApp dinas instansi agar notifikasi dan pengingat aktif.

---

### B. Membagikan Link Online & QR Code ke WhatsApp (Cloudflare Tunnel 1-Klik):
Jika Anda ingin aplikasi dapat diakses langsung oleh pegawai/pimpinan melalui smartphone mereka, atau menghubungkan PC Pos Jaga P2U yang berada di gedung terpisah tanpa menarik kabel LAN:
1. **Klik ganda berkas `bagikan-link.bat`**.
2. Skrip akan mendeteksi server SIPANDA yang sedang aktif, lalu memanggil `cloudflared.exe`.
3. Terminal akan menampilkan **Tautan Publik Resmi HTTPS** (contoh: `https://contoh-acak.trycloudflare.com`) beserta **QR Code ASCII** yang siap dipindai kamera smartphone.
4. **Pilihan Kirim ke WhatsApp:**
   - **Ketik `1`:** Otomatis mengirim pesan berisikan link P2U, link dashboard, dan QR code langsung ke WhatsApp dinas melalui WhatsApp Gateway.
   - **Ketik `2`:** Membuka WhatsApp Web di browser untuk berbagi 1-klik ke nomor atau grup pilihan.
   - **Tekan Enter / `3`:** Melewati pengiriman jika hanya ingin menggunakan link sendiri.
5. Anda juga dapat mengirimkan tautan online ini sewaktu-waktu melalui tombol **Kirim Tautan ke WA** di menu web **Status Sistem (`/system/status`)**.

---

### C. Akun Masuk Bawaan (*Default Login Credentials*)

Setelah basis data terpasang, gunakan akun berikut untuk masuk:

| Peran (*Role*) | Username | Password Bawaan | Hak Akses Utama |
|---|---|---|---|
| **Super Admin** | `superadmin` | `password` | Pengaturan instansi, kelola akun pengguna, audit log, backup/restore, pembersihan data demo |
| **Admin SIPANDA** | `admin` | `password` | Master pegawai, registrasi & persetujuan HP, cetak stiker QR, laporan eksekutif |
| **Petugas P2U** | `p2u` | `password` | Layar pemindaian barcode/QR masuk-keluar & fitur pencarian manual F2 |
| **Validator Harian** | `validator` | `password` | Pengesahan rekapitulasi harian (Ka. KPLP), penanganan kasus anomali |
| **Pimpinan** | `pimpinan` | `password` | Dashboard eksekutif, rekapitulasi & monitoring pengawasan (Kalapas) |

> [!IMPORTANT]
> Segera ubah kata sandi bawaan pada saat implementasi operasional pertama kali melalui menu **Profil**.

---

## 📱 3. Panduan Menggunakan (Menggunakan / Alur Operasional)

### Alur Kerja Operasional Kedinasan:

```
[1. PENGATURAN INSTANSI] ──> Lengkapi nama Lapas Banjarmasin, Kanwil Kalsel, logo dinas, NIP pejabat, jam reminder WA
          │
[2. DATA PEGAWAI & HP]  ──> Input pegawai & handphone ──> Setujui (Approve) ──> Cetak Stiker QR (Satuan / Lembar A4)
          │
[3. POS JAGA P2U]       ──> Pegawai melintas ──> Scan QR HP (Masuk/Keluar) ──> Feedback Suara Chime/Buzzer
          │
[4. PENGAWASAN ANOMALI] ──> Deteksi real-time: Over Limit, Double Scan, HP Belum Keluar
          │
[5. VALIDASI KA. KPLP]  ──> Validator terima pengingat WA ──> Periksa & Sahkan Rekap Harian (Kunci Log Otomatis)
          │
[6. LAPORAN & REKAP]    ──> Terkirim otomatis ke WA Kalapas + Ekspor Naskah Dinas PDF Kop Resmi / Excel
```

### Panduan Ringkas Penggunaan Fitur:

1. **Pengaturan Instansi & Personalisasi (`/system/settings`)**:
   - Khusus `super_admin`.
   - Mengatur hierarki kementerian (*Kementerian Imigrasi dan Pemasyarakatan*), Kantor Wilayah (*Kalimantan Selatan*), Nama Lapas (*Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin*), alamat, nomor telepon, logo instansi, serta NIP dan nama pejabat penandatangan.
   - Mengatur **jam pengingat otomatis validator** dan **jam pengiriman rekap harian ke WhatsApp**.
   - **Fitur Pembersihan Data Demo:** Menghapus seluruh data pengujian (pegawai, HP, log) menjadi bersih 0 tanpa menghapus akun login sistem.

2. **Master Pegawai & Registrasi Handphone (`/employees` & `/phones`)**:
   - Daftarkan pegawai manual atau gunakan fitur **Impor Excel/CSV**.
   - Daftarkan handphone pegawai (Merek, Tipe, Warna, IMEI opsional).
   - Klik **Setujui (Approve)** dan cetak kode QR stiker:
     - **Cetak Satuan:** Label saku ukuran 64mm × 38mm.
     - **Cetak Massal A4:** Memuat 15 stiker per lembar lengkap dengan garis potong putus-putus.

3. **Layar Scan Pos Pintu Utama (`/scan`)**:
   - Buka `/scan` dalam mode layar penuh di PC Pos Jaga.
   - Pindai stiker QR handphone pegawai dengan barcode scanner USB:
     - 🟢 **Hijau (SUKSES):** Nada chime ganda berbunyi, arah MASUK/KELUAR tercatat otomatis, foto & profil pegawai muncul.
     - 🔴 **Merah (ANOMALI):** Nada buzzer peringatan berbunyi jika stiker tidak dikenal, izin dicabut, atau pemindaian ganda.
   - **Pencarian Manual (F2):** Tekan tombol F2 jika stiker QR fisik rusak atau scanner berkendala.

4. **Validasi Harian & Anomali (`/validations` & `/violations`)**:
   - Ka. KPLP memeriksa rekapitulasi harian pada pergantian hari.
   - Klik **Sahkan Validasi** untuk **mengunci seluruh log scan hari tersebut** dari manipulasi data.
   - Tangani kasus anomali (misal HP belum keluar) dengan mencatat berita acara pemeriksaan.

5. **Laporan & Distribusi WhatsApp (`/reports`)**:
   - Cetak naskah dinas resmi format **PDF** (lengkap dengan kop instansi, barcode verifikasi, dan blok tanda tangan) atau **Excel (.xlsx)**.
   - Tekan tombol **Kirim Rekap ke WhatsApp** untuk mengirim ringkasan teks beserta **lampiran berkas PDF resmi** secara langsung ke nomor validator atau grup dinas.

---

## ⏹️ 4. Panduan Mengakhiri (Mengakhiri / Stop & Pemeliharaan)

### A. Menghentikan Layanan dengan 1-Klik:
- **Cukup klik ganda berkas `berhenti-dev.bat`**.
- Skrip akan secara otomatis mematikan server web Laravel (Port 8000), layanan WhatsApp (Port 3721), dan koneksi Cloudflare Tunnel secara serentak dan bersih.

*(Jika menjalankan terminal manual, Anda dapat menekan kombinasi tombol `Ctrl + C` pada masing-masing jendela terminal).*

### B. Prosedur Keluar Akun (*Logout*)
- Klik nama akun pada pojok kanan atas bilah navigasi, lalu pilih **Keluar (Logout)** untuk memastikan sesi Anda ditutup sebelum meninggalkan komputer bersama.

### C. Pencadangan Mandiri Data (*Backup*)
Sebelum mematikan server atau melakukan pembaruan berkala:
```bash
php artisan sipanda:backup
```
*(Atau masuk sebagai Super Admin ➔ menu Status Sistem ➔ klik **Mulai Pencadangan Manual**).*

### D. Pemulihan Data (*Restore*)
Untuk memulihkan data dari berkas arsip ZIP cadangan:
```bash
php artisan sipanda:restore {nama-berkas-backup.zip}
```

### E. Pembersihan Cache Framework
Jika ada pembaruan tampilan atau berkas konfigurasi:
```bash
php artisan optimize:clear
```

### F. Prosedur Pencopotan / Hapus Aplikasi (*Uninstall*):
Jika sistem perlu dicopot atau dipindahkan ke komputer lain:
* **Jika Menggunakan Jalur A (Portabel):**
  1. Klik ganda **`berhenti-dev.bat`** untuk mematikan seluruh proses.
  2. Hapus folder proyek SIPANDA. Selesai! *(Jalur A tidak memasang service maupun memodifikasi registry Windows sehingga komputer Anda kembali bersih seketika)*.
* **Jika Menggunakan Jalur B (Windows Service):**
  1. Buka folder `deploy\windows\`.
  2. Klik kanan pada berkas **`hapus.bat`**, lalu pilih **Run as administrator**.
  3. Skrip otomatis mencopot layanan Windows Service (`SIPANDA-Web`), menghapus aturan firewall, membersihkan tugas terjadwal, dan menghapus pintasan desktop.
  4. **Pilihan Perlindungan Data:** Anda akan diberi pertanyaan konfirmasi:
     - Tekan **`Y`** untuk tetap mempertahankan seluruh database & foto pegawai di `C:\SIPANDA-Data` (sangat aman jika sewaktu-waktu ingin instal ulang).
     - Tekan **`T`** dan ketik kata **`HAPUS`** jika ingin membersihkan seluruh data secara permanen.
* **Jika Menggunakan Installer Mandiri (`.exe`):**
  - Buka menu Windows: **Settings ➔ Apps ➔ Installed apps (Add or remove programs)**.
  - Cari **SIPANDA**, lalu klik tombol **Uninstall**.

---

## 🧪 Menjalankan Pengujian Otomatis

Aplikasi ini memiliki rangkaian pengujian unit dan fitur komprehensif:

```bash
php -d memory_limit=512M artisan test
```
**Status: 275 passed (1.670 assertions) 100% Lulus.**

---

## 📑 Dokumentasi & Referensi Lengkap

- [docs/PANDUAN-PENGGUNA.md](file:///docs/PANDUAN-PENGGUNA.md): Buku panduan operasional per peran (*Petugas P2U, Admin, Ka.KPLP, Kalapas, Super Admin*).
- [docs/PANDUAN-INSTALASI.md](file:///docs/PANDUAN-INSTALASI.md): Panduan instalasi offline Windows (.exe installer & Apache Service).
- [docs/PANDUAN-INSTALASI-GIT.md](file:///docs/PANDUAN-INSTALASI-GIT.md): Panduan instalasi dan pemeliharaan Jalur B (Git & ZIP).
- [docs/PANDUAN-BACKUP-PULIHKAN.md](file:///docs/PANDUAN-BACKUP-PULIHKAN.md): Prosedur standar operasional (SOP) cadangan dan pemulihan data.
- [docs/BRIEF.md](file:///docs/BRIEF.md): Kerangka acuan kerja (*Terms of Reference*) dan arsitektur sistem.
- [docs/CONVENTIONS.md](file:///docs/CONVENTIONS.md): Standar kode, konvensi penamaan, dan aturan bisnis.
- [docs/CHANGELOG.md](file:///docs/CHANGELOG.md): Catatan rilis dan evolusi fitur tiap sprint.

---

*Hak Cipta © 2026 Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin. Dikembangkan untuk ketertiban, keamanan, dan transparansi administrasi kedinasan.*
