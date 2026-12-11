<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_admin();

$body   = get_request_body();
$method = get_http_method($body);

try {
    if ($method === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        $q  = trim((string)($_GET['q'] ?? ''));

        if ($id > 0) {
            $stmt = $conn->prepare("
                SELECT a.id_anggota, a.nim, a.nama, a.kelas, a.no_hp, a.status,
                       (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota AND p.status = 'Dipinjam') AS pinjam_aktif
                FROM anggota a
                WHERE a.id_anggota = ? LIMIT 1
            ");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if (!$row) json_response(false, 'Data anggota tidak ditemukan.', null, 404);
            json_response(true, 'Detail anggota berhasil dimuat.', $row);
        }

        if ($q !== '') {
            $like = "%$q%";
            $stmt = $conn->prepare("
                SELECT a.id_anggota, a.nim, a.nama, a.kelas, a.no_hp, a.status,
                       (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota AND p.status = 'Dipinjam') AS pinjam_aktif
                FROM anggota a
                WHERE a.nim LIKE ? OR a.nama LIKE ? OR a.kelas LIKE ?
                ORDER BY a.nama ASC
            ");
            $stmt->bind_param('sss', $like, $like, $like);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } else {
            $rows = $conn->query("
                SELECT a.id_anggota, a.nim, a.nama, a.kelas, a.no_hp, a.status,
                       (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota AND p.status = 'Dipinjam') AS pinjam_aktif
                FROM anggota a
                ORDER BY a.nama ASC
            ")->fetch_all(MYSQLI_ASSOC);
        }
        json_response(true, empty($rows) ? 'Data tidak ditemukan.' : 'Daftar anggota berhasil dimuat.', $rows);
    }

    if ($method === 'POST') {
        $nim   = trim((string)($body['nim'] ?? ''));
        $nama  = trim((string)($body['nama'] ?? ''));
        $kelas = trim((string)($body['kelas'] ?? 'IF1B')) ?: 'IF1B';
        $no_hp = trim((string)($body['no_hp'] ?? ''));
        $pass  = trim((string)($body['password'] ?? '123456')) ?: '123456';
        $hash  = password_hash($pass, PASSWORD_DEFAULT);

        if ($nim === '' || $nama === '' || $no_hp === '') {
            json_response(false, 'NIM, Nama Lengkap, dan No. HP wajib diisi.', null, 422);
        }

        $stmt = $conn->prepare("
            INSERT INTO anggota (nim, nama, kelas, no_hp, password, status)
            VALUES (?, ?, ?, ?, ?, 'Aktif')
        ");
        $stmt->bind_param('sssss', $nim, $nama, $kelas, $no_hp, $hash);
        $stmt->execute();
        json_response(true, 'Anggota baru berhasil didaftarkan.', ['id_anggota' => $conn->insert_id], 201);
    }

    if ($method === 'PUT') {
        $id     = (int)($body['id_anggota'] ?? ($_GET['id'] ?? 0));
        $nim    = trim((string)($body['nim'] ?? ''));
        $nama   = trim((string)($body['nama'] ?? ''));
        $kelas  = trim((string)($body['kelas'] ?? 'IF1B')) ?: 'IF1B';
        $no_hp  = trim((string)($body['no_hp'] ?? ''));
        $status = (($body['status'] ?? 'Aktif') === 'Nonaktif') ? 'Nonaktif' : 'Aktif';

        if ($id <= 0 || $nim === '' || $nama === '' || $no_hp === '') {
            json_response(false, 'Data anggota wajib belum lengkap.', null, 422);
        }

        $stmt = $conn->prepare("
            UPDATE anggota SET nim = ?, nama = ?, kelas = ?, no_hp = ?, status = ?
            WHERE id_anggota = ?
        ");
        $stmt->bind_param('sssssi', $nim, $nama, $kelas, $no_hp, $status, $id);
        $stmt->execute();
        json_response(true, 'Data anggota berhasil diperbarui.');
    }

    if ($method === 'DELETE') {
        $id = (int)($_GET['id'] ?? ($body['id_anggota'] ?? 0));
        if ($id <= 0) {
            json_response(false, 'ID anggota tidak valid.', null, 422);
        }

        // Aturan 10.4: Jika masih ada transaksi, tolak hapus & sarankan status Nonaktif
        $cek = $conn->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ?");
        $cek->bind_param('i', $id);
        $cek->execute();
        if ((int)$cek->get_result()->fetch_row()[0] > 0) {
            json_response(false, 'Anggota masih memiliki riwayat peminjaman. Ubah status menjadi Nonaktif lewat PUT.', null, 409);
        }

        $stmt = $conn->prepare("DELETE FROM anggota WHERE id_anggota = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        json_response(true, 'Data anggota berhasil dihapus.');
    }
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() === 1062) {
        json_response(false, 'NIM sudah terdaftar pada anggota lain.', null, 409);
    }
    json_response(false, 'Kesalahan database: ' . $e->getMessage(), null, 500);
}

json_response(false, 'Method tidak didukung.', null, 405);
