# Panduan Penanganan Masalah Mandiri (TROUBLESHOOTING.md)
### Sistem Informasi Pengawasan dan Administrasi Perangkat Pegawai
**Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin**

Panduan ini disusun menggunakan bahasa awam dan kode galat terstruktur agar staf pengelola sistem di Lapas Narkotika Banjarmasin dapat mengidentifikasi, mendiagnosis, dan menyelesaikan kendala teknis secara mandiri tanpa memerlukan bantuan jarak jauh dari pengembang (*remote developer*).

---

## 1. Matriks Diagnostik Cepat (Gejala → Tindakan)

| Kode Galat | Gejala / Pesan Kesalahan | Akar Masalah | Tindakan Penyelesaian Mandiri |
|---|---|---|---|
| **ERR_SVC_START** | Halaman SIPANDA tidak bisa dibuka (*This site can’t be reached* / *Koneksi ditolak*) di PC server maupun Pos Jaga. | Layanan Windows Service `SIPANDA-Web` terhenti atau gagal menyala. | 1. Klik dua kali pintasan **"Perbaiki SIPANDA"** di Desktop.<br>2. Skrip akan otomatis memulai ulang layanan.<br>3. Atau buka `services.msc`, cari layanan **SIPANDA-Web**, klik kanan lalu pilih **Start**. |
| **ERR_PORT_CONFLICT** | Pemasang atau layanan web gagal mengikat Port 80. | Port 80 sedang dipakai oleh aplikasi lain (misal: IIS Web Server, Skype, atau layanan Windows lain). | 1. Pemasang otomatis mengalihkan port ke **8080**.<br>2. Akses aplikasi menggunakan format port: `http://localhost:8080` atau `http://IP-SERVER:8080`.<br>3. Buka berkas `ALAMAT-SIPANDA.txt` di Desktop untuk melihat port aktif. |
| **ERR_DB_LOCKED** | Muncul pesan galat *Database is locked* atau *Busy timeout* di antarmuka web. | Berkas `-wal` atau `-shm` tertahan akibat komputer mati paksa saat proses penulisan. | 1. Tutup semua jendela browser yang sedang membuka SIPANDA.<br>2. Jalankan pintasan **"Perbaiki SIPANDA"** di Desktop.<br>3. Skrip akan memicu *WAL Checkpoint* dan memverifikasi integritas basis data. |
| **ERR_SCANNER_USB** | Scanner barcode berbunyi saat memindai stiker QR, tetapi tidak ada respon di Layar Scan P2U. | 1. Kursor tidak berada pada kotak pemindaian (*lost focus*).<br>2. Scanner USB dalam mode serial alih-alih mode keyboard (HID). | 1. Klik area kosong di layar scan atau tekan tombol **F5** untuk memuat ulang; sistem akan otomatis memfokuskan kembali kursor.<br>2. Buka program **Notepad**, lalu scan stiker QR. Jika kode token muncul dan kursor turun ke baris baru (*Enter*), scanner normal.<br>3. Jika tidak muncul teks, periksa sambungan kabel USB scanner. |
| **ERR_UNKNOWN_QR** | Kartu layar scan menyala merah dengan pesan *"QR Code Tidak Dikenal!"*. | Stiker QR palsu, belum didaftarkan di sistem, atau salah memindai barcode inventaris lain. | 1. Periksa kode token yang terbaca di layar.<br>2. Buka menu **Registrasi HP** (`/phones`) untuk memastikan perangkat telah disetujui (*Approved*).<br>3. Jika stiker terkelupas atau kotor, gunakan tombol **"Pencarian Manual (F2)"**. |
| **ERR_DOUBLE_SCAN** | Kartu layar scan menyala merah dengan pesan *"Scan Ganda Terdeteksi (< 10 detik)!"*. | Petugas atau scanner membaca stiker QR dua kali berturut-turut dalam jeda sangat singkat. | Tidak perlu tindakan khusus. Sistem sengaja menolak pemindaian ganda demi mencegah kekacauan status IN/OUT. Cukup tunggu minimal 10 detik sebelum memindai kembali. |
| **ERR_LAN_ACCESS** | PC Pos Jaga tidak bisa membuka alamat IP Server, padahal di server bisa dibuka normal. | 1. Kabel LAN terlepas atau berbeda segmen jaringan.<br>2. Windows Firewall di PC server memblokir koneksi masuk. | 1. Pastikan kedua PC terhubung ke switch LAN yang sama.<br>2. Buka Command Prompt di PC Pos Jaga, ketik: `ping IP-SERVER`.<br>3. Di PC server, periksa Windows Defender Firewall: pastikan aturan *SIPANDA Web Service* aktif pada profil Private/Domain. |
| **ERR_AUTH_FORGOT** | Administrator lupa kata sandi akun `super_admin`. | Tidak bisa masuk ke akun administrator. | 1. Di PC server, buka PowerShell sebagai Administrator di folder `C:\SIPANDA`.<br>2. Jalankan perintah:<br>`.\php\php.exe artisan sipanda:init-admin --password="SandiBaruAnda123!"`<br>3. Kata sandi akan segera diperbarui. |

