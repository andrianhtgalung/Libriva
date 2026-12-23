-- ============================================================
-- Basis Data: PBL Libriva - Peminjaman Buku Perpustakaan Kelas
-- Engine: MySQL 8.0+ / MariaDB 10.4+
-- ============================================================

CREATE DATABASE IF NOT EXISTS `pbl_libriva`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pbl_libriva`;

-- Hapus tabel jika ingin import ulang dari awal (urutan menjaga FK)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `akun_pengguna`;
DROP TABLE IF EXISTS `peminjaman`;
DROP TABLE IF EXISTS `buku`;
DROP TABLE IF EXISTS `kategori_buku`;
DROP TABLE IF EXISTS `anggota`;
DROP TABLE IF EXISTS `petugas`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- Tabel 1: anggota (Data peminjam / mahasiswa)
-- ------------------------------------------------------------
CREATE TABLE `anggota` (
  `id_anggota` INT NOT NULL AUTO_INCREMENT,
  `nim` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `kelas` VARCHAR(20) NOT NULL DEFAULT 'IF1B Pagi',
  `no_hp` VARCHAR(20) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_anggota`),
  UNIQUE KEY `uq_anggota_nim` (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel 2: kategori_buku (Kategori koleksi buku)
-- ------------------------------------------------------------
CREATE TABLE `kategori_buku` (
  `id_kategori` INT NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel 3: buku (Koleksi buku kelas)
-- ------------------------------------------------------------
CREATE TABLE `buku` (
  `id_buku` INT NOT NULL AUTO_INCREMENT,
  `id_kategori` INT NOT NULL,
  `kode_buku` VARCHAR(20) NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `penulis` VARCHAR(100) NOT NULL,
  `tahun` YEAR NOT NULL,
  `stok` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_buku`),
  UNIQUE KEY `uq_buku_kode` (`kode_buku`),
  KEY `idx_buku_kategori` (`id_kategori`),
  KEY `idx_buku_judul` (`judul`),
  KEY `idx_buku_penulis` (`penulis`),
  CONSTRAINT `fk_buku_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori_buku` (`id_kategori`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel 4: peminjaman (Transaksi pinjam & kembali)
-- ------------------------------------------------------------
CREATE TABLE `peminjaman` (
  `id_pinjam` INT NOT NULL AUTO_INCREMENT,
  `id_anggota` INT NOT NULL,
  `id_buku` INT NOT NULL,
  `tgl_pinjam` DATE NOT NULL,
  `tgl_jatuh_tempo` DATE NOT NULL,
  `tgl_kembali` DATE NULL DEFAULT NULL,
  `status` ENUM('Dipinjam','Kembali') NOT NULL DEFAULT 'Dipinjam',
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pinjam`),
  KEY `idx_peminjaman_anggota` (`id_anggota`),
  KEY `idx_peminjaman_buku` (`id_buku`),
  KEY `idx_peminjaman_status` (`status`),
  KEY `idx_peminjaman_tgl_pinjam` (`tgl_pinjam`),
  CONSTRAINT `fk_peminjaman_anggota`
    FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_peminjaman_buku`
    FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel Tambahan: petugas (Akun login Petugas Perpustakaan Kelas)
-- Catatan: jika tabel ini kosong, aplikasi otomatis membuat akun
-- default admin / admin123 saat pertama kali halaman login dibuka.
-- ------------------------------------------------------------
CREATE TABLE `petugas` (
  `id_petugas` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_petugas`),
  UNIQUE KEY `uq_petugas_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabel Tambahan: akun_pengguna (Akun login Anggota / Mahasiswa)
-- Terhubung 1-ke-1 dengan tabel anggota melalui id_anggota.
-- Catatan: jika tabel ini kosong, aplikasi otomatis membuat akun
-- demo alya / Alya#2026 dan bima / Bima#2026 saat login dibuka.
-- ------------------------------------------------------------
CREATE TABLE `akun_pengguna` (
  `id_akun` INT NOT NULL AUTO_INCREMENT,
  `id_anggota` INT NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_akun`),
  UNIQUE KEY `uq_akun_username` (`username`),
  UNIQUE KEY `uq_akun_anggota` (`id_anggota`),
  CONSTRAINT `fk_akun_anggota`
    FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA CONTOH (SEED DATA)
-- ============================================================

