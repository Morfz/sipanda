# SIPANDA — Project Brief untuk Gemini

> **Catatan penggantian nama:** aplikasi ini sebelumnya bernama **SPION** (nama di proposal, SOP, dan SK Tim Efektif). Nama diganti menjadi **SIPANDA** atas keputusan pemilik produk. Dokumen resmi Lapas yang masih menyebut SPION dicatat sebagai riwayat (BAST menulis "SIPANDA, sebelumnya SPION"). Penggantian menyeluruh (tampilan dan identitas teknis) dikerjakan lewat prompt **N1**; sampai selesai, kode lama masih memakai nama `spion` dan itu bukan kesalahan.

> **Cara pakai dokumen ini:** Tempel seluruh dokumen ini ke agen pembuat di awal sesi (atau simpan sebagai `docs/BRIEF.md` di folder proyek, lihat Bagian 0A). Setelah itu, kerjakan **satu sprint per sesi** (Bagian 9). Hasil tiap sprint dikembalikan ke Project Manager (Claude) untuk direview sebelum lanjut.

---

## 0. PERAN & ATURAN KERJA (BACA DULU)

**Peran kamu (agen pembuat, apa pun modelnya di Antigravity):** Lead Developer yang membangun aplikasi SIPANDA dari nol.
**Peran Project Manager (Claude):** menyusun rencana, mereview hasil, menjaga scope.
**Peran Pemilik Produk (user):** mengambil keputusan akhir dan menguji hasilnya.

**Aturan kerja:**
1. Kerjakan **hanya sprint yang diminta**. Jangan mengerjakan sprint berikutnya.
2. Tulis **kode lengkap**, bukan potongan atau placeholder (`// TODO`, `...` dilarang).
3. Untuk setiap file, tampilkan **path lengkap** lalu isinya.
4. Jika ada hal yang tidak jelas, **tanya dulu** (maksimal 3 pertanyaan sekaligus). Jangan menebak aturan bisnis.
5. Hal bertanda **[ASUMSI]** adalah keputusan sementara PM. Boleh dikoreksi jika ada alasan kuat. Sebutkan alasannya.
6. Akhiri setiap sprint dengan: (a) daftar file yang dibuat/diubah, (b) cara menjalankan, (c) cara menguji, (d) checklist Acceptance Criteria dengan status ✅/❌, (e) masalah yang belum selesai.
7. Bahasa antarmuka aplikasi: **Bahasa Indonesia**. Nama variabel/kode: **Bahasa Inggris**.
8. **Aplikasi ini akan dipasang sendiri oleh pegawai Lapas yang non-teknis, bukan oleh developer.** Semua yang kamu buat harus bisa dipasang, dijalankan, dicadangkan, dan diperbarui lewat **skrip dan panduan tertulis** (lihat Bagian 9A). Jangan menaruh path, URL, atau kredensial yang di-hardcode.
9. **Selama pengembangan, hanya gunakan data dummy.** Jangan meminta atau memakai data pegawai asli.
10. **Pengembang tidak dapat hadir di lokasi, dan akses jarak jauh ke PC klien tidak diizinkan.** Maka aplikasi harus **memasang diri sendiri, memulihkan diri sendiri, dan mendiagnosis diri sendiri** (Bagian 9A). Kamu menulis kode, skrip, dan pemasangnya; **proses build dan uji di Windows bersih dijalankan oleh user**, jadi sertakan perintah build yang jelas dan checklist uji.
11. **Dilarang menjalankan tugas latar belakang, peramban headless, atau server yang tidak dihentikan** untuk verifikasi, kecuali diminta PM. Semua perintah berjalan di latar depan dengan batas waktu (timeout), dan proses yang kamu mulai harus dihentikan di blok `finally`. Bila verifikasi otomatis tidak selesai dalam 15 menit, **berhenti** dan laporkan apa yang terbukti, apa yang tidak, dan checklist uji manual untuk user. Jangan mencoba ulang dengan skrip baru.

---

## 0A. AGEN PEMBUAT DI ANTIGRAVITY: PILIHAN MODEL & KONSISTENSI

### 0A.1 Pilihan model

| Model di pemilih Antigravity | Peran | Kapan dipakai |
|---|---|---|
| **Gemini 3.8 Flash — Medium** | **Pembangun utama (default)** | Sebagian besar pekerjaan: Sprint 1, 2, 3, 5, 6 (CRUD, Livewire, dashboard, laporan, tes) |
| **Gemini 3.8 Flash — High** | Pembangun untuk bagian sulit | Skrip pemasang Windows (Sprint 0 dan 7), logika scan dan anomali (Sprint 4), konkurensi SQLite. **Naikkan tingkat berpikir lebih dulu sebelum ganti model.** |
| **Claude Opus 4.6 (Thinking)** | Peninjau/penyelamat, bukan pembangun harian | Tinjauan keamanan Sprint 7, bug yang gagal diperbaiki 2 kali oleh pembangun utama, keputusan arsitektur besar. Pakai hemat (kuota terbatas). |
| **Claude Sonnet 4.6 (Thinking)** | Peninjau yang lebih hemat | Review hasil akhir tiap sprint, bug menengah |
| **GPT-OSS 120B (Medium)** | Prioritas terendah | Tugas ringan atau pendapat kedua. Bukan untuk kode inti. |
| **Gemini 4 Argon** | Tidak tersedia | Abaikan sampai tersedia |

> Dasar pemilihan Gemini 3.8 Flash sebagai default: model bawaan Antigravity yang diposisikan Google untuk rekayasa perangkat lunak jangka panjang dan agen otonom (klaim vendor), serta hemat kuota. Tetap **ukur lewat hasil tes**, bukan klaim.

### 0A.2 Aturan pergantian model

1. **Satu sprint = satu model utama.** Jangan ganti di tengah sprint kecuali macet.
2. **Eskalasi bertahap:** naikkan tingkat berpikir → baru ganti model, hanya bila gagal 2 kali dengan galat yang sama.
3. **Model peninjau tidak menulis ulang kode yang sudah lulus tes.** Ia membuat daftar temuan; perbaikan dikerjakan pembangun utama (atau perbaikan kecil yang terarah).
4. **Commit git sebelum dan sesudah** setiap pergantian model.
5. **Tes otomatis adalah hakim**, bukan pendapat model.

**Prompt untuk model peninjau:**

```
Kamu peninjau (reviewer), bukan pembangun. Baca docs/BRIEF.md, docs/CONVENTIONS.md,
docs/DECISIONS.md, lalu tinjau perubahan terakhir (git diff). Cari: bug, celah keamanan,
pelanggaran aturan bisnis Bagian 5, pelanggaran CONVENTIONS, dan tes yang kurang.
Keluarkan daftar temuan berprioritas (Tinggi/Sedang/Rendah) dengan file dan barisnya.
Jangan menulis ulang kode kecuali diminta.
```

### 0A.3 Menjaga konsistensi antar-agen dan antar-sesi

Model berbeda **tidak akan menghasilkan kode yang identik**, bahkan model yang sama pun bisa berbeda antar sesi. Yang dijaga adalah **konsistensi perilaku dan gaya**, lewat berkas memori proyek berikut. **Wajib dibaca di awal setiap sesi dan diperbarui di akhir setiap sesi:**

| Berkas | Isi |
|---|---|
| `docs/BRIEF.md` | Salinan dokumen ini (sumber kebenaran) |
| `docs/CONVENTIONS.md` | Gaya kode, penamaan, struktur folder, pola komponen, pustaka yang dipakai/dilarang, pesan UI Bahasa Indonesia |
| `docs/DECISIONS.md` | Log keputusan: tanggal, keputusan, alasan, model/agen yang memutuskan |
| `docs/PROGRESS.md` | Status sprint: selesai, tersisa, masalah terbuka, perintah menjalankan tes |

**Aturan:** keputusan di `DECISIONS.md` tidak boleh diubah tanpa persetujuan PM; pustaka baru tidak boleh ditambah tanpa dicatat di sana.

### 0A.4 Tabel agen per sprint

| Sprint | Fokus | Pembangun & tingkat | Peninjau | Alasan |
|---|---|---|---|---|
| **0a** | Proyek Laravel, konfigurasi, `docs/`, git | Gemini 3.8 Flash **High** | — | Fondasi dan konvensi menentukan seluruh sprint berikutnya |
| **0b** | Pemasang Windows, `--cek`, Docker | Gemini 3.8 Flash **High** | **Opus 4.6 (Thinking)**, wajib | Skrip pemasang paling berisiko; tidak ada pendampingan jarak jauh |
| 1 | Auth, role, layout | Gemini 3.8 Flash Medium | — | Pola standar |
| 2 | Data pegawai, impor Excel | Gemini 3.8 Flash Medium | — (opsional Sonnet bila impor bermasalah) | CRUD rutin |
| 3 | Registrasi HP, QR, cetak stiker | Gemini 3.8 Flash Medium | — | Rutin; uji pindai QR dilakukan user |
| **4** | Layar scan, log, anomali | Gemini 3.8 Flash **High** | **Sonnet 4.6 (Thinking)**, wajib | Inti produk dan logika bisnis Bagian 5 |
| 5 | Dashboard, validasi harian | Gemini 3.8 Flash Medium | — | Rutin; cek kecocokan angka lewat tes |
| 6 | Backup, Status Sistem, audit, laporan | Medium; **High** untuk backup/restore | Sonnet 4.6 untuk backup/restore (opsional) | Kegagalan backup tidak boleh terjadi |
| **7** | Hardening, penyempurnaan pemasang, serah terima | Gemini 3.8 Flash **High** | **Opus 4.6 (Thinking)**, wajib (keamanan dan pemasang) | Rilis akhir; kesalahan sulit diperbaiki dari jauh |