---

## 2. Menggunakan Pintasan Mandiri "Perbaiki SIPANDA"

Pintasan **Perbaiki SIPANDA** (`perbaiki-sipanda.bat`) yang berada di Desktop PC server adalah dokter otomatis (*self-heal tool*) untuk aplikasi SIPANDA:

```powershell
================================================================================
                PINTASAN PERBAIKI SISTEM SIPANDA MANDIRI                        
              Lembaga Pemasyarakatan Narkotika Kelas IIA Banjarmasin                 
================================================================================

1. Memeriksa Folder Data (C:\SIPANDA-Data)... [SEHAT]
2. Memeriksa Layanan SIPANDA (SIPANDA-Web)... [BERJALAN NORMAL]
3. Memeriksa Integritas Database SQLite... [DATABASE UTUH & SEHAT]
4. Memeriksa Ketersediaan Port Web (80)... [PORT MERESPON DENGAN BAIK]
5. Memeriksa Kapasitas Ruang Disk C:\... [RUANG BEBAS: 24.5 GB - SEHAT]

================================================================================
HASIL: SISTEM SIPANDA BEROPERASI NORMAL DAN SIAP DIGUNAKAN.
================================================================================
```

Jika ditemukan kendala:
* Jika layanan mati → Otomatis dihidupkan kembali.
* Jika database korup → Muncul kode peringatan `ERR_DB_INTEGRITY`.
* Jika ruang disk < 5 GB → Muncul peringatan pembersihan berkas cadangan lama.

---

## 3. Mengirimkan Berkas Diagnosa Teknis ("Kirim Diagnosa")

Jika Anda menghadapi kendala yang tidak tercantum pada tabel di atas dan memerlukan konsultasi dengan pihak pengembang:

1. Di Desktop PC server, klik dua kali pintasan **"Kirim Diagnosa SIPANDA"** (`kirim-diagnosa.bat`).
2. Skrip akan mengumpulkan informasi teknis dalam waktu 3 detik:
   - Informasi spesifikasi Windows, RAM, dan status layanan.
   - Catatan galat instalasi (`install.log`).
   - 500 baris terakhir dari catatan galat aplikasi (`laravel.log`).
   - Catatan galat web server Apache.
3. Berkas arsip bernama `SIPANDA-Diagnosa-YYYYMMDD-HHMM.zip` akan otomatis diletakkan di **Desktop** Anda.

> [!CAUTION]
> **Kepatuhan Privasi Data Pegawai (UU PDP No. 27/2022):**
> Berkas ZIP diagnosa ini **100% aman dan bebas dari data pribadi pegawai**. Berkas ini **TIDAK PERNAH** menyertakan basis data SQLite, nama pegawai, NIP, nomor telepon, foto, rekaman log pemindaian, maupun kata sandi pengguna. Berkas ini murni memuat kode galat teknis mesin aplikasi.

4. Kirimkan berkas ZIP tersebut melalui WhatsApp atau email resmi kepada tim pendamping teknis.
