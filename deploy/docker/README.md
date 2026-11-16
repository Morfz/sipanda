# Panduan Deployment Jalur D: Docker Compose (Cadangan)

Jalur D disediakan sebagai **jalur cadangan** apabila PC server yang disediakan di Lapas Narkotika Kelas IIA Banjarmasin berbasis Linux atau staf instansi menghendaki deployment berbasis container Docker.

---

## 🚀 Cara Menjalankan

### 1. Prasyarat
- Docker Engine 20.10+
- Docker Compose v2+

### 2. Memulai Layanan
Jalankan perintah berikut dari folder root proyek:

```bash
# Menjalankan di latar belakang (detached mode)
docker compose -f deploy/docker/docker-compose.yml up -d --build
```

Container akan otomatis:
1. Menyiapkan berkas lingkungan `.env` jika belum ada.
2. Membuat berkas basis data SQLite dan mengaktifkan mode WAL.
3. Menghasilkan Application Key (`APP_KEY`).
4. Menjalankan migrasi database seluruh tabel sistem.
5. Menjalankan server aplikasi di port 80 (atau port yang disetel di `.env`).

### 3. Memeriksa Status Layanan
```bash
docker compose -f deploy/docker/docker-compose.yml ps
docker compose -f deploy/docker/docker-compose.yml logs -f
```

### 4. Menghentikan Layanan
```bash
docker compose -f deploy/docker/docker-compose.yml down
```

> **Catatan Penyimpanan Data:** Seluruh database SQLite dan arsip pencadangan disimpan di dalam Docker Named Volumes (`sipanda-sqlite-data` dan `sipanda-storage-data`) sehingga data tetap aman dan tidak hilang saat container diperbarui atau di-restart.