**Aturan eskalasi (berlaku di semua sprint):**
1. Gagal dua kali dengan galat yang sama → naikkan tingkat berpikir (Medium → High).
2. Masih gagal → ganti ke Sonnet 4.6 (Thinking), lalu Opus 4.6 (Thinking) sebagai pilihan terakhir.
3. Pergantian hanya setelah commit dan `docs/PROGRESS.md` diperbarui (Bagian 0A.2 dan 0A.3).
4. Peninjau Claude **wajib** hanya pada 0b, 4, dan 7 untuk menghemat kuota; sprint lain opsional.
5. GPT-OSS 120B tidak dipakai di sprint mana pun; hanya untuk pendapat kedua bila diminta PM.

---

## 0B. MENGHUBUNGKAN PROYEK KE GITHUB (dikerjakan USER sebelum Sprint 0a)

Repositori: **`https://github.com/Morfz/spion`** (harus **Private**).

| # | Langkah | Perintah / tindakan (PowerShell di folder proyek) |
|---|---|---|
| 1 | Pastikan repo berstatus **Private** | GitHub → repo → Settings → General → bagian Danger Zone (Change visibility). Brief ini memuat detail SOP internal Lapas. |
| 2 | Inisialisasi git | `git init -b main` |
| 3 | Sambungkan ke GitHub | `git remote add origin https://github.com/Morfz/spion.git` |
| 4 | Atur identitas (sekali saja) | `git config user.name "nama"` lalu `git config user.email "email"` |
| 5 | Simpan brief ini sebagai `docs/BRIEF.md`, lalu commit awal | `git add .` lalu `git commit -m "Tambah brief proyek"` |
| 6 | **Push pertama dilakukan USER sendiri** | `git push -u origin main`. Git for Windows membuka browser untuk login GitHub (Git Credential Manager). |
| 7 | Verifikasi | `git remote -v` menampilkan alamat repo; halaman GitHub menampilkan `docs/BRIEF.md` |

**Jika repo ternyata sudah berisi file** (mis. README bawaan GitHub) dan push ditolak: jalankan `git pull origin main --allow-unrelated-histories`, selesaikan konflik bila ada, lalu push lagi.

**Aturan untuk agen pembuat:**
1. Jika langkah 1–5 sudah dilakukan user, agen cukup **memverifikasi** (`git status`, `git remote -v`) dan melanjutkan; jangan menginisialisasi ulang.
2. Agen **commit di laptop saja**. Agen **tidak menjalankan `git push`**, tidak menaruh token atau kata sandi di URL remote, di repo, atau di berkas konfigurasi apa pun. Bila perlu push, minta user menjalankannya.
3. Tidak boleh ada `.env`, berkas database, backup, data pegawai/HP, atau kredensial di dalam commit (periksa `.gitignore` sebelum commit pertama kode aplikasi).
4. Alur cabang: `main` untuk hasil stabil, satu cabang per sprint (`sprint-N`), digabung ke `main` setelah tes lulus dan PM menyetujui; satu tag per versi rilis (mis. `v0.1.0`).

---

## 1. RINGKASAN APLIKASI

### 1.1 Inti (satu paragraf)

**SIPANDA** (sebelumnya bernama **SPION**, *Sistem Pengawasan Internal Handphone*; kepanjangan SIPANDA **belum ditentukan klien**, jangan mengarangnya): Aplikasi untuk **mencatat dan mengawasi keluar-masuk handphone pribadi milik PEGAWAI** (bukan warga binaan) di Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin. Setiap HP pegawai didaftarkan dan diberi **QR Code/barcode**. Saat pegawai melewati **Pos Pintu Utama (P2U)**, petugas **memindai QR** dengan barcode scanner, memeriksa HP secara fisik, dan sistem mencatat kejadian itu otomatis. Pimpinan memantau lewat **dashboard** dan menerima **laporan otomatis**.

### 1.2 ⚠️ Yang BUKAN SIPANDA (penting untuk menghindari salah paham)

| SIPANDA **bukan** | SIPANDA **adalah** |
|---|---|
| Aplikasi penyadap / spyware | Sistem pencatatan administratif (check-in/check-out) |
| MDM atau aplikasi yang dipasang di HP pegawai | Aplikasi web yang berjalan di PC pos jaga dan server |
| Pelacak lokasi atau pembaca isi HP (chat, galeri, panggilan) | Pencatat **identitas HP + waktu + petugas + hasil pemeriksaan** |
| Pengawas HP warga binaan | Pengawas **HP pegawai** yang masuk ke area Lapas |

> **Guardrail wajib:** Jangan membuat fitur yang membaca isi, lokasi, atau aktivitas HP. Data pegawai adalah data pribadi (UU PDP No. 27/2022), jadi kumpulkan seminimal mungkin.

### 1.3 Latar belakang & masalah

- Pengawasan HP pegawai saat ini **manual** (pemeriksaan langsung dan laporan insidental): lambat, tidak konsisten, rawan salah catat, datanya tidak terdokumentasi, dan pelaporan lambat.
- Akar masalah (hasil 5-Why di proposal): belum ada aplikasi khusus pengawasan HP pegawai.
- Dasar kebijakan: Nota Dinas Kalapas 18 Juni 2026 tentang pembatasan HP pribadi pegawai yang boleh dibawa ke dalam Lapas (bagian dari 15 Program Akselerasi Kementerian Imigrasi dan Pemasyarakatan). Data HP pegawai awalnya dikumpulkan lewat Google Form.

### 1.4 Tujuan & hasil yang diharapkan

1. Pengawasan HP pegawai **terdigitalisasi, real-time, dan terdokumentasi**.
2. Pimpinan punya **dashboard** untuk keputusan berbasis data.
3. **Laporan otomatis** (hilang kerja manual rekap).
4. Mendukung Zona Integritas (WBK/WBBM) dan disiplin pegawai.
5. Jangka panjang: bisa **direplikasi** ke UPT Pemasyarakatan lain.

### 1.5 Pengguna & peran (role)

| Role | Siapa | Tugas utama di aplikasi |
|---|---|---|
| `super_admin` | Tim IT/pengembang | Kelola semua, konfigurasi, backup |
| `admin_sipanda` | Operator/Admin SIPANDA (Subsi Administrasi & Pelaporan) | Kelola data pegawai & HP, cetak QR, lihat laporan |
| `petugas_p2u` | Petugas pengamanan di P2U | **Scan** QR, periksa HP, catat hasil |
| `validator` | Ka.KPLP (Kepala Pengamanan) | **Validasi** data harian, lihat dashboard |
| `pimpinan` | Kalapas, Kepala Seksi Adm Kamtib | Lihat dashboard & laporan (read-only) |
| `pegawai` | Pegawai Lapas | **Tidak ada akun di MVP.** Pegawai hanya tercatat sebagai data (`employees`). Role ini dicadangkan untuk fase 2 dan **tidak boleh** dibuat, dipilih di Kelola Pengguna, di-seed, atau dibuat otomatis saat pegawai didaftarkan atau diimpor. |

### 1.6 Alur bisnis (SOP resmi dari proposal)

```
1.Registrasi Pegawai → 2.Generate Barcode → 3.Scan Barcode di P2U → 4.Verifikasi Data
→ 5.Pemeriksaan Handphone → 6.Data Masuk Database → 7.Monitoring Dashboard
→ 8.Validasi Ka.KPLP → 9.Laporan Otomatis → 10.Evaluasi Berkala
```

Pengelompokan di infografis SOP: **Registrasi → Pemeriksaan HP → Monitoring Data → Validasi Data → Pelaporan → Evaluasi**.

### 1.7 Lingkungan operasional (menentukan keputusan teknis)

- Perangkat: **2 PC** (1 PC user/pos jaga, 1 PC server), **1 barcode scanner**, printer (cetak QR), jaringan **intranet/internet**.
- Pemakai awam teknologi, bekerja cepat di pintu masuk → UI harus **sangat sederhana**.
- Tim di proposal: Ketua/Penanggung jawab, Koordinator SIPANDA, Admin & Dokumentasi, dan 2 Pengawas.
- Anggaran proposal: ±Rp15 juta total (aplikasi hanya Rp4 juta) → **solusi harus ringan dan murah**, tanpa biaya langganan wajib.
- **Pengembang tidak bisa hadir di lokasi, dan akses jarak jauh ke PC Lapas tidak diizinkan (saat ini).** Pemasangan dilakukan sendiri oleh pegawai Lapas, jadi pemasang harus sangat sederhana (Bagian 9A).
- **Belum ada prototipe atau aplikasi sebelumnya** (konfirmasi pemilik proposal), jadi dibangun dari nol. Data awal HP pegawai dikumpulkan lewat **Google Form** (Nota Dinas 18 Juni 2026), jadi siapkan impor dari Excel/CSV hasil ekspor.
- **Sistem operasi PC server: Windows** (konfirmasi pemilik proposal). Versi, 32/64-bit, dan RAM belum diketahui.
- **Biaya masih bisa bertambah** (konfirmasi user); permintaan di luar P1 diperlakukan sebagai permintaan perubahan berbiaya (Bagian 2.4).
- **Perawatan setelah serah terima dilakukan/ditanggung pemilik proposal** (bukan staf IT ahli), jadi aplikasi harus nyaris tanpa perawatan.

---

## 2. SCOPE

### 2.1 MVP (wajib, Sprint 0–6)

