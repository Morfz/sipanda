# Panduan Pengguna SIPANDA Berdasarkan Peran (Role)
### Sistem Informasi Pengawasan dan Administrasi Perangkat Pegawai
**Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin**

---

## 1. Ikhtisar Hak Akses Peran

SIPANDA menerapkan Otorisasi Berbasis Peran (*Role-Based Access Control / RBAC*) yang ketat sesuai dengan tugas kedinasan di Lapas:

| Fitur / Modul | Petugas P2U | Admin SIPANDA | Ka.KPLP (Validator) | Kalapas (Pimpinan) | Super Admin (IT) |
|---|:---:|:---:|:---:|:---:|:---:|
| **Layar Scan P2U (`/scan`)** | ✅ Utama | ✅ | ❌ | ❌ | ✅ |
| **Data Pegawai (`/employees`)** | ❌ | ✅ Utama | ❌ | ❌ | ✅ |
| **Registrasi HP & Cetak QR (`/phones`)** | ❌ | ✅ Utama | ❌ | ❌ | ✅ |
| **Riwayat Log Scan (`/logs`)** | ✅ (Lihat) | ✅ | ✅ | ✅ | ✅ |
| **Tindak Lanjut Anomali (`/violations`)** | ✅ (Catat) | ✅ | ✅ Utama | ✅ | ✅ |
| **Validasi Harian (`/validations`)** | ❌ | ❌ | ✅ Utama | ❌ | ✅ |
| **Dashboard Monitoring (`/dashboard`)** | ✅ | ✅ | ✅ | ✅ Utama | ✅ |
| **Laporan Eksekutif M8 (`/reports`)** | ❌ | ✅ | ✅ | ✅ Utama | ✅ |
| **Kelola Pengguna (`/users`)** | ❌ | ✅ (Terbatas) | ❌ | ❌ | ✅ Penuh |
| **Status Sistem M10 (`/system/status`)** | ❌ | ✅ | ❌ | ❌ | ✅ Utama |
| **Audit Log M9 (`/system/audit`)** | ❌ | ❌ | ❌ | ❌ | ✅ Utama |
| **Pengaturan Instansi (`/system/settings`)** | ❌ | ❌ | ❌ | ❌ | ✅ Utama |

---

## 2. Panduan Operasional Petugas Pos Jaga P2U

### A. Membuka Layar Scan
1. Buka peramban di PC Pos Jaga dan akses alamat: `http://IP-SERVER/scan` (atau klik pintasan **Layar Scan SIPANDA** di Desktop).
2. Masuk menggunakan akun regu jaga (Username: `p2u`).
3. Layar scan dirancang *fullscreen* dengan fokus kursor otomatis (*auto-focus*) siap menerima input barcode scanner.

### B. Prosedur Pemindaian Handphone Pegawai
1. Pastikan stiker QR pada bagian belakang handphone pegawai bersih dan jelas.
2. Arahkan moncong *barcode scanner* USB ke kode QR stiker.
3. Scanner akan membaca token dan memicu proses verifikasi otomatis:
   * **Warna Hijau (SUKSES / MASUK atau KELUAR):**
     - Nada chime ganda berbunyi.
     - Sistem otomatis menentukan arah pergerakan:
       - Jika HP sebelumnya di luar: Tercatat **MASUK (IN)**.
       - Jika HP sebelumnya di dalam: Tercatat **KELUAR (OUT)**.
     - Kartu menampilkan foto pegawai, nama lengkap, NIP, unit kerja, merek/model HP, dan stempel waktu.
   * **Warna Merah (ANOMALI / DITOLAK):**
     - Nada buzzer peringatan berbunyi.
     - Sistem mendeteksi potensi penyimpangan:
       - `UNKNOWN_QR`: Stiker QR tidak terdaftar di sistem.
       - `INACTIVE_PHONE`: Izin HP masih berstatus Pending, Ditolak, atau Dicabut.
       - `DOUBLE_SCAN`: Stiker dipindai ulang dalam selang waktu < 10 detik.
       - `OVER_LIMIT`: Pegawai membawa handphone melebihi batas yang diizinkan instansi.

