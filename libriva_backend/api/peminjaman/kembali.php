<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_admin();

$body   = get_request_body();
$method = get_http_method($body);

if (!in_array($method, ['PUT', 'POST'], true)) {
    json_response(false, 'Gunakan method PUT atau POST untuk pengembalian.', null, 405);
}

$id_pinjam  = (int)($_GET['id'] ?? ($body['id_pinjam'] ?? 0));
$pengaturan = get_pengaturan($conn);

if ($id_pinjam <= 0) {
    json_response(false, 'ID peminjaman tidak valid.', null, 422);
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare("SELECT * FROM peminjaman WHERE id_pinjam = ? AND status = 'Dipinjam' FOR UPDATE");
    $stmt->bind_param('i', $id_pinjam);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();

    if (!$p) {
        $conn->rollback();
        json_response(false, 'Transaksi tidak ditemukan atau buku sudah dikembalikan sebelumnya.', null, 404);
    }

    $tgl_kembali = date('Y-m-d');
    $telat = hitung_terlambat($p['tgl_jatuh_tempo'], (int)$pengaturan['denda_per_hari'], $tgl_kembali);
    $denda = (int)$telat['denda'];

    // FR-06: Ubah status ke Kembali + catat denda + tambah stok buku +1
    $updP = $conn->prepare("UPDATE peminjaman SET status = 'Kembali', tgl_kembali = ?, denda = ? WHERE id_pinjam = ?");
    $updP->bind_param('sii', $tgl_kembali, $denda, $id_pinjam);
    $updP->execute();

    $updB = $conn->prepare("UPDATE buku SET stok = stok + 1 WHERE id_buku = ?");
    $updB->bind_param('i', $p['id_buku']);
    $updB->execute();

    $conn->commit();
    json_response(true, 'Pengembalian buku berhasil diproses.', [
        'id_pinjam'   => $id_pinjam,
        'tgl_kembali' => $tgl_kembali,
        'hari_telat'  => $telat['hari_telat'],
        'denda'       => $denda,
    ]);
} catch (mysqli_sql_exception $e) {
    if ($conn->errno) { $conn->rollback(); }
    json_response(false, 'Gagal memproses pengembalian: ' . $e->getMessage(), null, 500);
}