- [M1] Login & hak akses per role
- [M2] Data master pegawai (CRUD + import dari Excel/CSV)
- [M3] Registrasi HP pegawai + generate & cetak QR
- [M4] **Layar Scan P2U** (inti aplikasi)
- [M5] Log keluar-masuk HP + deteksi anomali
- [M6] Dashboard monitoring
- [M7] Validasi harian oleh Ka.KPLP
- [M8] Laporan otomatis (PDF & Excel)
- [M9] Audit log + backup database
- [M10] Halaman **Status Sistem & Diagnosa** (agar bisa dirawat oleh non-teknis)
- [INS] **Pemasang (installer) Windows offline** + paket serah terima (Bagian 9A)

### 2.2 Fase 2 (JANGAN dikerjakan sekarang)

Portal pegawai (self-service), notifikasi WhatsApp/Telegram, aplikasi mobile, integrasi sistem pemasyarakatan lain, analitik lanjutan, multi-lokasi/multi-UPT.

> **Catatan PM tentang WhatsApp (CR-01, keputusan klien 1 Nov 2026):** klien meminta pengiriman **otomatis**: **laporan harian ke Kalapas** setelah jam kerja, **peringatan ke Ka.KPLP** selama jam kerja, dan laporan akhir hari ke Ka.KPLP. PC server **boleh** terhubung ke internet, dan klien menyatakan penerima yang berkepentingan boleh menerima pesan. Rencana: **WhatsApp Business Platform (Cloud API) langsung tanpa BSP**; bila pembayaran kartu tidak memungkinkan, pakai BSP lokal berfaktur rupiah. Server hanya **keluar** (HTTPS ke Meta), **tanpa koneksi masuk dan tanpa webhook**. Pengiriman lewat **outbox** asinkron (scan tidak boleh menunggu WhatsApp) dengan percobaan ulang dan status di Status Sistem. **Kanal berbasis driver** (`log`, `telegram`, `whatsapp_cloud`, `whatsapp_bsp`) di balik satu antarmuka, sehingga kanal dapat diganti lewat Pengaturan tanpa mengubah pemicu, outbox, atau isi laporan; pengembangan dan uji memakai driver `log`. Isi pesan **minimal** (angka ringkasan), tanpa nama, NIP, IMEI, atau nomor HP pegawai, kecuali ada persetujuan tertulis dan pengaturan dinaikkan. **Dilarang:** gateway WhatsApp tidak resmi. Akun Meta atas nama instansi. Dikembangkan di cabang terpisah **`cr-01-wa`** dan **tidak digabung ke `main` sebelum B1 dan R5 selesai**, dalam tiga tahap: **WA-1** fondasi (pengaturan, penerima, outbox, driver `log`, kartu Status Sistem); **WA-2** penjadwalan dan pemicu (laporan, peringatan, pembatasan, catch-up); **WA-3** driver `whatsapp_cloud`, dokumen penyiapan, dan penyesuaian pemasang (bundel sertifikat CA). Nilai awal **[ASUMSI, dapat diubah di Pengaturan]**: Senin–Jumat 07.30–16.00 WIB, laporan harian dan laporan akhir pukul 16.30; peringatan ke Ka.KPLP untuk QR tak dikenal, HP tidak aktif, melebihi batas HP, dan ditandai bermasalah; "HP masih di dalam" masuk laporan. **Mode pesan rinci (memuat nama) tidak dikerjakan.** Token disimpan terenkripsi dengan APP_KEY instalasi, write-only; setelah restore ke instalasi lain token harus diisi ulang.

### 2.3 Non-goals

Tidak ada pembacaan isi HP, pelacakan lokasi, pengenalan wajah, atau aplikasi yang dipasang di HP pegawai.

### 2.4 Prioritas bila anggaran/waktu terbatas

Anggaran jasa aplikasi di proposal hanya Rp4 juta, jadi scope harus dijaga. Pemotongan scope diputuskan **PM/user**, bukan Gemini.

| Prioritas | Isi | Boleh ditunda? |
|---|---|---|
| **P1 — wajib di Rilis 1.0** | M1–M5 (inti scan), dashboard dasar (kartu ringkas), **backup otomatis + restore**, **M10 Status Sistem**, **pemasang Windows + paket serah terima** | **Tidak** |
| **P2 — Rilis 1.0 bila muat** | Grafik dashboard lengkap, audit log lengkap | Ya |
| **P3 — Rilis 1.1 (disepakati terpisah)** | M7 validasi harian Ka.KPLP, M8 laporan PDF/Excel otomatis | Ya, tetapi keduanya ada di SOP proposal, jadi harus disepakati dengan pemilik proposal |

**Aturan:** bagian P1 tidak boleh dikorbankan demi P2/P3. Pemasang dan backup paling utama, karena tanpa keduanya aplikasi tidak bisa dipasang dan dipulihkan tanpa developer.

Karena biaya masih bisa bertambah, fitur P2/P3 dan setiap permintaan di luar brief diperlakukan sebagai **permintaan perubahan**: diestimasi dan disepakati terpisah sebelum dikerjakan.

---

## 3. SARAN TEKNOLOGI

### 3.1 Keputusan stack (pilihan utama)

| Lapisan | Pilihan | Alasan singkat |
|---|---|---|
| Arsitektur | **Aplikasi web server-rendered**, berjalan di jaringan lokal (LAN) | Cocok dengan 2 PC + intranet; tidak butuh internet |
| Backend | **Laravel 11 (PHP 8.3)** | Cepat membuat CRUD, auth, role, laporan; PHP umum dipakai di instansi pemerintah sehingga mudah dicari tenaga perawatnya |
| Database | **SQLite (mode WAL) sebagai default**; MySQL 8/MariaDB opsional lewat `.env` | Tidak ada layanan database terpisah, jadi pemasangan jauh lebih sederhana bagi klien non-teknis. Skala ±500 HP dan ratusan scan/hari masih memadai. Backup = menyalin satu berkas. **Kode harus netral terhadap database** (Eloquent/Query Builder, tanpa SQL khusus MySQL) supaya mudah pindah ke MySQL kelak. |
| Frontend | **Blade + Livewire 3 + Tailwind CSS + Alpine.js** | Interaktif tanpa SPA rumit |
| Grafik | **Chart.js** | Ringan, offline-capable |
| Auth & role | Laravel Breeze + `spatie/laravel-permission` | Standar, teruji |
| Audit | `spatie/laravel-activitylog` | Jejak perubahan otomatis |
| Backup | `spatie/laravel-backup` + tugas terjadwal Windows (Task Scheduler) | Backup harian otomatis (SQLite: salinan berkas; MySQL: dump) |
| QR Code | `simplesoftwareio/simple-qrcode` | Generate QR di server |
| PDF | `barryvdh/laravel-dompdf` | Laporan & kartu/stiker QR |
| Excel | `maatwebsite/excel` | Import pegawai & ekspor laporan |
| Real-time dashboard | **Polling Livewire tiap 5–10 detik** | Lebih sederhana dari WebSocket, cukup untuk skala ini |
| Deploy | **Jalur I (utama): pemasang Windows offline satu berkas.** **Jalur D (cadangan): Docker Compose**, hanya bila server ternyata Linux. **Jalur H (hosting online): tidak dikerjakan** kecuali ada instruksi tertulis PM (izin penyimpanan data online belum ada). Detail di Bagian 9A. | Pengembang tidak bisa hadir, akses jarak jauh tidak diizinkan, klien non-teknis |
| Pemasang Windows | **Inno Setup 6** + **Apache httpd 2.4 (64-bit, VS16) + mod_php dengan PHP 8.3 ZTS**, berjalan sebagai Windows Service Apache sendiri (keputusan PM D-016, menggantikan `artisan serve`). Cadangan bila Apache terbukti gagal: Caddy + beberapa proses `php-cgi` NTS, **hanya setelah dilaporkan ke PM**. | Multi-thread bawaan, tanpa pembungkus layanan buatan sendiri, satu berkas `.exe` offline |
| Testing | **Pest/PHPUnit** | Uji logika scan & hak akses |

**Alternatif stack tidak dianjurkan:** rencana pemasang offline (Bagian 9A) dibangun di atas Laravel + SQLite. Jika agen pembuat mengusulkan stack lain, jelaskan dampaknya terhadap pemasang dan tunggu persetujuan PM.

> **Catatan PM (hasil QA, 31 Okt 2026):** Laravel 11 tidak lagi menerima patch keamanan sejak 12 Maret 2026, dan Livewire v3 di bawah 3.6.4 memuat CVE-2025-54068 (eksekusi kode jarak jauh tanpa autentikasi). Keputusan PM: **Laravel 13 (minimal 13.30) dengan Livewire ≥ 3.8.3**; `spatie/laravel-backup` dibuang karena tidak dipakai (cadangan memakai perintah sendiri berbasis `VACUUM INTO`); Pest dinaikkan ke versi yang mendukung Laravel 13. Alasan: klien non-teknis tanpa akses jarak jauh tidak akan menaikkan versi sendiri sebelum tenggat Laravel 12 (24 Februari 2027). Laravel tidak punya versi LTS sejak v6, jadi jangan menyebut "LTS". Foto pegawai adalah data pribadi: disimpan di disk **private** dan disajikan lewat rute berotorisasi. Otorisasi diperiksa **di dalam setiap aksi Livewire**, bukan hanya di rute. **Setiap klaim "terverifikasi/dijalankan" dalam laporan agen wajib disertai keluaran mentah perintahnya.**

### 3.2 Barcode scanner (penting)

Scanner USB umumnya berperilaku seperti **keyboard (HID keyboard-wedge)**: membaca kode lalu "mengetik" ke input yang sedang fokus dan menekan Enter. Maka:
- Layar scan cukup berupa **satu input yang selalu autofocus**. **Tidak perlu driver atau SDK.**
- Input harus kembali fokus otomatis setelah setiap scan.
- Sediakan **fallback**: cari manual lewat NIP/nama jika QR rusak.

