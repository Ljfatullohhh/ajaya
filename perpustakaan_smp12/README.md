# Sistem Informasi Perpustakaan SMP Negeri 12 Way Khilau

Aplikasi pengelolaan perpustakaan berbasis web yang dibuat menggunakan PHP Native, MySQL/MariaDB, Bootstrap, JavaScript, dan Chart.js.

## Fitur

- Login dan hak akses Admin/Petugas serta Guru.
- Katalog buku publik yang dapat diakses tanpa login.
- Pengelolaan kategori, rak, buku, dan data peminjam.
- Pencatatan peminjaman satu atau beberapa buku.
- Pengembalian sebagian maupun seluruh buku dengan kondisi Baik, Rusak, atau Hilang.
- Pencatatan penemuan kembali buku yang sebelumnya dilaporkan hilang.
- Monitoring stok dan keterlambatan pengembalian.
- Dashboard, statistik, laporan, ekspor CSV, dan cetak/Save as PDF.

## Persyaratan

- Windows dengan XAMPP (Apache dan MySQL/MariaDB).
- PHP 8.x dengan ekstensi PDO MySQL aktif.
- Browser modern.
- Koneksi internet untuk pustaka antarmuka yang dimuat melalui CDN.

## Instalasi lokal (XAMPP)

1. Unduh atau clone repository ini.
2. Letakkan folder proyek sebagai `C:\xampp\htdocs\perpustakaan_smp12`.
3. Jalankan Apache dan MySQL dari XAMPP Control Panel.
4. Buka phpMyAdmin (`http://localhost/phpmyadmin`).
5. Buat database bernama `perpustakaan_smp12`, atau import `database.sql` yang membuat database tersebut.
6. Jika database dibuat manual, pilih database `perpustakaan_smp12`, lalu import `database.sql`.
7. Buka `config/database.php` dan sesuaikan host, nama database, username, serta password MySQL lokal.
8. Buka `http://localhost/perpustakaan_smp12/`.

### Akun demo

| Peran | Username | Password |
|---|---|---|
| Admin/Petugas | `admin` | `admin123` |
| Guru | `guru` | `guru123` |

Akun tersebut hanya untuk instalasi dan pengujian lokal. Ganti password sebelum aplikasi digunakan dalam lingkungan nyata.

## Database dan migrasi fitur buku hilang ditemukan kembali

- `database.sql` adalah skema awal untuk instalasi database baru. **Script ini menghapus dan membuat ulang tabel dengan nama yang sama.** Jangan jalankan pada database yang sudah berisi data penting karena data pada tabel tersebut dapat terhapus.
- `database_tahap7_penemuan.sql` adalah migrasi tambahan untuk menambahkan tabel `penemuan_buku`. Jalankan sekali pada database proyek yang sudah ada apabila tabel tersebut belum tersedia.
- Untuk instalasi baru, import `database.sql` terlebih dahulu, kemudian import `database_tahap7_penemuan.sql` pada database `perpustakaan_smp12`.
- Jangan mengimpor ulang `database.sql` saat aplikasi sudah berisi data.

## Konfigurasi

- Konfigurasi koneksi database: `config/database.php`.
- Nama aplikasi, URL dasar, dan zona waktu: `config/app.php`.
- Jika nama folder proyek diubah, sesuaikan `BASE_URL` pada `config/app.php`.
- Foto sampul buku yang diunggah disimpan pada `uploads/buku/`. Folder ini disertakan tanpa foto data pengguna.

## Struktur direktori utama

```text
perpustakaan_smp12/
├── admin/                  # Modul administrasi
├── assets/                 # CSS dan JavaScript
├── config/                 # Konfigurasi aplikasi dan database
├── guru/                   # Dashboard dan riwayat Guru
├── includes/               # Komponen dan fungsi bersama
├── uploads/buku/           # Lokasi foto sampul yang diunggah
├── database.sql            # Skema awal database
├── database_tahap7_penemuan.sql
├── detail_buku.php         # Detail buku publik
├── index.php               # Katalog publik
├── login.php
└── logout.php
```

## Catatan keamanan

- Jangan commit data peminjam asli, backup database produksi, password, token, atau file konfigurasi rahasia.
- Periksa isi folder `uploads/` sebelum setiap commit; jangan unggah dokumen/foto pribadi.
- Jangan gunakan akun demo pada server publik.
- Repository ini berisi source code untuk pengembangan dan demonstrasi. Deployment ke hosting publik memerlukan konfigurasi keamanan, database, HTTPS, dan pengaturan server tersendiri.

## Status proyek

Tahap pengembangan fitur sampai Tahap 8 telah diselesaikan. Pengujian akhir Tahap 9 sedang dilakukan secara bertahap.
