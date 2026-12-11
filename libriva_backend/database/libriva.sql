-- ============================================================================
-- DATABASE: db_libriva
-- Proyek PBL IF1B (PBLIF1-PB03) - Aplikasi Manajemen Perpustakaan Kelas Libriva
-- Politeknik Negeri Batam - Kelompok 3 (Rosenta & Andrian)
-- ============================================================================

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
DROP TABLE IF EXISTS pengaturan;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Admin / Petugas Perpustakaan
CREATE TABLE admin (
    id_admin INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Anggota (Mahasiswa) - sesuai struktur minimum spesifikasi
CREATE TABLE anggota (
    id_anggota INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    kelas VARCHAR(20) NOT NULL DEFAULT 'IF1B',
    no_hp VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    status ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Tabel Kategori Buku - sesuai struktur minimum spesifikasi
CREATE TABLE kategori_buku (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 4. Tabel Buku - sesuai struktur minimum spesifikasi
CREATE TABLE buku (
    id_buku INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    kode_buku VARCHAR(20) NOT NULL UNIQUE,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    tahun YEAR NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    isbn VARCHAR(30) NOT NULL DEFAULT '-',
    lokasi_rak VARCHAR(30) NOT NULL DEFAULT 'Rak A-01',
    INDEX idx_buku_kategori (id_kategori),
    INDEX idx_buku_judul (judul),
    CONSTRAINT fk_buku_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori_buku(id_kategori)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Tabel Peminjaman - sesuai struktur minimum spesifikasi
CREATE TABLE peminjaman (
    id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
    id_anggota INT NOT NULL,
    id_buku INT NOT NULL,
    tgl_pinjam DATE NOT NULL,
    tgl_jatuh_tempo DATE NOT NULL,
    tgl_kembali DATE NULL,
    status ENUM('Dipinjam', 'Kembali') NOT NULL DEFAULT 'Dipinjam',
    denda INT NOT NULL DEFAULT 0,
    INDEX idx_pinjam_anggota (id_anggota),
    INDEX idx_pinjam_buku (id_buku),
    INDEX idx_pinjam_status (status),
    CONSTRAINT fk_pinjam_anggota
        FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT fk_pinjam_buku
        FOREIGN KEY (id_buku) REFERENCES buku(id_buku)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Tabel Pengaturan Sistem Perpustakaan
CREATE TABLE pengaturan (
    id_pengaturan INT PRIMARY KEY,
    nama_perpustakaan VARCHAR(120) NOT NULL,
    maks_pinjam INT NOT NULL DEFAULT 3,
    durasi_hari INT NOT NULL DEFAULT 7,
    denda_per_hari INT NOT NULL DEFAULT 1000
) ENGINE=InnoDB;

-- ============================================================================
-- DATA AWAL (SEED DATA) - SIAP UJI & DEMO
-- Admin demo  : username = admin      | password = admin123
-- Anggota demo: nim      = 3312601037 | password = 123456
-- ============================================================================

INSERT INTO pengaturan (id_pengaturan, nama_perpustakaan, maks_pinjam, durasi_hari, denda_per_hari)
VALUES (1, 'Perpustakaan Kelas IF1B - Polibatam', 3, 7, 1000);

INSERT INTO admin (username, nama_lengkap, password) VALUES
('admin', 'Petugas Perpustakaan Kelas IF1B', 'admin123');

INSERT INTO anggota (nim, nama, kelas, no_hp, password, status) VALUES
('3312601037', 'Rosenta Marito Rajagukguk', 'IF1B', '081270010037', '123456', 'Aktif'),
('3312601036', 'Andrian Paskah Hutagalung', 'IF1B', '081270010036', '123456', 'Aktif'),
('3312601038', 'Syela Maharani Putri',      'IF1B', '081270010038', '123456', 'Aktif'),
('3312601040', 'Nabila Azzahra',            'IF1B', '081270010040', '123456', 'Aktif'),
('3312601041', 'Kayla Chintya Irwan',       'IF1B', '081270010041', '123456', 'Aktif');

INSERT INTO kategori_buku (nama_kategori) VALUES
('Pemrograman'),
('Matematika'),
('Sistem Komputer'),
('Basis Data'),
('Jaringan Komputer'),
('Pendidikan Umum');

INSERT INTO buku (id_kategori, kode_buku, judul, penulis, tahun, stok, isbn, lokasi_rak) VALUES
(1, 'BK-001', 'Dasar Pemrograman & Logika Algoritma',    'Ahmad Hamim T.',   2026, 5, '978-623-101-1', 'Rak A-01'),
(1, 'BK-002', 'Pemrograman Web Modern (HTML, CSS, JS)',  'Cyntia Lasmi A.',  2026, 4, '978-623-102-8', 'Rak A-01'),
(2, 'BK-003', 'Matematika Diskrit & Logika Informatika', 'Siskha Handayani', 2026, 5, '978-623-103-5', 'Rak A-02'),
(3, 'BK-004', 'Pengantar Teknologi Informasi',           'Budi Santoso',     2025, 6, '978-623-104-2', 'Rak B-01'),
(3, 'BK-005', 'Arsitektur & Organisasi Sistem Komputer', 'Rudi Hartono',     2025, 4, '978-623-105-9', 'Rak B-02'),
(4, 'BK-006', 'Perancangan Basis Data Relasional MySQL', 'Dian Pratama',     2025, 5, '978-623-106-6', 'Rak C-01'),
(6, 'BK-007', 'Pendidikan Pancasila di Era Digital',     'Hendra Wijaya',    2024, 3, '978-623-107-3', 'Rak D-01');

INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status, denda) VALUES
(1, 2, CURDATE() - INTERVAL 2 DAY,  CURDATE() + INTERVAL 5 DAY, NULL, 'Dipinjam', 0),
(2, 5, CURDATE() - INTERVAL 1 DAY,  CURDATE() + INTERVAL 6 DAY, NULL, 'Dipinjam', 0),
(3, 1, CURDATE() - INTERVAL 10 DAY, CURDATE() - INTERVAL 3 DAY, NULL, 'Dipinjam', 0),
(4, 4, CURDATE() - INTERVAL 8 DAY,  CURDATE() - INTERVAL 1 DAY, CURDATE() - INTERVAL 2 DAY, 'Kembali', 0);
