# Perpustakaan Sederhana

Aplikasi web untuk mengelola data buku, anggota, serta peminjaman dan pengembalian di perpustakaan.
Dibuat untuk tugas proyek mata kuliah Pemrograman Web Dasar (HTML5, CSS3 native, PHP native, MySQL).

**Pembuat:** Ridho Surya Protano, NIM 2511102441161

## Fitur

- Register, login, dan logout dengan `$_SESSION`, `password_hash()`, dan `password_verify()`
- CRUD tabel `kategori`, `buku`, `anggota`, dan `peminjaman` (buku berelasi ke kategori; peminjaman berelasi ke buku dan anggota)
- Pencarian (`LIKE`) dan filter kategori pada buku; pencarian pada anggota dan peminjaman; filter status peminjaman
- Upload sampul buku dengan validasi ekstensi (JPG, PNG, WEBP), ukuran (maks. 2 MB), dan isi gambar
- Stok buku otomatis berkurang saat dipinjam dan bertambah saat dikembalikan
- Peminjaman yang lewat jatuh tempo ditandai merah
- Keamanan dasar: prepared statements (PDO), `htmlspecialchars()` pada semua output, token CSRF pada form POST
- Tampilan responsif dengan CSS Flexbox, Grid, dan Media Queries (tanpa framework CSS)

## Cara instalasi di localhost (XAMPP/Laragon)

1. Salin folder `perpustakaan-web` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Jalankan Apache dan MySQL.
3. Buka phpMyAdmin, pilih tab **Import**, lalu impor file `database.sql`. Database `db_perpustakaan` akan dibuat otomatis beserta data contoh.
4. Jika user atau password MySQL Anda berbeda, ubah di `config/koneksi.php`.
5. Pastikan folder `assets/uploads/` dapat ditulis (di Windows biasanya sudah bisa).
6. Buka `http://localhost/perpustakaan-web/` di browser.

## Akun demo

| Peran | Username | Password |
|-------|----------|----------|
| Admin | `admin`  | `admin123` |

Akun baru lewat halaman Daftar otomatis berperan petugas.