### C. Fitur Cadangan Pencarian Manual (*Fallback Search*)
Jika stiker QR tergores, basah, atau scanner USB mengalami gangguan:
1. Klik tombol **"Pencarian Manual (F2)"** di layar scan.
2. Ketik minimal 2 karakter Nama atau NIP pegawai yang bersangkutan.
3. Pilih perangkat handphone terdaftar yang sesuai dari daftar pencarian.
4. Klik tombol **"Eksekusi Pindai Masuk"** atau **"Eksekusi Pindai Keluar"**.
5. Sistem akan mencatat pemindaian manual dan menandainya secara transparan di log pengawasan.

---

## 3. Panduan Admin SIPANDA (Kepegawaian & Registrasi HP)

### A. Mengelola Data Master Pegawai (`/employees`)
1. **Tambah Pegawai Manual:** Klik tombol *"Tambah Pegawai"*, isi NIP, Nama Lengkap, Jabatan, Unit Kerja, Nomor HP, dan unggah pasfoto (opsional).
2. **Impor Massal Excel/CSV:**
   - Unduh template Excel resmi melalui tombol *"Unduh Format Excel"*.
   - Isi kolom data pegawai tanpa mengubah struktur header kolom.
   - Unggah berkas Excel; sistem akan melakukan validasi dan mengimpor hingga ratusan baris data dalam waktu < 5 detik.

### B. Registrasi Handphone Pegawai (`/phones`)
1. Pilih menu **Registrasi HP**.
2. Klik tombol *"Daftarkan Handphone Baru"*.
3. Pilih nama pegawai pemilik dari daftar *typeahead*, lalu isi data perangkat: Merek, Model, Warna, dan Nomor IMEI (opsional).
4. Status awal handphone adalah **PENDING**.
5. Admin dapat meninjau dan menekan tombol:
   * **Setujui (Approve):** Mengaktifkan izin bawa handphone dan mencatat ID penyetujui.
   * **Tolak (Reject):** Menolak pendaftaran dengan wajib mengisi alasan penolakan.
   * **Cabut Izin (Revoke):** Menonaktifkan izin handphone jika masa berlaku habis atau terjadi pelanggaran.
   * **Terbitkan Ulang Token (Reissue):** Menghasilkan token QR acak baru jika stiker lama rusak atau hilang tanpa menghapus riwayat perangkat.

### C. Mencetak Stiker QR Handphone
* **Cetak Stiker Satuan (Label Saku 64mm × 38mm):**
  - Klik ikon printer pada baris handphone yang telah berstatus *APPROVED*.
  - Dokumen PDF presisi berukuran saku 64mm × 38mm akan terbuka dan siap dicetak ke printer label stiker.
* **Cetak Massal A4 (15 Stiker per Lembar dengan Seleksi Checkbox):**
  - Beri tanda centang pada kotak seleksi (*checkbox*) di sebelah kiri baris handphone yang ingin dicetak.
  - Sebuah bilah aksi mengambang (*floating banner*) akan muncul di bagian bawah layar menampilkan jumlah HP yang dipilih.
  - Klik tombol *"Cetak X Stiker Terpilih"* (atau klik tombol cetak massal utama untuk mencetak seluruh HP disetujui).
  - Sistem menghasilkan lembar kerja A4 rapi berisikan 15 stiker per halaman lengkap dengan garis potong putus-putus (*cut guide*).

---

## 4. Panduan Ka.KPLP / Validator (Validasi Harian & Anomali)

