# Pelacak Progres Proyek SPION (PROGRESS.md)

Dokumen ini memantau status pengerjaan setiap sprint, checklist Acceptance Criteria (AC), perintah pengujian, serta isu yang masih terbuka. Dokumen ini wajib diperbarui pada setiap akhir sprint.

---

## 1. Roadmap & Status Sprint

| Sprint | Modul / Fokus | Status | Target Keluaran Utama |
|---|---|---|---|
| **0a** | Fondasi Laravel 11, Konfigurasi, `docs/`, Git | 🟢 Selesai | Proyek Laravel 11 terstruktur, konfigurasi `.env`, memori `docs/`, git branch `sprint-0` |
| **0b** | Pemasang Windows Offline, Mode `--cek`, Docker | ⚪ Menunggu Review PM | Installer `.exe` Inno Setup, script `--cek`, Docker Compose Jalur D |
| **1** | Autentikasi, Role RBAC, Layout Antarmuka | ⚪ Belum Dimulai | Login Breeze, 6 role, middleware, seeder akun demo, profil |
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

## 3. Catatan Lingkungan & Perintah Pengujian

- **Sistem Operasi Host:** Windows 10/11 64-bit
- **PHP:** 8.3.36 (CLI ZTS Visual C++ 2019 x64)
- **Composer:** 2.11.0
- **Node.js:** v24.18.0 / npm: 11.16.0
- **Perintah Pengujian:**
  ```powershell
  .\vendor\bin\pest
  # atau
  php artisan test
  ```
- **Catatan Sandbox:** Fungsi C runtime `_waccess` (yang digunakan fungsi PHP `is_readable` pada Windows) memerlukan token privilege non-restricted; menjalankan runner tes di luar isolasi sandbox menghasilkan eksekusi cepat (1,4 detik).
