# Libriva — Perpustakaan Kelas IF1B Pagi

Aplikasi web sederhana berbasis **PHP Native + MySQL (PDO)** untuk mendigitalisasi pengelolaan perpustakaan **kelas IF1B Pagi**: data anggota, kategori, koleksi buku, transaksi peminjaman–pengembalian dengan validasi stok otomatis, pencarian buku, serta rekap pelaporan Excel (`.xlsx`).

## 1. Fitur & Pemetaan Kebutuhan Fungsional

| Kode | Kebutuhan | Implementasi |
| --- | --- | --- |
| **FR-01** | CRUD anggota | `admin/anggota.php` (NIM unik, nama, kelas, no HP, pencarian & filter kelas) |
| **FR-02** | CRUD buku | `admin/buku.php` & `admin/kategori.php` (kode unik, judul, penulis, kategori, tahun, stok) |
| **FR-03** | Transaksi peminjaman & pengembalian | `admin/peminjaman.php` (tambah pinjam, kembalikan, perpanjang jatuh tempo, batal/hapus) |
| **FR-04** | Pencarian buku | `index.php` (publik) & `admin/buku.php` — cari judul, penulis, kode buku, atau kategori + filter stok |
| **FR-05** | Validasi stok sebelum meminjam | Validasi UI (buku stok 0 dinonaktifkan) + transaksi SQL atomik (`FOR UPDATE`) menolak jika `stok <= 0` |
| **FR-06** | Perubahan status saat dikembalikan | Status berubah `'Dipinjam'` → `'Kembali'`, `tgl_kembali` dicatat, dan `buku.stok` bertambah `+1` otomatis |
| **FR-07** | Rekap pelaporan sederhana | `admin/laporan.php` (tab: Buku Sedang Dipinjam, Riwayat per Anggota/Periode, Rekap per Buku/Terpopuler + cetak) |

## 2. Hak Akses 2 Aktor

- **Admin / Petugas Perpustakaan Kelas** (Login di `login.php?role=admin` → `/admin/`):
  - Mengelola anggota (termasuk membuat/mereset akun login pengguna), kategori, buku, transaksi peminjaman–pengembalian, pencarian, laporan, dan akun petugas.
  - Akun demo: `admin` / `admin123`
- **Pengguna / Anggota (Mahasiswa)** (Login di `login.php?role=pengguna` → `/user/`, didaftarkan oleh Admin):
  - Dashboard pribadi (pinjaman aktif & peringatan jatuh tempo), katalog & pencarian buku, riwayat peminjaman pribadi, serta edit profil & password sendiri.
  - Tidak dapat mendaftar secara mandiri, tidak dapat mengakses halaman `/admin/`, dan tidak dapat melihat data pinjaman anggota lain.
  - Akun demo: `alya` / `Alya#2026` dan `bima` / `Bima#2026`
- Saat membuka `http://localhost/PBL%20Libriva/`, pengguna langsung diarahkan ke halaman `login.php` (atau otomatis ke panel masing-masing jika sudah login).

## 3. Cara Menjalankan di Laragon

1. Pastikan folder ini berada di `C:\laragon\www\PBL Libriva`.
2. Buka **Laragon** lalu klik **Start All** (Apache & MySQL).
3. Buka **phpMyAdmin** (atau HeidiSQL) lalu impor file:
   ```
   database/libriva.sql
   ```
   File tersebut otomatis membuat database `pbl_libriva`, seluruh tabel relasional, serta data contoh (termasuk 1 buku dengan stok `0` untuk uji validasi FR-05 dan 1 transaksi terlambat).
4. Jika password `root` MySQL Anda berbeda dari default Laragon (kosong), sesuaikan di `config/database.php`.
5. Buka browser ke:
   ```
   http://localhost/PBL%20Libriva/
   ```
6. Untuk masuk sebagai **Petugas**, klik **Login Petugas** lalu gunakan akun default:
   - **Username:** `admin`
   - **Password:** `admin123`

> Catatan: Saat `login.php` pertama kali dibuka pada tabel `petugas` yang kosong, sistem otomatis membuat akun default `admin` / `admin123` dengan hash `password_hash()`. Segera ubah password melalui menu **Akun Petugas**.

## 4. Rancangan Basis Data

Sesuai spesifikasi minimum:
- `anggota`: `id_anggota` PK AI, `nim` VARCHAR(20) UNIQUE, `nama` VARCHAR(100), `kelas` VARCHAR(20), `no_hp` VARCHAR(20)
- `kategori_buku`: `id_kategori` PK AI, `nama_kategori` VARCHAR(50) UNIQUE
- `buku`: `id_buku` PK AI, `id_kategori` FK, `kode_buku` VARCHAR(20) UNIQUE, `judul` VARCHAR(150), `penulis` VARCHAR(100), `tahun` YEAR, `stok` INT
- `peminjaman`: `id_pinjam` PK AI, `id_anggota` FK, `id_buku` FK, `tgl_pinjam` DATE, `tgl_jatuh_tempo` DATE, `tgl_kembali` DATE NULL, `status` ENUM('Dipinjam','Kembali') (+ `catatan` opsional)
- `petugas` (tambahan untuk autentikasi Petugas): `id_petugas` PK AI, `username` UNIQUE, `nama_lengkap`, `password_hash`

## 5. Catatan Keamanan & Kualitas

- Menggunakan **PDO prepared statements** (aman dari SQL injection).
- Seluruh output HTML di-escape dengan `htmlspecialchars()` (aman dari XSS).
- Seluruh form `POST` dilindungi **CSRF token**.
- Password petugas disimpan dengan `password_hash()` & diverifikasi dengan `password_verify()`.
- Operasi pinjam & kembali menggunakan **database transaction (`BEGIN`/`COMMIT`/`ROLLBACK`) + `FOR UPDATE`** agar perubahan stok selalu konsisten.
- Tidak bergantung pada CDN eksternal (CSS dan ikon SVG inline 100% offline-ready).