### A. Validasi Rekapitulasi Harian (`/validations`)
Sesuai SOP Lapas, Kepala Kesatuan Pengamanan Lapas (Ka.KPLP) wajib memeriksa dan memvalidasi rekaman keluar-masuk handphone pada setiap pergantian hari:
1. Buka menu **Validasi Harian**.
2. Pilih tanggal operasional yang ingin ditinjau.
3. Periksa statistik harian: Total Scan Masuk, Total Scan Keluar, Total Anomali, dan Jumlah HP yang masih tercatat di dalam.
4. Klik tombol **"Tinjau & Validasi"**:
   * **Validasi Resmi (Approve):** Beri catatan berita acara lalu klik *"Validasi Harian"*. Status berubah menjadi **VALIDATED** dan sistem secara otomatis **mengunci seluruh log scan pada tanggal tersebut** sehingga tidak dapat dimanipulasi lagi.
   * **Tolak Rekapitulasi (Reject):** Jika ditemukan kejanggalan fisik, masukkan alasan penolakan pada kolom catatan. Kasus penolakan akan dicatat ke dalam audit trail.

### B. Menindaklanjuti Kasus Pelanggaran / Anomali
1. Pada dashboard atau menu Validasi, buka panel **"Kasus Anomali Terbuka"**.
2. Klik tombol *"Tindak Lanjuti"* pada kasus pelanggaran (misalnya: temuan `STILL_INSIDE` atau `UNKNOWN_QR`).
3. Masukkan catatan klarifikasi hasil interogasi atau pemeriksaan fisik oleh regu pengamanan (minimal 3 karakter).
4. Klik tombol *"Simpan Penanganan"*. Status kasus berubah menjadi tertutup (*resolved*) dengan riwayat pemeriksa tercatat utuh.

---

## 5. Panduan Kalapas / Pimpinan (Monitoring & Ekspor Laporan)

### A. Dashboard Monitoring Eksekutif (`/dashboard`)
1. Menampilkan 6 kartu metrik utama real-time: Total Scan Hari Ini, Total Masuk, Total Keluar, Anomali Terbuka, Total HP Aktif Disetujui, dan Persentase Pegawai Berizin.
2. Grafik tren aktivitas 30 hari terakhir untuk melihat pola kepatuhan.
3. Grafik jam tersibuk (*Peak Hours*) untuk memetakan beban lalu lintas di Pos P2U (pukul 07:00–08:00 dan 16:00–17:00).
4. Diagram distribusi handphone berdasarkan unit kerja pegawai.

### B. Cetak & Unduh Laporan Eksekutif M8 (`/reports`)
1. Pilih menu **Laporan Otomatis**.
2. Tentukan parameter laporan:
   * **Jenis Laporan:** Laporan Harian (1 Hari), Laporan Mingguan (7 Hari), Laporan Bulanan, atau Rentang Tanggal Kustom.
   * **Filter:** Seluruh data, hanya anomali/pelanggaran, atau berdasarkan unit kerja.
3. Klik tombol:
   * **Unduh PDF (Kop Resmi):** Menghasilkan berkas naskah dinas PDF resmi lengkap dengan Kop Surat Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin, tabel log pengawasan, dan blok tanda tangan basah Ka.KPLP serta Kalapas.
   * **Unduh Excel (.xlsx):** Menghasilkan berkas spreadsheet terformat rapi untuk keperluan arsip digital dinas.

---

## 6. Panduan Super Admin / Tim TI (Kelola Akun, Audit, & Sistem)

### A. Manajemen Pengguna Sistem (`/users`)
* **Membuat Akun Baru:** Pilih role yang sesuai (Administrator SIPANDA, Petugas P2U, Validator, Pimpinan). Peran pegawai biasa dilarang memiliki akun login di SIPANDA.
* **Penghapusan Cerdas & Pengarsipan (Soft Delete):**
  - Menghapus akun wajib memasukkan konfirmasi kata sandi akun Anda sendiri.
  - Jika akun belum memiliki riwayat operasional: Dihapus permanen (*forceDelete*).
  - Jika akun telah memiliki riwayat scan, validasi, atau persetujuan: **Diarsipkan secara aman** (*Soft Delete* + nonaktif). Nama akun terarsip tetap muncul di log masa lalu dengan tanda `(diarsipkan)`.
  - Akun terarsip dapat dipulihkan kembali sewaktu-waktu oleh Super Admin melalui filter *"Diarsipkan"* → tombol *"Pulihkan"*.