### 3.3 Keamanan QR

- Isi QR = **token acak (UUID/ULID)**, **bukan** data pribadi. Contoh: `SIPANDA-01HX...`. Prefiks token baru `SIPANDA-`; token lama berawalan `SPION-` **tetap dikenali** (pemindaian dan pola kirim otomatis menerima keduanya, prefiks dibaca dari config).
- Token bisa **dicabut/diganti** (jika HP hilang, diganti, atau QR bocor).
- QR statis bisa difoto/dicopy → itu sebabnya SOP mewajibkan **pemeriksaan fisik HP** oleh petugas. Layar scan harus menampilkan **foto pegawai + merek/model/warna HP** agar petugas bisa mencocokkan.

### 3.4 Keamanan umum

Password di-hash (bcrypt/argon2), CSRF aktif, validasi input, rate limit login, session timeout, HTTPS jika memungkinkan di LAN, role-based access pada **setiap route**, tidak ada data sensitif di URL, backup terenkripsi bila dibawa keluar server.

---

## 4. MODEL DATA (usulan)

> **[ASUMSI]** Field di bawah usulan PM. Proposal hanya menyebut "spesifikasi handphone", jadi detailnya belum baku. IMEI bersifat **opsional** (data sensitif).

```
users               id, name, email/username, password, role, is_active
employees           id, nip (unique), full_name, position, unit (seksi/subsi), photo_path, is_active
phones              id, employee_id, brand, model, color, imei (nullable), phone_number (nullable),
                    qr_token (unique), status [pending|approved|rejected|revoked],
                    current_location [outside|inside], registered_at, approved_by
phone_logs          id, phone_id, employee_id, direction [in|out], scanned_at, scanned_by (user_id),
                    post (default 'P2U'), inspection_result [ok|flagged], notes,
                    anomaly_type (nullable), validation_id (nullable)
daily_validations   id, date (unique), validated_by, status [pending|validated|rejected], notes, validated_at
violations          id, phone_log_id (nullable), employee_id, type, description, status [open|handled], handled_by
settings            key, value  (mis. max_phones_per_employee, nama_instansi)
activity_log        (otomatis oleh spatie/activitylog)
```

**Aturan data:**
- 1 pegawai boleh punya beberapa HP terdaftar; **[ASUMSI]** batas default 2 HP, bisa diubah di `settings`.
- Hapus data = **soft delete** untuk `employees` dan `phones`. `phone_logs` **tidak boleh diubah atau dihapus** (append-only) agar bisa jadi bukti.

---

## 5. ATURAN BISNIS SCAN (logika inti)

Saat QR dipindai di layar scan:

```
1. Cari phones.qr_token
   ├─ tidak ditemukan           → MERAH "QR tidak dikenal"     + catat anomali UNKNOWN_QR
   ├─ status ≠ approved         → MERAH "HP belum disetujui / dicabut" + anomali INACTIVE_PHONE
   └─ ditemukan & approved
       ├─ tampilkan: foto pegawai, nama, NIP, unit, merek/model/warna HP
       ├─ tentukan arah otomatis: current_location = outside → IN ; inside → OUT
       ├─ scan ganda < 10 detik pada token yang sama → tolak, "Scan ganda"
       ├─ petugas menekan [OK] atau [Tandai Bermasalah + catatan]
       └─ simpan phone_logs, perbarui phones.current_location
```

**Deteksi anomali otomatis:**

| Kode | Kondisi | Tindakan |
|---|---|---|
| `UNKNOWN_QR` | QR tidak terdaftar | Alert di dashboard |
| `INACTIVE_PHONE` | HP rejected/revoked/pending | Alert |
| `DOUBLE_SCAN` | Scan ulang < 10 detik | Tolak, tanpa log arah |
| `STILL_INSIDE` | Sampai akhir hari HP masih berstatus `inside` | Masuk daftar tinjauan Ka.KPLP |
| `OVER_LIMIT` | HP yang masuk melebihi batas per pegawai | Alert |
| `MANUAL_FLAG` | Petugas menandai bermasalah | Buka kasus di `violations` |

**UI scan harus:** layar penuh, teks besar, **hijau/merah dengan suara berbeda**, hasil tampil ≥ 2 detik lalu otomatis siap scan berikutnya, serta menampilkan 10 scan terakhir.

---

## 6. FITUR PER MODUL & ACCEPTANCE CRITERIA

### M1 — Login & role
- Login dengan username/email + password; logout; ubah password sendiri.
- ✅ Tiap role hanya melihat menu yang diizinkan; akses URL langsung tanpa izin → 403.
- ✅ 5 kali gagal login → throttle.
- **Kelola pengguna** (`super_admin` dan `admin_sipanda`): daftar, buat akun, ubah role, aktifkan/nonaktifkan, dan **reset kata sandi** (kata sandi sementara, wajib diganti saat login berikutnya). `admin_sipanda` tidak boleh membuat atau mengubah akun `super_admin`. Akun dapat **dihapus** dengan pengaman: akun **tanpa riwayat** dihapus permanen; akun **dengan riwayat** (pernah memindai, memvalidasi, menyetujui HP, atau tercatat di log) hanya **diarsipkan** (soft delete) agar jejak audit utuh dan log yang bersifat append-only tidak rusak. Aturan: tidak boleh menghapus akun sendiri; tidak boleh menghapus `super_admin` aktif yang terakhir; `super_admin` boleh menghapus semua role lain; `admin_sipanda` hanya boleh menghapus akun `petugas_p2u`, `validator`, dan `pimpinan`; wajib konfirmasi kata sandi; semua tindakan tercatat di activity log; sesi akun yang dihapus atau diarsipkan diakhiri. **Tanpa verifikasi email dan tanpa "lupa kata sandi" lewat email** (jaringan lokal tanpa server email).
- ✅ Admin dapat membuat akun petugas dan mereset kata sandi tanpa terminal; semua tindakan tercatat di activity log; ada tes otomatis untuk batasan role.
- **Tidak ada akun untuk pegawai biasa.** Akun hanya untuk `super_admin`, `admin_sipanda`, `petugas_p2u`, `validator`, dan `pimpinan`. Membuat atau mengimpor data pegawai **tidak pernah** membuat akun. Server menolak role `pegawai` (422), dan akun ber-role `pegawai` yang kebetulan ada tidak dapat login atau mengakses halaman apa pun.
- ✅ Ada tes otomatis untuk ketiga batasan di atas.
- ✅ Ada tes otomatis untuk semua aturan hapus dan arsip di atas (siapa boleh menghapus siapa, akun terakhir, akun dengan riwayat, konfirmasi kata sandi, sesi diakhiri).

### M2 — Master pegawai
- CRUD pegawai, upload foto, aktif/nonaktif, pencarian & filter unit.
- **Import Excel/CSV** (kolom: NIP, Nama, Jabatan, Unit). Tampilkan laporan baris sukses/gagal.
- ✅ NIP unik; import dengan 100 baris selesai < 10 detik; baris error dilaporkan jelas.

### M3 — Registrasi HP + QR
- Admin menambah HP untuk pegawai; status awal `pending` → admin menyetujui → `approved` (QR aktif).
- Cetak **stiker QR** sebagai PDF **satu halaman** berukuran **90 × 55 mm** (QR 28 × 28 mm) dan **cetak massal** A4 (2 kolom × 5 baris, garis potong tipis). Isi: QR, kode token, nama, NIP, unit kerja, merek/model/warna HP. Desain beraksen **biru tua `#002060`** dan **emas `#F8A800`** (diambil dari infografis SOP proposal): pita judul biru tua berteks putih, garis aksen emas, pita kaki biru tua berisi "Wajib dipindai di Pos P2U saat keluar/masuk". **QR selalu hitam di atas latar putih polos dengan zona tenang ≥ 2 mm, tidak boleh di atas warna.** Ukuran dan warna dibaca dari `config/sipanda.php`; logo instansi opsional dari pengaturan.
- Cabut/ganti QR (token baru, token lama tidak berlaku).
- ✅ QR hanya aktif jika `approved`; batas HP per pegawai ditegakkan; PDF stiker bisa dicetak A4 beberapa per lembar.
- ✅ Stiker tunggal selalu **1 halaman**, juga untuk nama, unit, dan perangkat yang sangat panjang (diuji otomatis). Dicetak pada ukuran sebenarnya (100%), QR terbaca oleh **scanner yang dipakai di P2U** (diuji user).

### M4 — Layar Scan P2U
- Sesuai Bagian 5. Hanya role `petugas_p2u`, `admin_sipanda`, `super_admin`.
- ✅ Scan → hasil tampil < 1 detik di jaringan lokal.
- ✅ Fokus input kembali otomatis; berfungsi dengan scanner USB tipe keyboard.
- ✅ Fallback cari manual berfungsi.

### M5 — Log & anomali
- Tabel log dengan filter tanggal, pegawai, unit, arah, anomali, petugas; ekspor Excel.
- ✅ Log tidak bisa diedit/dihapus lewat UI maupun route.

