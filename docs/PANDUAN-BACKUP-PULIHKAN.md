# Panduan Pencadangan & Pemulihan Basis Data (Backup & Restore)
### Sistem Informasi Pengawasan dan Administrasi Perangkat Pegawai
**Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin**

Pencadangan (*backup*) dan pemulihan (*restore*) adalah pilar utama keberlangsungan operasional aplikasi SIPANDA di lingkungan Lapas. Seluruh data transaksi pemindaian Pos P2U, data master pegawai, dan riwayat validasi harus terjamin keamanannya dari risiko kerusakan perangkat keras maupun pemadaman listrik tiba-tiba.

---

## 1. Arsitektur Pencadangan Data SIPANDA

SIPANDA menggunakan pendekatan **Arsip ZIP Mandiri** (*Self-Contained Portable Archive*) yang memuat:
1. **Basis Data SQLite Utama (`database.sqlite`):** Disalin secara aman (*hot-backup*) menggunakan fungsi backup transaksi SQLite saat mode WAL aktif.
2. **Metadata Sistem (`metadata.json`):** Berisi informasi stempel waktu pencadangan, nama instansi Lapas, versi SIPANDA, dan ringkasan statistik (jumlah pegawai, handphone, log pemindaian, dan kasus anomali).

### Lokasi Penyimpanan Cadangan
* **Folder Data Utama:** `C:\SIPANDA-Data\backups\` (atau sesuai folder data yang dipilih saat instalasi).
* **Cadangan Kedua (Disarankan):** Folder di drive eksternal atau flashdisk (misal: `D:\SIPANDA-Backup\`).
* **Format Penamaan Berkas:** `SIPANDA-Backup-YYYYMMDD-HHMMSS.zip` (contoh: `SIPANDA-Backup-20261031-020000.zip`).

---

## 2. Cara Kerja Pencadangan Otomatis

Aplikasi SIPANDA telah dilengkapi dengan tugas terjadwal Windows (*Windows Task Scheduler*) yang berjalan di latar belakang menggunakan hak akses akun `NT AUTHORITY\SYSTEM`:

* **Jadwal Eksekusi:** Setiap hari pukul **02:00 WITA**.
* **Perintah:** `php artisan sipanda:backup`
* **Kebijakan Retensi Otomatis:** Sistem secara otomatis membersihkan berkas cadangan lama yang berusia lebih dari **30 hari** (*rotasi otomatis*) agar ruang hard disk server tidak penuh. Parameter jumlah hari retensi ini dapat disesuaikan melalui menu **Pengaturan Instansi** (`/system/settings`).
* **Verifikasi Otomatis:** Setiap kali arsip ZIP selesai dibuat, sistem memeriksa integritas arsip untuk memastikan berkas tidak korup. Riwayat pencadangan otomatis tercatat pada modul **Status Sistem (M10)** dan log sistem.

---

## 3. Melakukan Pencadangan Manual (1-Klik dari Antarmuka Web)

Jika Anda ingin melakukan pencadangan darurat (misalnya sebelum melakukan pemeliharaan server, pemindahan data, atau pembaruan sistem):

1. Masuk ke aplikasi SIPANDA menggunakan akun **Super Admin** atau **Admin SIPANDA**.
2. Buka menu **Status Sistem** di sidebar navigasi (`/system/status`).
3. Pada panel **Pencadangan Basis Data Mandiri**, klik tombol **"Mulai Pencadangan Manual"**.
4. Sistem akan memproses pencadangan dalam waktu 2–5 detik.
5. Setelah selesai, berkas ZIP terbaru akan langsung muncul pada tabel daftar cadangan.
6. Anda dapat langsung mengklik tombol **"Unduh"** di tabel untuk mengamankan berkas cadangan ke komputer kerja atau flashdisk Anda.

---

## 4. Prosedur Pemulihan Basis Data Mandiri (Restore)

Pemulihan data dilakukan jika terjadi insiden kerusakan komputer server, instalasi ulang Windows, atau ingin mengembalikan data ke tanggal tertentu.

### Langkah-Langkah Pemulihan:

#### Langkah 1: Buka Pintasan Pemulihan di Desktop
Di Desktop komputer server, klik dua kali pintasan:
**"Pulihkan SIPANDA dari Cadangan"** (atau jalankan berkas `C:\SIPANDA\tools\pulihkan-backup.bat` sebagai Administrator).

#### Langkah 2: Pilih Berkas Cadangan
Jendela konsol pemulihan akan terbuka dan menampilkan seluruh berkas cadangan yang tersimpan di folder `backups`:
```text
===========================================================
 PEMULIHAN BASIS DATA SIPANDA DARI CADANGAN (RESTORE)
 Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
