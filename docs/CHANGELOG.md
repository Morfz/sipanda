# Catatan Rilis Resmi SIPANDA (CHANGELOG.md)
### Sistem Pengawasan Internal Handphone Pegawai
**Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin**

Seluruh perubahan dan riwayat pengembangan sistem dicatat secara transparan pada dokumen ini mengikuti standar penomoran versi Semantik (*Semantic Versioning*).

> **Catatan Penggantian Nama (Rebranding):** Nama resmi aplikasi adalah **SIPANDA** (sebelumnya pada fase inisial bernama SPION). Untuk kompatibilitas penuh, format token QR lama (`SPION-*`), alias perintah CLI (`spion:*`), dan peran basis data tetap didukung secara mulus.

---

## [1.0.0] - 2026-10-31 (Rilis Produksi Perdana / Stable Release)

### Sorotan Utama
Rilis perdana aplikasi **SIPANDA v1.0.0** menandai selesainya seluruh target pengembangan Sprint 0a hingga Sprint 7, perbaikan arsitektur R1 & R2, serta pemenuhan seluruh Acceptance Criteria pengiriman mandiri offline sesuai Project Brief.

### Fitur Baru & Peningkatan:

#### 1. Autentikasi, Hak Akses & Kelola Pengguna (M1)
- Implementasi 6 peran resmi Spatie Permission: `super_admin`, `admin_spion` (Administrator SIPANDA), `petugas_p2u`, `validator`, `pimpinan`, dan `pegawai`.
- Penegasan aturan **R1**: Pegawai biasa murni berupa master data operasional dan dilarang memiliki akun login di sistem MVP.
- Mekanisme Cerdas **R2** Penghapusan & Pengarsipan Pengguna:
  - Akun tanpa riwayat transaksi dihapus permanen (*forceDelete*).
  - Akun dengan riwayat operasional diarsipkan via *Soft Delete* (`is_active = false`) demi keutuhan barang bukti audit.
  - Otorisasi ketat `UserPolicy`: larangan hapus akun sendiri, perlindungan super_admin terakhir, dan pembatasan wewenang admin.
  - Konfirmasi wajib kata sandi pelaku sebelum penghapusan dieksekusi.
  - Filter akun terarsip dan pemulihan akun khusus Super Admin.

#### 2. Master Data Pegawai & Impor Massal (M2)
- CRUD Pegawai berbasis Livewire 3 dengan pencarian reaktif, filter unit kerja, dan unggah pasfoto.
- Fitur impor massal format spreadsheet Excel (.xlsx) dan CSV dengan template dinas resmi.
- Validasi ketat format NIP 18 digit dan nomor telepon.

#### 3. Registrasi Handphone & Generator Stiker QR (M3)
- Siklus hidup izin perangkat: *PENDING*, *APPROVED*, *REJECTED*, *REVOKED*, dan *REISSUE*.
- Generator token QR kriptografis acak berkekuatan tinggi (format resmi `SIPANDA-*`, kompatibel mundur dengan `SPION-*`).
- Cetak stiker tunggal saku presisi ukuran **64mm × 38mm** pas 1 lembar tanpa overflow (*zero-overflow*).
- Cetak massal stiker kertas A4 format 15 stiker per lembar lengkap dengan garis panduan potong putus-putus (*cut guide*).
- Fitur seleksi massal (*checkbox selection*) pada tabel registrasi untuk mencetak stiker handphone tertentu via bilah aksi mengambang (*floating banner*).

#### 4. Layar Scan Pos P2U, Log & Deteksi Anomali (M4 & M5)
- Layar scan *fullscreen* dengan fokus kursor otomatis (*auto-focus*) siap menerima input barcode scanner USB mode keyboard (HID).
- Evaluasi arah otomatis: **MASUK (IN)** vs **KELUAR (OUT)** tanpa tombol manual.
- Audio-visual respon ganda: warna kartu layar (hijau/merah) dan sintesis suara Web Audio API (chime / buzzer).
- Logika deteksi 6 jenis anomali: `UNKNOWN_QR`, `INACTIVE_PHONE`, `DOUBLE_SCAN`, `STILL_INSIDE`, `OVER_LIMIT`, dan `MANUAL_FLAG`.
- Fitur cadangan pencarian manual pegawai (*fallback search*) tombol F2 jika stiker QR tergores atau rusak.
- Log transaksi `phone_logs` bersifat *append-only* dan *immutable*.

#### 5. Dashboard Monitoring & Validasi Harian Ka.KPLP (M6 & M7)
- Dashboard pemantauan *real-time* berbasis polling periodik (interval 5 detik) dengan 6 kartu metrik utama.
- Visualisasi grafik tren aktivitas 30 hari, distribusi unit, dan jam tersibuk (*Peak Hours*) menggunakan Chart.js yang dibundel offline (`sipandaDashboardCharts`).
- Modul Validasi Harian Ka.KPLP untuk meninjau rekapitulasi harian dan mengunci log tervalidasi (*tamper-proof*).
- Modul penanganan kasus anomali terbuka (*incident follow-up*) dengan catatan klarifikasi wajib.

#### 6. Laporan Eksekutif Otomatis, Backup & Status Sistem (M8, M9, M10)
- Ekspor Laporan Rekapitulasi Otomatis (M8) format PDF berkop surat dinas resmi Kemenkumham dan spreadsheet Excel (.xlsx).
- Pencadangan basis data mandiri format arsip ZIP portabel (`sipanda:backup`, alias `spion:backup`) dan pemulihan 1-klik (`sipanda:restore`).
- Tugas terjadwal otomatis: backup harian pukul 02:00 WIB dan deteksi HP tertinggal `STILL_INSIDE` pukul 21:00 WIB.
- Modul Status Sistem & Diagnosa (M10) dengan 4 indikator visual kesehatan sistem (*Traffic Light UI*).
- Jejak audit mendalam (*Audit Trail*) via `spatie/laravel-activitylog` mencatat perubahan data dan kredensial.
- Pengaturan instansi dinamis: batas maksimal handphone per pegawai (1–5) dan retensi cadangan data.

#### 7. Paket Pengiriman & Pemasang Windows Mandiri (Jalur I)
- Pemasang offline satu berkas `SIPANDA-Setup-v1.0.0.exe` (Inno Setup 6).
- Bundel web server produksi Apache 2.4 VS16 Win64 dan runtime PHP 8.3 ZTS (mod_php).
- Mode pembaruan di tempat (*In-Place Upgrade*) dengan pencadangan pra-pembaruan (*pre-upgrade backup*) dan *rollback* otomatis jika migrasi gagal.
- Pencopotan pemasangan aman data (*Data-Safe Uninstall*) yang secara default mempertahankan basis data dan arsip cadangan di `C:\SIPANDA-Data`.
- Pintasan mandiri di Desktop: *Buka SIPANDA*, *Layar Scan SIPANDA*, *Perbaiki SIPANDA*, *Pulihkan SIPANDA dari Cadangan*, dan *Kirim Diagnosa*.
- Konfigurasi otomatis Windows Service `SIPANDA-Web`, Windows Firewall, dan Task Scheduler.
- Skrip pemeriksa kelayakan sistem sebelum instalasi (Mode `--cek`).
- Skrip pengumpul diagnosa teknis anonim tanpa data pribadi pegawai (UU PDP No. 27/2022).
