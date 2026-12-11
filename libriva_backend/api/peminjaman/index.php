<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_login();

$body       = get_request_body();
$method     = get_http_method($body);
$pengaturan = get_pengaturan($conn);

try {
    if ($method === 'GET') {
        $q      = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));

        $sql = "
            SELECT p.*, a.nim, a.nama AS nama_anggota, a.kelas, b.kode_buku, b.judul, b.penulis
            FROM peminjaman p
            JOIN anggota a ON p.id_anggota = a.id_anggota
            JOIN buku b ON p.id_buku = b.id_buku
            WHERE 1=1
        ";
        $params = [];
        $types  = '';

        if ($_SESSION['user_role'] === 'anggota') {
            $sql .= " AND p.id_anggota = ?";
            $params[] = (int)$_SESSION['user_id'];
            $types .= 'i';
        }
        if ($q !== '') {
            $sql .= " AND (a.nama LIKE ? OR a.nim LIKE ? OR b.judul LIKE ? OR b.kode_buku LIKE ?)";
            $like = "%$q%";
            $params = array_merge($params, [$like, $like, $like, $like]);
            $types .= 'ssss';
        }
        if ($status === 'Dipinjam' || $status === 'Kembali') {
            $sql .= " AND p.status = ?";
            $params[] = $status;
            $types .= 's';
        }
        $sql .= " ORDER BY p.id_pinjam DESC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($rows as &$r) {
            if ($r['status'] === 'Dipinjam') {
                $telat = hitung_terlambat($r['tgl_jatuh_tempo'], (int)$pengaturan['denda_per_hari']);
                $r['hari_telat']     = $telat['hari_telat'];
                $r['estimasi_denda'] = $telat['denda'];
            } else {
                $r['hari_telat']     = 0;
                $r['estimasi_denda'] = (int)$r['denda'];
            }
        }
        unset($r);

        json_response(true, empty($rows) ? 'Data tidak ditemukan.' : 'Daftar peminjaman berhasil dimuat.', $rows);
    }

    // POST: Catat transaksi peminjaman baru (FR-03 & FR-05)
    if ($method === 'POST') {
        $id_anggota = ($_SESSION['user_role'] === 'anggota')
            ? (int)$_SESSION['user_id']
            : (int)($body['id_anggota'] ?? 0);
        $id_buku    = (int)($body['id_buku'] ?? 0);
        $tgl_pinjam = trim((string)($body['tgl_pinjam'] ?? date('Y-m-d')));
        $durasi     = (int)$pengaturan['durasi_hari'];
        $tgl_tempo  = trim((string)($body['tgl_jatuh_tempo'] ?? date('Y-m-d', strtotime($tgl_pinjam . " +$durasi days"))));

        if ($id_anggota <= 0 || $id_buku <= 0) {
            json_response(false, 'Anggota dan buku wajib dipilih.', null, 422);
        }
        if (!is_valid_date($tgl_pinjam) || !is_valid_date($tgl_tempo) || strtotime($tgl_tempo) < strtotime($tgl_pinjam)) {
            json_response(false, 'Format tanggal pinjam/jatuh tempo tidak valid.', null, 422);
        }

        $conn->begin_transaction();

        // 1. Cek status keaktifan anggota
        $cekA = $conn->prepare("SELECT nama, status FROM anggota WHERE id_anggota = ? LIMIT 1");
        $cekA->bind_param('i', $id_anggota);
        $cekA->execute();
        $agt = $cekA->get_result()->fetch_assoc();
        if (!$agt || $agt['status'] !== 'Aktif') {
            $conn->rollback();
            json_response(false, 'Anggota tidak ditemukan atau berstatus Nonaktif.', null, 409);
        }

        // 2. Cek kuota pinjam aktif anggota
        $cekK = $conn->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND status = 'Dipinjam'");
        $cekK->bind_param('i', $id_anggota);
        $cekK->execute();
        if ((int)$cekK->get_result()->fetch_row()[0] >= (int)$pengaturan['maks_pinjam']) {
            $conn->rollback();
            json_response(false, 'Kuota maksimal peminjaman (' . (int)$pengaturan['maks_pinjam'] . ' buku) sudah tercapai.', null, 409);
        }

        // 3. Cegah duplikasi pinjam buku yang sama sebelum dikembalikan
        $cekDup = $conn->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND id_buku = ? AND status = 'Dipinjam'");
        $cekDup->bind_param('ii', $id_anggota, $id_buku);
        $cekDup->execute();
        if ((int)$cekDup->get_result()->fetch_row()[0] > 0) {
            $conn->rollback();
            json_response(false, 'Anggota ini masih meminjam buku yang sama dan belum mengembalikannya.', null, 409);
        }

        // 4. Validasi stok tersedia (FR-05) dengan kunci baris FOR UPDATE
        $cekB = $conn->prepare("SELECT judul, stok FROM buku WHERE id_buku = ? FOR UPDATE");
        $cekB->bind_param('i', $id_buku);
        $cekB->execute();
        $buku = $cekB->get_result()->fetch_assoc();
        if (!$buku || (int)$buku['stok'] <= 0) {
            $conn->rollback();
            json_response(false, 'Stok buku tidak tersedia (habis).', null, 409);
        }

        // 5. Simpan peminjaman & kurangi stok buku -1
        $ins = $conn->prepare("
            INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status, denda)
            VALUES (?, ?, ?, ?, 'Dipinjam', 0)
        ");
        $ins->bind_param('iiss', $id_anggota, $id_buku, $tgl_pinjam, $tgl_tempo);
        $ins->execute();
        $new_id = $conn->insert_id;

        $upd = $conn->prepare("UPDATE buku SET stok = stok - 1 WHERE id_buku = ?");
        $upd->bind_param('i', $id_buku);
        $upd->execute();

        $conn->commit();
        json_response(true, 'Peminjaman buku "' . $buku['judul'] . '" berhasil dicatat.', [
            'id_pinjam'       => $new_id,
            'tgl_pinjam'      => $tgl_pinjam,
            'tgl_jatuh_tempo' => $tgl_tempo,
        ], 201);
    }

    // DELETE: Hapus transaksi salah sebelum finalisasi (khusus Admin, kembalikan stok jika masih Dipinjam)
    if ($method === 'DELETE') {
        require_admin();
        $id = (int)($_GET['id'] ?? ($body['id_pinjam'] ?? 0));
        if ($id <= 0) {
            json_response(false, 'ID peminjaman tidak valid.', null, 422);
        }

        $conn->begin_transaction();
        $stmt = $conn->prepare("SELECT id_buku, status FROM peminjaman WHERE id_pinjam = ? FOR UPDATE");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
        if (!$p) {
            $conn->rollback();
            json_response(false, 'Transaksi peminjaman tidak ditemukan.', null, 404);
        }

        if ($p['status'] === 'Dipinjam') {
            $upd = $conn->prepare("UPDATE buku SET stok = stok + 1 WHERE id_buku = ?");
            $upd->bind_param('i', $p['id_buku']);
            $upd->execute();
        }

        $del = $conn->prepare("DELETE FROM peminjaman WHERE id_pinjam = ?");
        $del->bind_param('i', $id);
        $del->execute();

        $conn->commit();
        json_response(true, 'Transaksi peminjaman berhasil dibatalkan/dihapus.');
    }
} catch (mysqli_sql_exception $e) {
    if ($conn->errno) { $conn->rollback(); }
    json_response(false, 'Kesalahan transaksi: ' . $e->getMessage(), null, 500);
}

json_response(false, 'Method tidak didukung.', null, 405);