### B. Status Sistem & Diagnosa M10 (`/system/status`)
* Menampilkan 4 indikator kesehatan sistem (*Traffic Light UI*):
  1. Status Ruang Disk Server (Hijau jika bebas > 20 GB).
  2. Integritas Basis Data SQLite (Status WAL mode dan keutuhan tabel).
  3. Status Cadangan Terakhir (Status backup otomatis 24 jam terakhir).
  4. Deteksi Server Web (Apache 2.4 & PHP 8.3 ZTS).
* Menyediakan tombol **"Mulai Pencadangan Manual"** untuk membuat backup darurat dalam format ZIP.
* Menyediakan tombol **"Unduh Berkas Diagnosa"** untuk mengunduh laporan kesehatan teknis bebas data pribadi.

### C. Audit Trail Spatie (`/system/audit`)
* Mencatat seluruh riwayat operasional tingkat tinggi: pembuatan akun, perubahan peran, reset kata sandi, persetujuan handphone, validasi harian, hingga pencadangan data lengkap dengan perbandingan nilai lama dan nilai baru (*diff metadata*).

---

## 7. Panduan Peluncur 1-Klik & Akses Online (Cloudflare Tunnel)

Untuk kemudahan operasional harian bagi petugas non-teknis, SIPANDA menyediakan 3 berkas peluncur praktis di folder utama tanpa perlu mengetik perintah terminal:

### A. 🟢 `mulai-dev.bat` (Mulai Aplikasi 1-Klik)
1. Cukup klik ganda berkas **`mulai-dev.bat`**.
2. Skrip otomatis memeriksa ketersediaan PHP dan Node.js portable, menyalakan WhatsApp Baileys (Port 3721), dan menyalakan Web Server Laravel (Port 8000).
3. Buka browser di alamat `http://localhost:8000` (atau IP LAN Komputer Pusat).

### B. 🌐 `bagikan-link.bat` (Bagikan Link Online & QR Code ke WhatsApp)
1. Saat aplikasi sedang berjalan, klik ganda berkas **`bagikan-link.bat`**.
2. Menghubungkan sistem ke Cloudflare Tunnel resmi dan menghasilkan:
   * **Tautan Publik HTTPS:** Aman diakses dari mana saja tanpa kabel LAN / IP publik.
   * **QR Code di Layar Terminal:** Dapat dipindai langsung dari kamera smartphone / tablet.
   * **Berkas Ringkasan di Desktop:** Otomatis membuat berkas `LINK-ONLINE-SIPANDA.txt` dan menyalin tautan ke clipboard.
3. **Pilihan Kirim ke WhatsApp:**
   * **Pilihan 1 (Kirim via Gateway WhatsApp):** Otomatis mengirim pesan resmi berisikan link P2U, link dashboard, dan tautan gambar QR code langsung ke nomor petugas atau grup dinas melalui port 3721.
   * **Pilihan 2 (Buka WhatsApp Web):** Membuka browser dengan pesan siap kirim (1-klik share).
   * **Pilihan 3 (Lewati):** Tautan tetap aktif tanpa mengirim ke WhatsApp.
4. Di antarmuka web menu **Status Sistem (`/system/status`)**, muncul banner indikator online aktif lengkap dengan tombol **Kirim Tautan ke WA**.

### C. 🔴 `berhenti-dev.bat` (Hentikan Layanan 1-Klik)
1. Saat selesai bertugas atau mematikan server, klik ganda berkas **`berhenti-dev.bat`**.
2. Seluruh proses (Laravel Server, WhatsApp Gateway, dan Cloudflare Tunnel) akan dihentikan secara bersamaan dengan bersih dan aman.