INSERT INTO `kategori_buku` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Pemrograman'),
(2, 'Basis Data'),
(3, 'Algoritma & Struktur Data'),
(4, 'Jaringan Komputer'),
(5, 'Desain UI/UX'),
(6, 'Umum & Pengembangan Diri');

INSERT INTO `anggota` (`id_anggota`, `nim`, `nama`, `kelas`, `no_hp`) VALUES
(1, '202601001', 'Alya Rahmawati', 'TI-1A', '081234560101'),
(2, '202601002', 'Bima Pratama', 'TI-1A', '081234560102'),
(3, '202601003', 'Citra Lestari', 'TI-1A', '081234560103'),
(4, '202601004', 'Dimas Nugroho', 'TI-1B', '081234560104'),
(5, '202601005', 'Eka Putri Maharani', 'TI-1B', '081234560105'),
(6, '202601006', 'Fajar Hidayat', 'TI-1A', '081234560106'),
(7, '202601007', 'Gita Salsabila', 'TI-1B', '081234560107'),
(8, '202601008', 'Hendra Wijaya', 'TI-1A', '081234560108');

-- Catatan: stok di bawah adalah stok tersedia saat ini
-- (sudah memperhitungkan transaksi berstatus 'Dipinjam' di bawah).
INSERT INTO `buku` (`id_buku`, `id_kategori`, `kode_buku`, `judul`, `penulis`, `tahun`, `stok`) VALUES
(1, 1, 'BK-001', 'Pemrograman Web dengan PHP & MySQL', 'Budi Raharjo', 2023, 3),
(2, 1, 'BK-002', 'Clean Code: Panduan Praktis', 'Robert C. Martin', 2019, 0),
(3, 2, 'BK-003', 'Sistem Basis Data Relasional', 'Abdul Kadir', 2022, 4),
(4, 2, 'BK-004', 'Mastering SQL Query untuk Pemula', 'Rina Septiani', 2024, 2),
(5, 3, 'BK-005', 'Algoritma dan Pemrograman Dasar', 'Rinaldi Munir', 2021, 3),
(6, 3, 'BK-006', 'Struktur Data Modern', 'Suyanto', 2022, 2),
(7, 4, 'BK-007', 'Dasar Jaringan Komputer & TCP/IP', 'Onno W. Purbo', 2020, 2),
(8, 5, 'BK-008', 'The Design of Everyday Things', 'Don Norman', 2018, 1),
(9, 5, 'BK-009', 'Prinsip Dasar UI/UX untuk Web', 'Andi Prasetyo', 2024, 3),
(10, 6, 'BK-010', 'Atomic Habits', 'James Clear', 2020, 2);

-- Transaksi contoh (dinamis relatif terhadap tanggal hari ini)
-- 4 transaksi aktif ('Dipinjam', termasuk 1 terlambat) & 8 transaksi selesai ('Kembali')
INSERT INTO `peminjaman` (`id_anggota`, `id_buku`, `tgl_pinjam`, `tgl_jatuh_tempo`, `tgl_kembali`, `status`, `catatan`) VALUES
-- Riwayat sudah dikembalikan
(1, 1, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 33 DAY), DATE_SUB(CURDATE(), INTERVAL 34 DAY), 'Kembali', 'Kondisi baik'),
(2, 1, DATE_SUB(CURDATE(), INTERVAL 28 DAY), DATE_SUB(CURDATE(), INTERVAL 21 DAY), DATE_SUB(CURDATE(), INTERVAL 22 DAY), 'Kembali', 'Dikembalikan tepat waktu'),
(3, 2, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 23 DAY), DATE_SUB(CURDATE(), INTERVAL 24 DAY), 'Kembali', NULL),
(4, 3, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'Kembali', 'Referensi tugas ERD'),
(5, 5, DATE_SUB(CURDATE(), INTERVAL 22 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'Kembali', NULL),
(6, 1, DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 11 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Kembali', 'Untuk praktikum PHP'),
(7, 8, DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Kembali', NULL),
(8, 3, DATE_SUB(CURDATE(), INTERVAL 14 DAY), DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'Kembali', 'Kondisi rapi'),
-- Peminjaman aktif saat ini
(1, 2, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY), NULL, 'Dipinjam', 'Untuk review bab 1-4'),
(2, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), NULL, 'Dipinjam', 'Referensi PBL'),
(3, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, 'Dipinjam', NULL),
(4, 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), NULL, 'Dipinjam', 'Latihan UAS');