- **Tindak lanjut anomali** (tombol "Tindak Lanjut" di dashboard dan halaman Log & Anomali): hanya **`validator` (Ka.KPLP), `admin_sipanda`, dan `super_admin`**; `petugas_p2u` dan `pimpinan` hanya melihat. Wajib mengisi **catatan** (minimal 10 karakter). Tercatat siapa (`handled_by`), kapan (`handled_at`), dan catatannya, serta masuk activity log. Anomali yang sudah ditindaklanjuti tidak bisa diubah; **buka kembali** hanya oleh `validator` dan `super_admin`. Otorisasi diperiksa **di dalam aksi** (bukan hanya menyembunyikan tombol). `phone_logs` tidak berubah (append-only); status disimpan di tabel anomali/`violations`.
- ✅ Tombol tidak tampil dan aksi ditolak (403) untuk `petugas_p2u` dan `pimpinan`; tindak lanjut tanpa catatan ditolak; tes otomatis untuk semua role. Angka "kasus" pada judul daftar sama dengan angka KPI "Anomali Terbuka".

### M6 — Dashboard
- Kartu: **HP sedang di dalam**, masuk hari ini, keluar hari ini, anomali terbuka, % pegawai sudah registrasi.
- Grafik: tren harian 30 hari, distribusi per unit, jam tersibuk.
- Tabel: 10 aktivitas terbaru + daftar anomali terbuka. Auto-refresh 5–10 detik.
- ✅ Angka dashboard cocok dengan data log (diuji dengan seeder).

### M7 — Validasi harian Ka.KPLP
- Daftar tanggal berstatus `pending`; validator meninjau ringkasan + anomali, lalu **Validasi** atau **Tolak (wajib catatan)**.
- ✅ Hanya `validator` yang dapat memvalidasi; log pada tanggal tervalidasi **terkunci**.

### M8 — Laporan otomatis
- Laporan **harian, mingguan, bulanan, per pegawai, per unit, anomali**; format **PDF dan Excel**; kop instansi dapat diatur di `settings`.
- Penjadwalan: harian dibuat otomatis tiap hari pukul 23:55 (Laravel scheduler).
- ✅ PDF menampilkan kop, periode, ringkasan, tabel, dan blok tanda tangan.

### M9 — Audit & backup
- Semua perubahan data master, persetujuan, pencabutan, dan validasi tercatat (siapa, kapan, sebelum/sesudah).
- Backup database harian otomatis + tombol backup manual (super_admin).
- ✅ Restore dari backup terbukti berhasil dan didokumentasikan.

### M10 — Status Sistem & Diagnosa
- Halaman **"Status Sistem"** (role `admin_sipanda`, `super_admin`) dengan indikator hijau/kuning/merah dan kalimat awam: database sehat, backup terakhir berhasil (kapan), ruang disk, versi aplikasi, waktu server.
- Tombol **Buat Backup Sekarang** dan **Unduh Backup**, plus petunjuk memulihkan.
- Tombol **Kirim Diagnosa**: membuat berkas ZIP berisi log kesalahan dan info sistem **tanpa data pegawai, HP, atau password**, siap dikirim lewat WhatsApp/email.
- Peringatan otomatis di dashboard bila backup gagal > 24 jam atau disk hampir penuh.
- ✅ Kondisi gagal yang disimulasikan (backup dimatikan, disk hampir penuh) tampil merah dengan saran tindakan dalam Bahasa Indonesia sederhana.
- ✅ ZIP diagnosa sudah diperiksa dan terbukti tidak memuat data pribadi.

---

## 7. KEBUTUHAN NON-FUNGSIONAL

- **Performa:** respons scan < 1 detik; dashboard < 3 detik dengan 100 ribu baris log.
- **Konkurensi:** minimal 5 pengguna bersamaan (scan, dashboard, admin) tanpa galat `database is locked` (SQLite mode WAL + busy timeout); wajib diuji.
- **Kompatibilitas:** Windows 10/11 64-bit **[ASUMSI; verifikasi versi Windows minimum yang didukung build PHP pilihan]**; browser Chrome/Edge versi terbaru.
- **Ketersediaan:** bila internet putus, sistem **tetap jalan** di LAN.
- **Kegunaan:** semua layar utama dapat dipakai tanpa pelatihan > 15 menit; kontras tinggi; tombol besar di layar scan.
- **Tampilan mobile (M1-mobile):** di layar < 768 px sidebar diganti **bilah navigasi bawah** (maksimal 5 slot: 4 menu utama menurut role + "Lainnya" berupa panel dari bawah). Daftar menu dan hak aksesnya berasal dari **satu sumber** yang dipakai sidebar dan bilah bawah. Target sentuh ≥ 44 px, memperhitungkan safe-area, tabel dapat digulir atau berbentuk kartu. Layar scan tetap diutamakan untuk desktop dengan scanner USB; kamera ponsel tidak dipakai (HTTP di LAN bukan konteks aman). Wajib diverifikasi di peramban nyata pada viewport 360×640, 390×844, 768×1024, dan 1366×768.
- **Keamanan & privasi:** Bagian 3.4 dan guardrail Bagian 1.2.
- **Kemudahan perawatan:** struktur kode rapi, ada README, `.env.example`, seeder demo, dan komentar pada logika bisnis penting.
- **Skala:** ±100–300 pegawai, ±500 HP, ratusan scan per hari.

---

## 8. RISIKO & MITIGASI (dari proposal + tambahan PM)

| Risiko | Mitigasi |
|---|---|
| Scanner rusak/tidak terbaca | Fallback input manual; siapkan scanner cadangan |
| Data hilang/server mati | Backup harian otomatis, uji restore, pertimbangkan salinan di media lain |
| Salah catat (human error) | Validasi input, konfirmasi hasil scan, validasi harian Ka.KPLP |
| Dashboard lambat/tidak sinkron | Indeks DB, polling ringan, uji dengan data besar |
| QR dipalsukan/dicopy | Token bisa dicabut + pemeriksaan fisik + foto pegawai tampil di layar scan |
| Pegawai menolak | Sosialisasi, SOP jelas, tekankan tujuan administratif (bukan penyadapan) |
| Kebocoran data pribadi | Role ketat, data minimal, IMEI opsional, audit log, backup terenkripsi |
| Pemasangan gagal di PC klien (antivirus, versi Windows, hak akses, port bentrok) | Pemeriksa prasyarat `--cek`, pemasang offline, log berbahasa awam, uji di VM Windows 10/11, panduan SmartScreen/antivirus |
| Tidak ada pendampingan jarak jauh saat masalah | Pintasan "Perbaiki SIPANDA", "Kirim Diagnosa", Status Sistem, panduan bergambar, video pendek |

---

## 9. TAHAP PENGEMBANGAN (SPRINT)

> Estimasi (perkiraan PM, belum teruji): **±8–12 minggu** bila dikerjakan bertahap bersama agen pembuat (±1–1,5 minggu per sprint). Sprint 0 dan 7 bisa lebih lama karena pemasang harus diuji manual di Windows bersih. Urutan **tidak boleh dilompati**.

| Sprint | Fokus | Output utama |
|---|---|---|
| **0** | Fondasi + kerangka pemasang | Proyek Laravel jalan + **kerangka pemasang Windows lulus uji di Windows bersih** |
| **1** | Auth, role, layout | Login, role, layout dasar, seeder user demo |
| **2** | Data master pegawai | M2 selesai |
| **3** | Registrasi HP + QR | M3 selesai |
| **4** | Scan P2U + log + anomali | M4 + M5 selesai ← **inti produk** |
| **5** | Dashboard + validasi | M6 + M7 selesai |
| **6** | Backup + Status Sistem + audit + laporan | M9 + M10 selesai (M8 bila masuk scope) |
| **7** | Hardening, UAT, paket serah terima | Paket lengkap yang bisa dipasang sendiri oleh klien |

### Sprint 0 — Fondasi & kerangka pemasang
**Dikerjakan dalam dua tahap:** **0a** = tugas 1, 6, dan 7 (proyek, konfigurasi, dokumen `docs/`, git); **0b** = tugas 2, 4, 5, lalu 3 (pemasang, `--cek`, catatan teknis, Docker). **Berhenti dan lapor setelah 0a** agar PM bisa meninjau sebelum 0b.
**Tugas:**
1. Buat proyek Laravel 11 (SQLite WAL default, MySQL opsional lewat `.env`, kode netral database); semua konfigurasi lewat `.env`; zona waktu `Asia/Jakarta`, locale `id`; instal paket Bagian 3.1; struktur folder (`deploy/windows/`, `deploy/docker/`, `docs/`); `README.md`.
2. **Kerangka pemasang Windows (walking skeleton):** pemasang `.exe` offline yang memasang aplikasi kosong (halaman "SIPANDA berjalan" + login) sebagai Windows Service, mulai otomatis, membuka firewall, membuat pintasan. Tulis skrip build dan cara menjalankannya.
3. `docker-compose.yml` sebagai Jalur D (cadangan).
4. Mode `--cek` pada pemasang: **pemeriksa prasyarat** (versi Windows, 64-bit, hak admin, ruang disk, RAM, port, runtime) yang bisa dijalankan klien tanpa memasang dan menghasilkan laporan teks.
5. Catat keputusan teknis yang perlu diverifikasi beserta alasannya: versi Windows minimum yang didukung build PHP pilihan, kebutuhan Visual C++ Redistributable (dibundel offline), pilihan web server dan pembungkus layanan.
6. Siapkan `docs/` (Bagian 0A.3). `docs/BRIEF.md` sudah dibuat user (Bagian 0B), cukup verifikasi. **Buat** `docs/CONVENTIONS.md`, `docs/DECISIONS.md`, dan `docs/PROGRESS.md`. **Isi awalnya diturunkan dari brief ini, bukan dikarang:** `DECISIONS.md` = keputusan yang sudah ada di Bagian 2.4, 3.1, 9A.1–9A.2, dan 11.1 (beri nomor D-001 dst., tanggal, alasan, sumber bagian brief); `CONVENTIONS.md` = aturan di Bagian 0, 3.1, 4, dan 5 ditambah usulanmu untuk penamaan dan struktur folder (**minta persetujuan PM sebelum dianggap final**); `PROGRESS.md` = daftar sprint dari Bagian 9 dengan status Sprint 0 yang sedang berjalan. Tampilkan isi ketiganya dalam laporan akhir 0a.
7. **Git:** inisialisasi repositori; `.gitignore` yang mengecualikan `.env`, berkas database, backup, data, `vendor/`, `node_modules/`, dan hasil build; hubungkan ke remote **`https://github.com/Morfz/spion`** (GitHub private milik user; **jangan** menyimpan token atau kata sandi di repo atau di berkas konfigurasi, autentikasi dilakukan user lewat Git Credential Manager); commit awal; cabang `main` + satu cabang per sprint (`sprint-N`) + tag per versi rilis. **Dilarang meng-commit data asli, kredensial, atau `.env`.**

