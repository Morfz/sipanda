# BERITA ACARA SERAH TERIMA PEKERJAAN (BAST)
### PENGEMBANGAN APLIKASI SISTEM INFORMASI PENGAWASAN DAN ADMINISTRASI PERANGKAT PEGAWAI (SIPANDA)
**Nomor: W.11.PAS.PAS.XX.UM.01.01-........./2026**

---

Pada hari ini, **................** tanggal **...** bulan **................** tahun **Dua Ribu Dua Puluh Enam** (..-..-2026), bertempat di Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin, kami yang bertanda tangan di bawah ini:

1. **Nama** : ....................................................  
   **Jabatan** : Tim Pengembang Perangkat Lunak / Pemilik Proposal SIPANDA  
   **Alamat** : ....................................................  
   Bertindak untuk dan atas nama Tim Pengembang Aplikasi SIPANDA, yang selanjutnya disebut sebagai **PIHAK PERTAMA**.

2. **Nama** : ....................................................  
   **NIP** : ....................................................  
   **Pangkat/Gol** : ....................................................  
   **Jabatan** : Kepala Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin  
   **Alamat** : Jl. Pangeran Drajat No. 59, Kesambi, Kota Banjarmasin, Kalimantan Selatan  
   Bertindak untuk dan atas nama Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin, yang selanjutnya disebut sebagai **PIHAK KEDUA**.

Secara bersama-sama menyatakan bahwa:

### PASAL 1: PERNYATAAN SERAH TERIMA
PIHAK PERTAMA telah menyerahkan kepada PIHAK KEDUA, dan PIHAK KEDUA telah menerima dari PIHAK PERTAMA hasil pekerjaan pengembangan perangkat lunak:
* **Nama Sistem:** Sistem Informasi Pengawasan dan Administrasi Perangkat Pegawai (SIPANDA) Versi 1.0.0
* **Lingkungan Operasional:** Server Lokal Komputer Windows Lapas Narkotika Kelas IIA Banjarmasin (Jalur I Offline Tanpa Ketergantungan Internet)

---

### PASAL 2: RUANG LINGKUP HASIL PEKERJAAN
Adapun rincian paket pekerjaan yang diserahterimakan meliputi:

1. **Paket Berkas Instalasi Mandiri:**
   * Satu berkas pemasang offline: `SIPANDA-Setup-v1.0.0.exe` (termasuk bundel Apache 2.4 VS16 Win64, runtime PHP 8.3 ZTS, dan basis data SQLite mode WAL).
   * Nilai Hash Verifikasi Integritas: `CHECKSUM-SHA256.txt`.
2. **Modul Aplikasi Siap Pakai:**
   * **M1 (Autentikasi & Hak Akses):** Otorisasi berbasis peran (*RBAC*) untuk 5 peran fungsional (`super_admin`, Administrator SIPANDA / `admin_spion`, `petugas_p2u`, `validator`, `pimpinan`), fitur hapus dan arsip akun cerdas dengan konfirmasi kata sandi.
   * **M2 (Master Pegawai):** Manajemen data pegawai, upload foto, dan fasilitas impor massal format spreadsheet Excel (.xlsx).
   * **M3 (Registrasi HP & Cetak QR):** Registrasi perangkat handphone, alur persetujuan izin dinas, pencetakan stiker QR saku tunggal (64x38mm), dan cetak massal lembar A4 (15 stiker per halaman) dengan seleksi checkbox.
   * **M4 & M5 (Layar Scan P2U, Log & Anomali):** Layar scan interaktif pos penjagaan, penentuan arah otomatis (IN/OUT), respon audio-visual (chime & buzzer), deteksi 6 anomali pengawasan, tombol darurat pencarian manual (F2), dan log audit bukti tak terhapuskan (*append-only*).
   * **M6 (Dashboard Monitoring):** Pemantauan real-time aktivitas harian, visualisasi tren grafik 30 hari, jam tersibuk, dan sebaran unit kerja.
   * **M7 (Validasi Harian Ka.KPLP):** Modul pemeriksaan berita acara harian oleh Ka.KPLP dengan penguncian log tervalidasi dan penanganan tindak lanjut pelanggaran.
   * **M8 (Laporan Eksekutif):** Generator laporan dinas otomatis berkop surat resmi Kemenkumham format PDF dan ekspor Excel.
   * **M9 & M10 (Pencadangan, Audit Trail & Status Sistem):** Pencadangan otomatis berkala, pemulihan data 1-klik (*disaster recovery*), pencatatan jejak audit aktivitas (*Audit Trail*), serta lampu indikator kesehatan sistem (*Traffic Light UI*).
3. **Pintasan Mandiri Pemeliharaan di Desktop Server:**
   * Pintasan *"Buka SIPANDA"* dan *"Layar Scan SIPANDA"*.
   * Pintasan *"Perbaiki SIPANDA"* (diagnostik mandiri integritas database dan restart service otomatis).
   * Pintasan *"Pulihkan SIPANDA dari Cadangan"* (wizard restore mandiri).
   * Pintasan *"Kirim Diagnosa SIPANDA"* (pengumpul berkas log anonim tanpa data pribadi pegawai sesuai UU PDP No. 27/2022).
   * Berkas petunjuk alamat jaringan: `ALAMAT-SIPANDA.txt`.
4. **Dokumen Pendukung Serah Terima:**
   * Panduan Instalasi Mandiri Bergambar (`PANDUAN-INSTALASI.md`).
   * Panduan Pengguna Berdasarkan Peran (`PANDUAN-PENGGUNA.md`).
   * Panduan Pencadangan & Pemulihan Basis Data (`PANDUAN-BACKUP-PULIHKAN.md`).
   * Panduan Penanganan Masalah Mandiri (`TROUBLESHOOTING.md`).
   * Naskah Video Pelatihan Petugas (`NASKAH-VIDEO.md`).
   * Catatan Rilis Perangkat Lunak (`CHANGELOG.md`).
   * Formulir Daftar Akun yang Diserahkan (`DAFTAR-AKUN-SERAH-TERIMA.md`).

---

### PASAL 3: PENGUJIAN PENERIMAAN PENGGUNA (UAT)
PIHAK KEDUA telah melakukan pengujian menyeluruh pada komputer server dan klien Pos Jaga P2U dengan hasil bahwa seluruh fungsi sistem beroperasi secara normal, bebas galat (*zero error*), dan memenuhi seluruh butir kriteria penerimaan (*Acceptance Criteria*).

---

### PASAL 4: KEPEMILIKAN DATA & KERAHAASIAAN
1. Seluruh data pegawai, data nomor handphone, foto, rekaman log pergerakan, dan basis data adalah **hak milik penuh Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin**.
2. PIHAK PERTAMA menjamin bahwa tidak ada pintu belakang (*backdoor*), pelacakan jarak jauh (*telemetry*), maupun penyimpanan data di server luar lapas.
3. Kerahasiaan akun administrator beralih sepenuhnya kepada PIHAK KEDUA terhitung sejak penandatanganan Berita Acara ini.

---

Demikian Berita Acara Serah Terima ini dibuat dalam rangkap 2 (dua) bermeterai cukup dan memiliki kekuatan hukum yang sama bagi kedua belah pihak.

<br><br>

| **PIHAK PERTAMA**<br>Tim Pengembang Aplikasi SIPANDA | **PIHAK KEDUA**<br>Kepala Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin |
| :---: | :---: |
| <br><br><br><br>**( .................................................... )** | <br><br><br><br>**( .................................................... )**<br>NIP. .................................................... |
