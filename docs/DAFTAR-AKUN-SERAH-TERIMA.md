# Formulir Daftar Akun Pengguna yang Diserahterimakan
### Sistem Pengawasan Internal Handphone Pegawai (SPION)
**Lembaga Pemasyarakatan Narkotika Kelas IIA Cirebon**

---

> [!WARNING]
> **DOKUMEN RAHASIA KEDINASAN**
> Dokumen ini memuat daftar akun awal (*default credential*) sistem SPION. Setelah penandatanganan Berita Acara Serah Terima (BAST), **seluruh pengguna WAJIB segera mengganti kata sandi** melalui menu *Profil Saya* (`/profile`) demi menjaga keamanan akses fisik dan administratif sistem Lapas.

---

## 1. Daftar Akun Fungsional Sistem SPION

| No | Peran / Jabatan Sistem | Username | Email Login | Hak Akses Utama | Keterangan Serah Terima |
|:---:|---|---|---|---|---|
| 1 | **Super Administrator (IT)** | `admin` | `admin@spion.local` | Akses penuh seluruh sistem, kelola pengguna, audit log, status sistem, pengaturan instansi. | Dibuat saat instalasi server melalui wizard installer. |
| 2 | **Admin SPION (Kepegawaian)** | `adminspion` | `adminspion@spion.local` | Master pegawai, pendaftaran & persetujuan handphone, pencetakan stiker QR (satuan & massal). | Akun operasional staf Bagian Kepegawaian / Tata Usaha. |
| 3 | **Petugas Pos P2U** | `p2u` | `p2u@spion.local` | Layar scan P2U (`/scan`), pemindaian barcode USB, tombol pencarian manual (F2), pemantauan log. | Akun bersama operasional Regu Pengamanan di Pos P2U. |
| 4 | **Validator (Ka.KPLP)** | `kplp` | `kplp@spion.local` | Validasi harian berita acara rekapitulasi, penguncian log scan, penanganan kasus anomali terbuka. | Akun dinas Kepala Kesatuan Pengamanan Lapas (Ka.KPLP). |
| 5 | **Pimpinan (Kalapas)** | `kalapas` | `kalapas@spion.local` | Dashboard monitoring eksekutif, analisis tren grafik 30 hari, jam tersibuk, unduh laporan resmi M8. | Akun dinas Kepala Lembaga Pemasyarakatan. |

---

## 2. Prosedur Wajib Penggantian Kata Sandi Perdana

Setiap pejabat atau petugas penerima akun wajib melakukan langkah-langkah berikut:
1. Buka peramban di komputer kerja masing-masing dan akses alamat SPION: `http://IP-SERVER/login`.
2. Masukkan **Username** dan **Kata Sandi Awal** yang diserahkan.
3. Klik menu **"Profil Saya"** pada sidebar sebelah kiri (atau klik nama akun di pojok kanan atas).
4. Pada panel **Perbarui Kata Sandi**:
   - Masukkan kata sandi saat ini.
   - Masukkan kata sandi baru (minimal 8 karakter, disarankan kombinasi huruf besar, huruf kecil, angka, dan simbol).
   - Masukkan ulang kata sandi baru untuk konfirmasi.
5. Klik tombol **"Simpan Perubahan Kata Sandi"**.
6. Sistem akan otomatis memperbarui hash kata sandi menggunakan algoritma *Bcrypt* yang aman dan mencatat stempel waktu pergantian kata sandi ke dalam *Audit Trail*.

---

## 3. Tanda Terima Kredensial

Daftar akun di atas telah diserahterimakan dalam keadaan aktif, teruji, dan siap digunakan untuk dinas operasional:

<br>

| **Diserahkan Oleh:**<br>Tim Pengembang Aplikasi SPION | **Diterima Oleh:**<br>Pengelola Sistem / Admin Lapas Narkotika Cirebon |
| :---: | :---: |
| <br><br><br>**( .................................................... )** | <br><br><br>**( .................................................... )**<br>NIP. .................................................... |