**Selesai jika:** (a) aplikasi kosong terpasang lewat `.exe` pada **Windows 10 dan 11 bersih tanpa internet** dan hidup lagi setelah restart; (b) `--cek` berjalan; (c) migrasi dan tes bawaan lulus; (d) Jalur D membuka halaman awal.
**Pembagian tugas:** Gemini menulis semua skrip dan menjelaskan cara build; **user menjalankan build dan uji di VM**, lalu melapor ke PM.

### Sprint 1 — Auth & role
**Tugas:** Breeze; enam role (Bagian 1.5); middleware per role; layout dengan sidebar menu dinamis; seeder 1 user per role; halaman profil + ganti password.
**Selesai jika:** AC M1 terpenuhi dan ada tes otomatis untuk hak akses.

### Sprint 1.1 — Perbaikan hasil tinjauan PM (wajib sebelum Sprint 2)
**Tugas:** (A) verifikasi dan laporkan: web server yang benar-benar dibundel (Caddy atau `artisan serve`), build PHP (ZTS atau NTS), kerahasiaan kata sandi admin di log pemasang, perilaku seeder di lingkungan production, dukungan login dengan username; (B) perbaiki: hapus fitur hapus-akun-sendiri, verifikasi email, dan lupa-kata-sandi lewat email; hapus rute `/register`; halaman Status Sistem dapat diakses `admin_sipanda` dan `super_admin`; tambahkan **Kelola Pengguna** (Bagian M1); pengecualian `.gitignore` untuk `database/templates/*.xlsx` dan `tests/Fixtures/**`; ubah status keputusan D-009 s.d. D-015 menjadi "Diusulkan" sampai PM menyetujui.
**Selesai jika:** semua tes lulus, laporan verifikasi lengkap, `docs/` diperbarui, dan laporan verifikasi bagian A diterima PM. Uji VM Windows bersih dilakukan user **setelah Sprint 1.2**.

### Sprint 1.2 — Web server produksi & penguatan pemasang (wajib sebelum Sprint 2)
**Keputusan PM (D-016):** ganti `artisan serve` (satu utas di Windows) dengan **Apache httpd 2.4 + mod_php** memakai PHP 8.3 ZTS yang sudah dibundel.
**Tugas:** bundel Apache (catat sumber, versi, SHA-256, dan periksa lisensi redistribusi); konfigurasi DocumentRoot `public/`, port dari `port.txt`, `mod_rewrite`, blokir akses di luar `public/`, log ke folder data; pasang sebagai Windows Service dengan mulai otomatis dan pemulihan otomatis; `php.ini` produksi; pastikan Task Scheduler `schedule:run` tiap menit dan backup harian terpasang; pensiunkan `sipanda-service.exe` bila tidak dipakai lagi; **kata sandi admin tidak boleh lewat argumen baris perintah** (berkas sementara ber-ACL ketat yang dihapus pada semua jalur); uji konkurensi (permintaan lambat tidak boleh menahan `/login` dan `/up`); pastikan log aktivitas tidak menyimpan kata sandi sementara maupun hash-nya.
**Selesai jika:** semua tes lulus, hasil ukur konkurensi dilaporkan, pemasang yang dijalankan dengan `/LOG` terbukti tidak memuat kata sandi, `DECISIONS.md` memuat D-016, dan paket bukti tinjauan dikirim ke PM.

### Sprint 1.3 — Penguatan runtime & rantai pasok pemasang (wajib sebelum Sprint 2)
**Tugas:** (A) investigasi dan laporan: versi Apache terbaru yang berpasangan dengan PHP yang dibundel (apakah perlu PHP 8.4 + build VS17), kutipan lisensi redistribusi Apache Lounge dan komponen bawaannya, akun layanan yang dipakai; (B) kerjakan: jalankan layanan dan tugas terjadwal dengan **akun berhak minimum yang sama** (bukan SYSTEM); verifikasi SHA-256 semua komponen vendor di skrip build + `docs/BUILD.md`; pengerasan `httpd.conf`; `php.ini` CLI konsisten; alur pembaruan yang aman terhadap `opcache.validate_timestamps=0`; ukur ulang konkurensi (median dan p95, tulis paralel ke SQLite); skrip `verifikasi-vm.ps1` untuk dijalankan user di VM.
**Selesai jika:** laporan A diterima PM, semua tes lulus, pembaruan 1.0.0 → 1.0.1 terbukti menjaga data, dan paket bukti dikirim ke PM. Setelah itu: tinjauan Opus 4.6 atas `deploy/windows/**`, lalu uji VM final oleh user.

### Sprint 2 — Master pegawai
**Tugas:** migrasi + model `employees`; CRUD Livewire; upload foto; import Excel + template unduhan; seeder 30 pegawai dummy.
**Selesai jika:** AC M2 terpenuhi.

### Sprint 3 — Registrasi HP + QR
**Tugas:** migrasi `phones`; form registrasi; alur approve/reject/revoke; generate token; cetak stiker QR (PDF); batas HP per pegawai di `settings`.
**Selesai jika:** AC M3 terpenuhi; QR hasil cetak bisa dipindai scanner.

### Sprint 4 — Scan P2U (PRIORITAS TERTINGGI)
**Tugas:** layar scan penuh; logika Bagian 5; suara & warna; 10 scan terakhir; fallback manual; migrasi `phone_logs`; halaman log + filter + ekspor; deteksi anomali (termasuk job harian `STILL_INSIDE`).
**Selesai jika:** AC M4 & M5 terpenuhi; **tes otomatis** mencakup seluruh cabang di Bagian 5.

### Sprint 5 — Dashboard & validasi
**Tugas:** kartu, grafik, tabel dashboard; polling; halaman validasi Ka.KPLP; penguncian log tervalidasi.
**Selesai jika:** AC M6 & M7 terpenuhi.

### Sprint 6 — Backup, Status Sistem, audit, laporan
**Urutan kerja (wajib):** (1) backup otomatis + restore + M10 Status Sistem, (2) audit log, (3) laporan M8 bila masuk scope (lihat Bagian 2.4).
**Tugas:** M9, M10, M8 (bila disepakati), halaman pengaturan (kop, batas HP), scheduler.
**Selesai jika:** AC M9 dan M10 terpenuhi (dan M8 bila masuk scope); restore terbukti berhasil pada Windows bersih.

### Sprint 7 — Hardening & paket serah terima
**Tugas:** tinjauan keamanan; uji beban dan konkurensi (SQLite WAL); perbaiki UX berdasarkan UAT; **sempurnakan pemasang** (pembaruan di tempat + rollback, pemulihan dari backup, uninstall yang aman bagi data, pintasan "Perbaiki SIPANDA" dan "Kirim Diagnosa"); seeder produksi (tanpa data dummy); panduan bergambar singkat dan naskah video pendek; `TROUBLESHOOTING`; draft BAST; semuanya sesuai Bagian 9A.
**Selesai jika:** semua AC terpenuhi, UAT lulus, dan **seluruh Acceptance Criteria Bagian 9A.10 terpenuhi (diuji user di VM Windows bersih)**.

**Skenario UAT minimal:** (1) daftar pegawai baru → daftar HP → setujui → cetak QR; (2) scan masuk, lalu scan keluar; (3) scan QR tak dikenal; (4) scan ganda; (5) HP tertinggal di dalam sampai tutup hari; (6) validasi harian oleh Ka.KPLP; (7) cetak laporan bulanan; (8) restore dari backup.

---

## 9A. PENGIRIMAN, INSTALASI & SERAH TERIMA

### 9A.1 Fakta dari pemilik proposal dan konsekuensinya

| Fakta | Konsekuensi untuk desain |
|---|---|
| Pengembang tidak bisa hadir di lokasi | Tidak ada pemasangan oleh developer |
| Akses jarak jauh ke PC Lapas tidak diizinkan (saat ini) | Dilarang mengandalkan AnyDesk/TeamViewer untuk memasang atau memperbaiki |
| Klien non-teknis; perawatan dilakukan/ditanggung pemilik proposal | Aplikasi harus memasang, memulihkan, dan mendiagnosis diri sendiri |
| Belum ada prototipe sebelumnya | Dibangun dari nol; data awal hanya dari Google Form/Sheet |
| OS PC server **Windows**; versi, 32/64-bit, RAM belum diketahui | Jalur I (Windows) menjadi jalur utama; versi sebenarnya dicek lewat `--cek`; Jalur D tetap cadangan |
| Anggaran jasa aplikasi Rp4 juta | Alat gratis/open source; jaga scope (Bagian 2.4) |
| Izin menyimpan data di luar Lapas belum ada | Hosting online bukan jalur utama |

> **Prinsip: memasang sendiri, memulihkan sendiri, mendiagnosis sendiri.**

### 9A.2 Jalur pengiriman

