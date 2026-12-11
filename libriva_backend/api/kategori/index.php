<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$body   = get_request_body();
$method = get_http_method($body);

try {
    if ($method === 'GET') {
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') {
            $like = "%$q%";
            $stmt = $conn->prepare("
                SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_buku) AS jumlah_buku
                FROM kategori_buku k
                LEFT JOIN buku b ON k.id_kategori = b.id_kategori
                WHERE k.nama_kategori LIKE ?
                GROUP BY k.id_kategori
                ORDER BY k.nama_kategori ASC
            ");
            $stmt->bind_param('s', $like);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } else {
            $rows = $conn->query("
                SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_buku) AS jumlah_buku
                FROM kategori_buku k
                LEFT JOIN buku b ON k.id_kategori = b.id_kategori
                GROUP BY k.id_kategori
                ORDER BY k.nama_kategori ASC
            ")->fetch_all(MYSQLI_ASSOC);
        }
        json_response(true, empty($rows) ? 'Data tidak ditemukan.' : 'Daftar kategori berhasil dimuat.', $rows);
    }

    require_admin();

    if ($method === 'POST') {
        $nama = trim((string)($body['nama_kategori'] ?? ''));
        if ($nama === '') {
            json_response(false, 'Nama kategori wajib diisi.', null, 422);
        }

        $stmt = $conn->prepare("INSERT INTO kategori_buku (nama_kategori) VALUES (?)");
        $stmt->bind_param('s', $nama);
        $stmt->execute();
        json_response(true, 'Kategori buku berhasil ditambahkan.', [
            'id_kategori'   => $conn->insert_id,
            'nama_kategori' => $nama,
        ], 201);
    }

    if ($method === 'PUT') {
        $id   = (int)($body['id_kategori'] ?? ($_GET['id'] ?? 0));
        $nama = trim((string)($body['nama_kategori'] ?? ''));
        if ($id <= 0 || $nama === '') {
            json_response(false, 'ID kategori dan nama kategori wajib diisi.', null, 422);
        }

        $stmt = $conn->prepare("UPDATE kategori_buku SET nama_kategori = ? WHERE id_kategori = ?");
        $stmt->bind_param('si', $nama, $id);
        $stmt->execute();
        json_response(true, 'Kategori buku berhasil diperbarui.');
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? ($body['id_kategori'] ?? 0));
        if ($id <= 0) {
            json_response(false, 'ID kategori tidak valid.', null, 422);
        }

        // Aturan 10.4: Tolak penghapusan jika masih dipakai tabel buku
        $cek = $conn->prepare("SELECT COUNT(*) FROM buku WHERE id_kategori = ?");
        $cek->bind_param('i', $id);
        $cek->execute();
        if ((int)$cek->get_result()->fetch_row()[0] > 0) {
            json_response(false, 'Kategori tidak dapat dihapus karena masih digunakan oleh data buku.', null, 409);
        }

        $stmt = $conn->prepare("DELETE FROM kategori_buku WHERE id_kategori = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        json_response(true, 'Kategori buku berhasil dihapus.');
    }
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        json_response(false, 'Nama kategori sudah terdaftar.', null, 409);
    }
    json_response(false, 'Kesalahan database: ' . $e->getMessage(), null, 500);
}

json_response(false, 'Method tidak didukung.', null, 405);
