# SIPANDA — Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin
<!-- TODO-KEPANJANGAN: Tambahkan kepanjangan resmi SIPANDA setelah ditentukan klien -->

**SIPANDA** (sebelumnya dikembangkan dengan nama kode SPION) adalah aplikasi web pencatatan dan pengawasan administratif keluar-masuk handphone pribadi milik **pegawai** di Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin. Sistem ini menggunakan teknologi barcode/QR Code yang dipindai di Pos Pintu Utama (P2U) untuk mencatat kejadian secara real-time pada jaringan lokal (LAN) instansi.

---

## ⚠️ Batasan & Prinsip Privasi (Yang BUKAN SIPANDA)

Untuk menghindari kesalahpahaman dan mematuhi **UU PDP No. 27 Tahun 2022**:
- **BUKAN spyware/penyadapan:** Tidak membaca pesan, riwayat panggilan, atau galeri HP.
- **BUKAN MDM:** Tidak ada perangkat lunak yang diinstal ke dalam HP pribadi pegawai.
- **BUKAN pelacak lokasi:** Tidak menggunakan GPS atau pelacakan posisi fisik.
- **BUKAN pengawas warga binaan:** Khusus untuk administrasi HP dinas/pribadi pegawai yang diizinkan masuk lingkungan Lapas.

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
| **Pengujian Otomatis** | Pest 3 / PHPUnit 11 |
| **Distribusi & Deploy** | **Jalur I (Utama):** Installer Windows offline (.exe via Inno Setup + Windows Service)<br>**Jalur D (Cadangan):** Docker Compose |

---

## 📂 Struktur Folder Utama

```text
sipanda/
├── app/                  # Controller, Livewire Components, Enums, Models, Services
├── config/               # Konfigurasi aplikasi, database WAL, permission, activitylog
├── database/             # Migrasi netral DB, seeders, factories, SQLite storage
├── deploy/
│   ├── docker/           # Konfigurasi Docker Compose (Jalur D Cadangan)
│   └── windows/          # Skrip installer Inno Setup, helper service Windows (Jalur I Utama)
├── docs/                 # Dokumen Memori & Sumber Kebenaran Proyek
│   ├── BRIEF.md          # Project Brief resmi dari Project Manager
│   ├── CONVENTIONS.md    # Standar kode, penamaan, struktur, dan aturan bisnis
│   ├── DECISIONS.md      # Catatan keputusan arsitektur (ADR)
│   └── PROGRESS.md       # Status pengerjaan sprint & checklist kriteria penerimaan
├── resources/            # Views Blade & stylesheet Tailwind
├── routes/               # Web routes & jadwal scheduler
└── tests/                # Feature & Unit tests (Pest / PHPUnit)
```

---

## 🚀 Memulai Pengembangan Lokal

### 1. Prasyarat Sistem
- PHP 8.3 (dengan ekstensi: `pdo_sqlite`, `sqlite3`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `zip`)
- Composer 2.x
- Node.js 20+ & npm

### 2. Langkah Instalasi

```bash
# 1. Clone repositori
git clone https://github.com/Morfz/sipanda.git
cd sipanda

# 2. Salin konfigurasi lingkungan
cp .env.example .env

# 3. Pasang dependensi PHP & JavaScript
composer install
npm install

# 4. Generate Application Key
php artisan key:generate

# 5. Jalankan migrasi database SQLite
php artisan migrate

# 6. Kompilasi aset frontend
npm run build

# 7. Jalankan server lokal
php artisan serve
```

Aplikasi dapat diakses melalui peramban di `http://localhost:8000`.

---

## 🧪 Menjalankan Pengujian Otomatis

Untuk menjalankan seluruh rangkaian pengujian fitur dan unit:

```bash
# Menggunakan Pest
./vendor/bin/pest

# Atau melalui runner Artisan
php artisan test
```

---

## 📑 Dokumentasi & Referensi

- Seluruh acuan arsitektur wajib mengacu pada [docs/BRIEF.md](file:///docs/BRIEF.md).
- Konvensi penamaan dan kaidah mutabilitas data mengacu pada [docs/CONVENTIONS.md](file:///docs/CONVENTIONS.md).
- Log keputusan tercatat di [docs/DECISIONS.md](file:///docs/DECISIONS.md).
- Pelacak kemajuan sprint berada di [docs/PROGRESS.md](file:///docs/PROGRESS.md).
