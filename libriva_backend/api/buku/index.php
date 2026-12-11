<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$body   = get_request_body();
$method = get_http_method($body);

try {
    if ($method === 'GET') {
        $id       = (int)($_GET['id'] ?? 0);
        $q        = trim((string)($_GET['q'] ?? ''));
        $kategori = (int)($_GET['kategori'] ?? 0);
        $tersedia = $_GET['tersedia'] ?? '';

        if ($id > 0) {
            $stmt = $conn->prepare("
                SELECT b.*, k.nama_kategori
                FROM buku b
                JOIN kategori_buku k ON b.id_kategori = k.id_kategori
                WHERE b.id_buku = ? LIMIT 1
            ");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $book = $stmt->get_result()->fetch_assoc();
            if (!$book) json_response(false, 'Data buku tidak ditemukan.', null, 404);
            json_response(true, 'Detail buku berhasil dimuat.', $book);
        }

        // FR-04: Pencarian berdasarkan judul, penulis, kategori, atau kode buku
        $sql = "
            SELECT b.*, k.nama_kategori
            FROM buku b
            JOIN kategori_buku k ON b.id_kategori = k.id_kategori
            WHERE 1=1
        ";
        $params = [];
        $types  = '';

        if ($q !== '') {
            $sql .= " AND (b.kode_buku LIKE ? OR b.judul LIKE ? OR b.penulis LIKE ? OR k.nama_kategori LIKE ?)";
            $like = "%$q%";
            $params = [$like, $like, $like, $like];
            $types  = 'ssss';
        }
        if ($kategori > 0) {
            $sql .= " AND b.id_kategori = ?";
            $params[] = $kategori;
            $types .= 'i';
        }
        if ($tersedia === '1' || $tersedia === 'true') {
            $sql .= " AND b.stok > 0";
        }
        $sql .= " ORDER BY b.kode_buku ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        json_response(true, empty($rows) ? 'Data tidak ditemukan.' : 'Daftar buku berhasil dimuat.', $rows);
    }

    require_admin();

    if ($method === 'POST') {
        $kode    = strtoupper(trim((string)($body['kode_buku'] ?? '')));
        $judul   = trim((string)($body['judul'] ?? ''));
        $penulis = trim((string)($body['penulis'] ?? ''));
        $id_kat  = (int)($body['id_kategori'] ?? 0);
        $tahun   = (int)($body['tahun'] ?? date('Y'));
        $stok    = (int)($body['stok'] ?? 0);
        $isbn    = trim((string)($body['isbn'] ?? '-')) ?: '-';
        $rak     = trim((string)($body['lokasi_rak'] ?? 'Rak A-01')) ?: 'Rak A-01';

        if ($kode === '' || $judul === '' || $penulis === '' || $id_kat <= 0) {
            json_response(false, 'Kode buku, judul, penulis, dan kategori wajib diisi.', null, 422);
        }
        if ($stok < 0 || $tahun < 1901 || $tahun > 2155) {
            json_response(false, 'Nilai tahun terbit atau stok tidak valid.', null, 422);
        }

        $stmt = $conn->prepare("
            INSERT INTO buku (id_kategori, kode_buku, judul, penulis, tahun, stok, isbn, lokasi_rak)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('isssiiss', $id_kat, $kode, $judul, $penulis, $tahun, $stok, $isbn, $rak);
        $stmt->execute();
        json_response(true, 'Buku berhasil ditambahkan.', ['id_buku' => $conn->insert_id], 201);
    }

    if ($method === 'PUT') {
        $id      = (int)($body['id_buku'] ?? ($_GET['id'] ?? 0));
        $kode    = strtoupper(trim((string)($body['kode_buku'] ?? '')));
        $judul   = trim((string)($body['judul'] ?? ''));
        $penulis = trim((string)($body['penulis'] ?? ''));
        $id_kat  = (int)($body['id_kategori'] ?? 0);
        $tahun   = (int)($body['tahun'] ?? date('Y'));
        $stok    = (int)($body['stok'] ?? 0);
        $isbn    = trim((string)($body['isbn'] ?? '-')) ?: '-';
        $rak     = trim((string)($body['lokasi_rak'] ?? 'Rak A-01')) ?: 'Rak A-01';

        if ($id <= 0 || $kode === '' || $judul === '' || $penulis === '' || $id_kat <= 0) {
            json_response(false, 'Data buku wajib belum lengkap.', null, 422);
        }
        if ($stok < 0) {
            json_response(false, 'Stok buku tidak boleh kurang dari 0.', null, 422);
        }

        $stmt = $conn->prepare("
            UPDATE buku
            SET id_kategori = ?, kode_buku = ?, judul = ?, penulis = ?, tahun = ?, stok = ?, isbn = ?, lokasi_rak = ?
            WHERE id_buku = ?
        ");
        $stmt->bind_param('isssiissi', $id_kat, $kode, $judul, $penulis, $tahun, $stok, $isbn, $rak, $id);
        $stmt->execute();
        json_response(true, 'Data buku berhasil diperbarui.');
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? ($body['id_buku'] ?? 0));
        if ($id <= 0) {
            json_response(false, 'ID buku tidak valid.', null, 422);
        }

        // Aturan 10.4: Tolak penghapusan jika masih dipakai di tabel peminjaman
        $cek = $conn->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_buku = ?");
        $cek->bind_param('i', $id);
        $cek->execute();
        if ((int)$cek->get_result()->fetch_row()[0] > 0) {
            json_response(false, 'Buku tidak dapat dihapus karena sudah tercatat dalam transaksi peminjaman.', null, 409);
        }

        $stmt = $conn->prepare("DELETE FROM buku WHERE id_buku = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        json_response(true, 'Data buku berhasil dihapus.');
    }
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        json_response(false, 'Kode buku sudah digunakan oleh buku lain.', null, 409);
    }
    json_response(false, 'Kesalahan database: ' . $e->getMessage(), null, 500);
}

json_response(false, 'Method tidak didukung.', null, 405);