| Jalur | Status | Kapan dipakai |
|---|---|---|
| **I — Pemasang Windows offline** | **Utama** | Server Windows (dikonfirmasi pemilik proposal) |
| **D — Docker Compose** | Cadangan | Server ternyata Linux, atau ada staf yang paham Docker |
| **H — Hosting online** | **Tidak dikerjakan** | Hanya dengan instruksi tertulis PM setelah ada izin penyimpanan data online |

### 9A.3 Spesifikasi pemasang Windows (Jalur I)

- **Satu berkas:** `SIPANDA-Setup-vX.Y.Z.exe`, 64-bit, **berjalan sepenuhnya offline**. Semua komponen dibundel: aplikasi, PHP, web server, database SQLite, dan runtime yang dibutuhkan (mis. Visual C++ Redistributable bila build PHP memerlukannya; **verifikasi**).
- **Wizard maksimal 5 layar, Bahasa Indonesia:**
  1. Selamat datang + **pemeriksaan prasyarat otomatis** (versi Windows, 64-bit, hak administrator, ruang disk, port).
  2. Nama instansi + password admin awal (minimal 10 karakter, tampilkan kekuatan).
  3. Folder data (default `C:\SIPANDA-Data`) dan folder cadangan kedua (disarankan drive eksternal).
  4. Ringkasan lalu **Pasang**.
  5. Selesai: tampilkan **alamat akses**, lalu buka browser.
- **Layanan:** web server dan PHP berjalan sebagai **Windows Service**, mulai otomatis saat PC hidup, dan restart otomatis bila berhenti.
- **Port:** default 80; bila terpakai, otomatis pilih port lain (mis. 8080) dan tampilkan.
- **Firewall:** buat aturan masuk khusus profil jaringan Private/Domain untuk port tersebut.
- **Tugas terjadwal:** `schedule:run` tiap menit dan backup harian.
- **Pintasan desktop:** "Buka SIPANDA", "Layar Scan", "Perbaiki SIPANDA", "Kirim Diagnosa".
- **Berkas `ALAMAT-SIPANDA.txt`** di desktop: alamat untuk PC lain (`http://IP-SERVER:port`) dan cara memakainya.
- **Pembaruan:** menjalankan pemasang versi baru di atas yang lama → deteksi versi, **backup otomatis**, migrasi, data tidak tersentuh, **rollback otomatis** bila gagal.
- **Uninstall:** tidak menghapus data kecuali dipilih eksplisit.
- **Log pemasangan** di satu berkas (`C:\SIPANDA-Data\logs\install.log`) dengan pesan galat berbahasa awam dan kode galat.
- **Peringatan keamanan Windows:** pemasang tanpa tanda tangan digital dapat memicu SmartScreen atau antivirus. Sertakan panduan bergambar "Informasi lebih lanjut → Tetap jalankan" dan **checksum SHA-256**. (Sertifikat tanda tangan digital berbayar, tidak ada di anggaran.)

### 9A.4 Pemulihan & diagnosa tanpa developer

- **"Perbaiki SIPANDA":** memeriksa layanan, memulai ulang, memeriksa port, ruang disk, **integritas database** (`PRAGMA integrity_check`), dan backup terakhir; hasil hijau/merah dengan kalimat awam dan kode galat.
- **"Kirim Diagnosa":** ZIP berisi log dan info sistem **tanpa data pegawai/HP/password**, dinamai otomatis agar mudah dikirim lewat WhatsApp/email.
- **Backup:** harian otomatis ke folder data **dan** salinan ke folder kedua (drive eksternal bila terpasang); simpan 30 hari terakhir **[ASUMSI]**; data harus tetap utuh setelah listrik padam mendadak.
- **Pemulihan:** lewat pemasang (mode "Pulihkan dari backup") atau halaman admin, dengan panduan bergambar.

### 9A.5 Prasyarat dari pemilik proposal (checklist)

| Item | Status | Catatan |
|---|---|---|
| PC server Windows (diasumsikan 10/11 64-bit; versi sebenarnya belum diketahui) dengan hak administrator | Wajib | Dicek lewat `--cek` |
| RAM ≥ 4 GB dan ruang kosong ≥ 20 GB | Wajib | **[ASUMSI]**; verifikasi dengan `--cek` |
| Jaringan LAN antara PC server dan PC pos jaga | Wajib | |
| **IP tetap untuk server** (reservasi DHCP di router oleh bagian jaringan/TI Lapas) | Wajib | Tanpa ini alamat bisa berubah |
| Browser Chrome atau Edge di PC pos jaga | Wajib | |
| Scanner USB tipe keyboard | Wajib | Uji: scan di Notepad harus mengetik kode lalu Enter |
| Izin menjalankan pemasang `.exe` dan pengecualian antivirus bila perlu | Wajib | Cek kebijakan keamanan Lapas |
| 1–2 orang penghubung | Wajib | Tidak perlu ahli IT |
| Printer untuk mencetak QR | Wajib | **Belum ada di rincian biaya proposal** |
| UPS | Sangat disarankan | **Belum ada di rincian biaya** |
| Drive eksternal/flashdisk untuk backup | Sangat disarankan | **Belum ada di rincian biaya** |
| Sarana panggilan video/telepon untuk pendampingan | Disarankan | Tanpa kendali jarak jauh |
| Scanner dan jaringan cadangan | Disarankan | Disebut di tabel risiko proposal |

### 9A.6 Pembagian tugas

| Pihak | Tugas |
|---|---|
| **Gemini** | Menulis kode aplikasi, skrip pemasang (`.iss`/`.ps1`/`.bat`), konfigurasi layanan, tes otomatis, panduan, dan **cara build** |
| **User** | Menjalankan build, menguji di VM Windows 10 dan 11 yang bersih, melaporkan hasil ke PM |
| **PM (Claude)** | Review hasil, daftar uji, keputusan scope |
| **Pemilik proposal** | Menyiapkan prasyarat, menunjuk penghubung, memasang mengikuti panduan |

### 9A.7 Alur pengiriman & serah terima (tanpa kehadiran dan tanpa remote)

| # | Langkah | Hasil |
|---|---|---|
| 1 | **Rilis di GitHub Releases** (repo privat; penghubung Lapas diundang hanya-baca): pemasang, checksum, panduan, catatan rilis. Flashdisk atau Drive sebagai cadangan. | Klien mengunduh paket dan memverifikasi checksum |
| 2 | Klien menjalankan `--cek` dan mengirim hasilnya (teks/foto) | Kecocokan PC terkonfirmasi sebelum memasang |
| 3 | Penghubung memasang mengikuti panduan; pendampingan lewat telepon/video **bila diizinkan** | Aplikasi terpasang |
| 4 | Uji penerimaan: klien mengisi **checklist bergambar** (skenario UAT Bagian 9) dan mengirim hasilnya | Aplikasi diterima secara teknis |
| 5 | Admin Lapas mengimpor data pegawai dan HP (Excel hasil ekspor Google Form) | Data nyata masuk, **hanya di server Lapas** |
| 6 | Tanda tangan BAST | Serah terima resmi |

### 9A.8 Uji wajib sebelum rilis (dijalankan user di VM)

| Uji | Cara | Lulus jika |
|---|---|---|
| Pemasangan bersih | VM Windows 10 dan 11 baru, **tanpa internet** | Terpasang mengikuti panduan ≤ 30 menit |
| Restart | Matikan lalu nyalakan VM | Aplikasi hidup sendiri |
| Listrik padam | Matikan VM paksa saat ada aktivitas scan | Data utuh, aplikasi pulih |
| Antivirus | Windows Defender aktif | Terpasang; panduan peringatan sesuai kenyataan |
| Port bentrok | Pakai port 80 dengan program lain | Pemasang memilih port lain dan menampilkannya |
| Backup & restore | Backup, hapus data, pulihkan di VM bersih | Seluruh data kembali |
| Update & rollback | Pasang v1, lalu v2; simulasikan gagal | Data utuh; rollback berfungsi |
| Akses jaringan | VM kedua membuka alamat server | Halaman dan layar scan jalan |
| Konkurensi | 5 pengguna bersamaan | Tanpa galat `database is locked` |
| Paket bersih | Periksa isi paket | Tanpa data asli, password bawaan lemah, atau `.env` rahasia |

### 9A.9 Dokumen yang dihasilkan

`PANDUAN-INSTALASI` (bergambar, bahasa awam), `PANDUAN-PENGGUNA` per role, `PANDUAN-BACKUP-PULIHKAN`, `TROUBLESHOOTING` (gejala → tindakan), naskah video pendek, `CHANGELOG`, draft BAST, dan daftar akun yang diserahkan.

### 9A.10 Acceptance Criteria pengiriman

- ✅ Seluruh uji pada 9A.8 lulus dan dilaporkan user.
- ✅ Seseorang non-teknis dapat memasang hanya dengan panduan bergambar.
- ✅ Aplikasi tetap berjalan tanpa internet.
- ✅ Tombol "Perbaiki SIPANDA" dan "Kirim Diagnosa" bekerja; ZIP diagnosa tidak memuat data pribadi.
- ✅ Paket tidak memuat data asli maupun kredensial bawaan.

### 9A.11 Perawatan & kesepakatan (bukan tugas Gemini)

Pemilik proposal menyatakan perawatan menjadi tanggung jawabnya. **Perlu disepakati tertulis** antara user dan pemilik proposal: arti "perawatan" (biaya ke developer atau dikerjakan sendiri), bentuk dukungan (WhatsApp/telepon dan jam layanan), masa garansi perbaikan bug, kepemilikan kode dan lisensi, serta siapa yang memegang dan mengganti kredensial `super_admin`. Rekomendasi PM: tanpa kesepakatan, developer tidak berkewajiban melakukan perawatan setelah serah terima.