===========================================================

Daftar berkas cadangan yang tersedia:
 [1] SIPANDA-Backup-20261031-020000.zip (1.2 MB - 2026-10-31 02:00:00)
 [2] SIPANDA-Backup-20261030-020000.zip (1.1 MB - 2026-10-30 02:00:00)
 [3] SIPANDA-Backup-20261029-020000.zip (1.0 MB - 2026-10-29 02:00:00)

Pilih nomor cadangan yang ingin dipulihkan (1-3) atau tekan Enter untuk batal: 1
```
Ketik nomor cadangan yang ingin dipulihkan (misalnya `1`) lalu tekan **Enter**.

#### Langkah 3: Konfirmasi Pemulihan
Sistem akan menampilkan peringatan keamanan:
```text
PERINGATAN: Anda akan memulihkan data SIPANDA dari berkas:
>> C:\SIPANDA-Data\backups\SIPANDA-Backup-20261031-020000.zip
Seluruh transaksi setelah waktu pembuatan berkas cadangan ini akan ditimpa.

Ketik 'YA' (huruf besar) untuk melanjutkan pemulihan: YA
```
Ketik **`YA`** lalu tekan **Enter**.

#### Langkah 4: Proses Pemulihan Berjalan Otomatis
1. Skrip otomatis menghentikan sementara layanan web `SIPANDA-Web` agar kunci berkas (*file lock*) dilepas.
2. Sistem mengekstrak berkas `database.sqlite` dari arsip ZIP ke folder basis data aktif.
3. Sebelum ditimpa, sistem membuat salinan keselamatan (*safety copy*) dari basis data saat ini dengan nama `database.sqlite.bak-before-restore-TIMESTAMP`.
4. Perintah `PRAGMA foreign_keys = ON`, `PRAGMA journal_mode = WAL`, dan `PRAGMA integrity_check` dijalankan untuk memastikan basis data yang baru dipulihkan dalam kondisi 100% sehat.
5. Layanan web `SIPANDA-Web` otomatis dinyalakan kembali.
6. Notifikasi sukses akan muncul:
   ```text
   ===========================================================
    PEMULIHAN BASIS DATA SIPANDA SELESAI DENGAN SUKSES!
   ===========================================================
   Silakan buka kembali aplikasi SIPANDA di peramban web.
   ```

---

## 5. Pemulihan Setelah Pemadaman Listrik Mendadak (*Power Outage*)

Dalam skenario komputer server Lapas mati mendadak akibat listrik padam saat transaksi pemindaian Pos P2U sedang berlangsung:

1. **Jaminan Keutuhan Data:** Karena SIPANDA menggunakan **SQLite mode WAL (*Write-Ahead Logging*)** dengan `synchronous = NORMAL` dan transaksi atomik (`DB::transaction`), basis data tidak akan mengalami kerusakan tabel (*table corruption*). Transaksi yang sedang diproses di tengah jalan akan dibatalkan (*rollback*) secara bersih oleh mesin basis data.
2. **Penyalaan Kembali:** Saat PC server dihidupkan kembali, Windows Service `SIPANDA-Web` akan **otomatis menyala sendiri** (*auto-start*) tanpa perlu tindakan manual.
3. **Pemeriksaan Cepat (Opsional):** Jika diperlukan, petugas cukup mengklik dua kali pintasan **"Perbaiki SIPANDA"** di Desktop. Skrip ini akan melakukan `PRAGMA integrity_check` dalam waktu 1 detik dan melaporkan status basis data: `[DATABASE UTUH & SEHAT]`.
