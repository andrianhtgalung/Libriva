-- Database Libriva (Perpustakaan Kelas IF1B)
CREATE DATABASE IF NOT EXISTS db_libriva
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_libriva;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori_buku;
DROP TABLE IF EXISTS anggota;
DROP TABLE IF EXISTS admin;
SET FOREIGN_KEY_CHECKS = 1;

-- Tabel admin (petugas perpustakaan kelas)
CREATE TABLE admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    password VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 1. Tabel anggota
CREATE TABLE anggota (
    id_anggota INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(20) NOT NULL DEFAULT 'IF1B',
    no_hp VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

-- 2. Tabel kategori_buku
CREATE TABLE kategori_buku (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 3. Tabel buku
CREATE TABLE buku (
    id_buku INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    kode_buku VARCHAR(20) NOT NULL UNIQUE,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    tahun YEAR NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_buku_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori_buku(id_kategori)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. Tabel peminjaman
CREATE TABLE peminjaman (
    id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
    id_anggota INT NOT NULL,
    id_buku INT NOT NULL,
    tgl_pinjam DATE NOT NULL,
    tgl_jatuh_tempo DATE NOT NULL,
    tgl_kembali DATE NULL,
    status ENUM('Dipinjam', 'Kembali') NOT NULL DEFAULT 'Dipinjam',
    CONSTRAINT fk_pinjam_anggota
        FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_pinjam_buku
        FOREIGN KEY (id_buku) REFERENCES buku(id_buku)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Data uji petugas (login: admin / admin123)
INSERT INTO admin (username, nama_lengkap, password) VALUES
('admin', 'Petugas Perpustakaan IF1B', 'admin123');

-- Data uji anggota (login anggota pakai NIM)
INSERT INTO anggota (nim, nama, kelas, no_hp) VALUES
('3312601037', 'Rosenta Marito Rajagukguk', 'IF1B', '083823335106'),
('3312601036', 'Andrian Paskah Hutagalung', 'IF1B', '081364002211'),
('3312601038', 'Syela Maharani Putri', 'IF1B', '081270010038'),
('3312601040', 'Nabila Azzahra', 'IF1B', '081270010040'),
('3312601041', 'Kayla Chintya Irwan', 'IF1B', '085277889900'),
('3312601048', 'Dina Amelia Sari', 'IF1B', '082199887766');

-- Data uji kategori buku
INSERT INTO kategori_buku (nama_kategori) VALUES
('Pemrograman'),
('Matematika'),
('Sistem Komputer'),
('Basis Data'),
('Jaringan Komputer'),
('Pendidikan Umum');

-- Data uji buku
INSERT INTO buku (id_kategori, kode_buku, judul, penulis, tahun, stok) VALUES
(1, 'BK-001', 'Dasar Pemrograman & Logika Algoritma', 'Ahmad Hamim T.', 2026, 5),
(1, 'BK-002', 'Pemrograman Web Modern (HTML, CSS, JS)', 'Cyntia Lasmi A.', 2026, 4),
(2, 'BK-003', 'Matematika Diskrit & Logika Informatika', 'Siskha Handayani', 2026, 5),
(3, 'BK-004', 'Pengantar Teknologi Informasi', 'Budi Santoso', 2025, 6),
(3, 'BK-005', 'Arsitektur & Organisasi Sistem Komputer', 'Rudi Hartono', 2025, 4),
(4, 'BK-006', 'Perancangan Basis Data Relasional MySQL', 'Dian Pratama', 2025, 5),
(6, 'BK-007', 'Pendidikan Pancasila di Era Digital', 'Hendra Wijaya', 2024, 3);

-- Data uji peminjaman
INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status) VALUES
(1, 2, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 5 DAY, NULL, 'Dipinjam'),
(2, 5, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 6 DAY, NULL, 'Dipinjam'),
(3, 1, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 3 DAY, NULL, 'Dipinjam'),
(4, 4, CURDATE() - INTERVAL 8 DAY, CURDATE() - INTERVAL 1 DAY, CURDATE() - INTERVAL 2 DAY, 'Kembali'),
(1, 1, CURDATE() - INTERVAL 14 DAY, CURDATE() - INTERVAL 7 DAY, CURDATE() - INTERVAL 8 DAY, 'Kembali');