### 9A.12 Distribusi lewat GitHub Releases (keputusan pemilik produk)

**Prinsip:** Lapas menerima aplikasi dengan **mengunduh pemasang dari halaman Releases GitHub lalu memasangnya**. GitHub bukan tempat menjalankan aplikasi; hanya tempat mengunduh pemasang yang sudah jadi.

| Hal | Ketentuan |
|---|---|
| Repositori | **Privat**. Penghubung Lapas diundang sebagai collaborator **Read**. Repo publik hanya dengan persetujuan tertulis pemilik produk dan klien, karena pemasang memuat kode PHP apa adanya. |
| Aset tiap rilis | `SIPANDA-Setup-vX.Y.Z.exe`, `SIPANDA-Setup-vX.Y.Z.exe.sha256`, `PANDUAN-INSTALASI.pdf`, `PANDUAN-PENGGUNA-*.pdf`, `CATATAN-RILIS.md` |
| Sumber pemasang | Dibangun dari commit **bertag** `vX.Y.Z` dengan working tree bersih. Versi dan hash commit tertulis di berkas `VERSION` dan halaman "Tentang". |
| Bersih | Tidak ada `.env`, token, kata sandi, data pegawai asli, atau berkas database di repo maupun di paket. Wajib dipindai (termasuk riwayat git) sebelum repo dibagikan. |
| Pembaruan | Tag dan rilis baru; Lapas mengunduh dan menjalankan pemasang di atas versi lama (pembaruan di tempat, dengan backup otomatis dan rollback). |
| Skrip | `deploy/windows/release.ps1` menyiapkan folder `dist/vX.Y.Z/`, menghitung SHA-256, membuat catatan rilis, dan mencetak langkah unggah. **Tidak mengunggah atau push sendiri.** |
| Jalur cadangan | Flashdisk atau Drive bila `github.com` tidak dapat dibuka dari jaringan Lapas atau penghubung tidak bisa memakai akun GitHub |
| Peringatan Windows | Berkas unduhan memicu SmartScreen dan peringatan peramban. `PANDUAN-INSTALASI` dimulai dengan langkah unduh, verifikasi checksum (`Get-FileHash`), dan cara melanjutkan. |

> **Penting untuk kesepakatan:** pemasang memuat kode aplikasi dalam bentuk yang dapat dibaca. Siapa pun yang memegang pemasang praktis memegang kodenya. Kepemilikan, lisensi, dan hak distribusi harus disepakati tertulis.

#### Jalur B: Git / ZIP dari branch `release` (cadangan bila pemasang `.exe` gagal)

| Hal | Ketentuan |
|---|---|
| Kapan dipakai | Hanya bila uji pemasang `.exe` gagal karena **diblokir atau dihapus** (SmartScreen, antivirus) atau pemasang tidak bisa dijalankan. Kegagalan yang berasal dari konfigurasi layanan atau kode **bukan** alasan beralih. |
| Isi branch `release` | Hanya artefak siap jalan: aplikasi dengan `vendor/` (`--no-dev`), `public/build`, PHP, Apache, konfigurasi, dan skrip `pasang.bat`, `perbarui.bat`, `hapus.bat`, `cek.bat`. **Tanpa** `.env`, token, data, atau berkas database. Branch dibuat otomatis oleh skrip (orphan), bukan disunting tangan. |
| Cara memasang | Git: `git clone --depth 1 --branch release <repo> C:\SIPANDA`, atau tanpa Git: **Download ZIP** branch `release` lalu ekstrak. Lalu klik kanan `pasang.bat` dan **Run as administrator**. |
| Pembaruan | Git: `perbarui.bat` menjalankan `git fetch --depth 1` dan `git reset --hard origin/release`, lalu pembaruan di tempat (backup otomatis, migrasi, rollback). ZIP: unduh ZIP baru dan jalankan `perbarui.bat`. |
| Data | Selalu di luar folder aplikasi (`C:\SIPANDA-Data`) agar `git reset` tidak menyentuhnya |
| Satu sumber logika | Seluruh logika pasang, perbarui, dan hapus berada di skrip PowerShell (`deploy/windows/lib`) yang dipakai **bersama** oleh pemasang `.exe` dan `pasang.bat` |
| Catatan | Git untuk Windows adalah pemasang tersendiri dan butuh internet. Bila penghubung tidak nyaman dengan Git, pakai Download ZIP. Kredensial Git yang tersimpan di server harus dihapus setelah selesai. Redistribusi biner Apache dan PHP di repo mengikuti hasil pemeriksaan lisensi. |

---

---

## 10. DEFINITION OF DONE (berlaku untuk setiap sprint)

- [ ] Semua Acceptance Criteria sprint terpenuhi
- [ ] Tes otomatis ditulis dan lulus
- [ ] Tidak ada error di log saat alur utama dijalankan
- [ ] Validasi input dan pengecekan hak akses ada di semua endpoint baru
- [ ] README/dokumentasi diperbarui
- [ ] `docs/DECISIONS.md` dan `docs/PROGRESS.md` diperbarui; perubahan di-commit ke git
- [ ] Tidak ada path, URL, atau kredensial yang di-hardcode; semua lewat `.env`
- [ ] Pemasang Windows (Jalur I) dibangun ulang dan fitur baru terbukti berjalan di Windows bersih tanpa internet (dilaporkan user)
- [ ] Laporan akhir sprint sesuai Aturan #6 (Bagian 0)

---

## 11. PERTANYAAN TERBUKA

### 11.1 Sudah dijawab pemilik proposal

| Pertanyaan | Jawaban | Dampak |
|---|---|---|
| Apakah sudah ada prototipe aplikasi? | **Belum ada** | Dibangun dari nol |
| Sistem operasi PC server? | **Windows** (versi, 32/64-bit, RAM belum diketahui) | Jalur I dikonfirmasi sebagai jalur utama; versi dicek lewat `--cek` |
| Akses jarak jauh ke server diizinkan? | **Untuk saat ini tidak** | Pemasangan mandiri, pemulihan dan diagnosa mandiri (Bagian 9A) |
| Siapa yang merawat setelah serah terima? | **Pemilik proposal** | Aplikasi nyaris tanpa perawatan; kesepakatan tertulis (9A.11) |
| OS laptop pengembang? | **Windows** | Inno Setup dan VM Windows bisa dipakai langsung |
| Repositori kode? | **GitHub milik user** | Repo private; lihat Sprint 0 tugas 7 |
| Batas biaya? | **Masih bisa bertambah** | Fitur P2/P3 dan permintaan baru = permintaan perubahan berbiaya (Bagian 2.4) |

### 11.2 Masih terbuka

1. **Penitipan HP:** dititipkan di loker atau dibawa masuk dengan izin? *Jika ada loker, tambahkan `locker_no` pada log.* → **[ASUMSI: tanpa nomor loker]**
2. **Registrasi:** diinput admin saja atau pegawai mengajukan sendiri? → **[ASUMSI: admin saja di MVP]**
3. **Jumlah pos scan:** hanya P2U? → **[ASUMSI: hanya P2U]**
4. **Batas HP per pegawai:** sesuai kebijakan Lapas → **[ASUMSI: 2]**
5. **IMEI:** dicatat atau tidak? → **[ASUMSI: opsional]**
6. **Model scanner dan printer:** → **[ASUMSI: scanner USB tipe keyboard, printer A4 biasa]**
7. **Versi Windows server, 32/64-bit, RAM, disk:** diketahui lewat pemeriksa `--cek`, atau lewat tangkapan layar Settings → System → About dari pemilik proposal.
8. **Izin menjalankan pemasang `.exe`** dan kebijakan antivirus/keamanan jaringan Lapas.
9. **Pendampingan lewat telepon/video** (tanpa kendali jarak jauh): diizinkan atau tidak?
10. **Penghubung dan bagian jaringan/TI Lapas** untuk mengatur IP tetap.
11. **Printer, UPS, drive eksternal:** belum ada di rincian biaya proposal; siapa yang menyediakan?
12. **Format Google Form/Sheet data HP:** minta contoh ekspor (dengan data anonim) agar impor sesuai kolomnya.
13. **Arti "perawatan oleh pemilik proposal":** biaya ke developer atau dikerjakan sendiri? (lihat 9A.11)
14. **Izin menyimpan data di server online:** hanya relevan bila Jalur H kelak dipertimbangkan.

---

## 12. PROMPT PEMBUKA (kirim ke Gemini setelah menempel dokumen ini)

```
Kamu adalah Lead Developer proyek SIPANDA. Baca seluruh dokumen di atas dengan teliti.
Konfirmasi pemahamanmu dalam maksimal 10 baris: (1) apa itu SIPANDA, (2) apa yang BUKAN SIPANDA,
(3) stack yang dipakai, (4) alur scan inti. Lalu ajukan maksimal 3 pertanyaan klarifikasi jika ada.
Setelah itu tunggu instruksi "Kerjakan Sprint N". Jangan menulis kode sebelum diminta.
```

**Prompt per sprint (ganti N):**

```
Baca dulu docs/BRIEF.md, docs/CONVENTIONS.md, docs/DECISIONS.md, dan docs/PROGRESS.md (jika sudah ada).
Kerjakan Sprint N sesuai dokumen. Patuhi Aturan Kerja Bagian 0 dan Definition of Done Bagian 10.
Di akhir sprint, perbarui DECISIONS.md dan PROGRESS.md.
Jangan mengerjakan sprint lain. Tampilkan kode lengkap per file dengan path, lalu laporan akhir
sprint (file berubah, cara menjalankan, cara menguji, checklist Acceptance Criteria, sisa masalah).
```
