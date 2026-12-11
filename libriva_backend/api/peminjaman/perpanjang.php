<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_login();

$body   = get_request_body();
$method = get_http_method($body);

if (!in_array($method, ['PUT', 'POST'], true)) {
    json_response(false, 'Gunakan method PUT atau POST untuk perpanjangan.', null, 405);
}

$id_pinjam  = (int)($_GET['id'] ?? ($body['id_pinjam'] ?? 0));
$pengaturan = get_pengaturan($conn);
$durasi     = (int)$pengaturan['durasi_hari'];

if ($id_pinjam <= 0) {
    json_response(false, 'ID peminjaman tidak valid.', null, 422);
}

$stmt = $conn->prepare("SELECT id_anggota, tgl_jatuh_tempo, status FROM peminjaman WHERE id_pinjam = ? LIMIT 1");
$stmt->bind_param('i', $id_pinjam);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if (!$p || $p['status'] !== 'Dipinjam') {
    json_response(false, 'Transaksi aktif tidak ditemukan.', null, 404);
}

// Proteksi: Anggota hanya boleh memperpanjang pinjaman miliknya sendiri
if ($_SESSION['user_role'] === 'anggota' && (int)$p['id_anggota'] !== (int)$_SESSION['user_id']) {
    json_response(false, 'Forbidden: Anda tidak berhak memperpanjang transaksi anggota lain.', null, 403);
}

$upd = $conn->prepare("
    UPDATE peminjaman
    SET tgl_jatuh_tempo = DATE_ADD(tgl_jatuh_tempo, INTERVAL ? DAY)
    WHERE id_pinjam = ? AND status = 'Dipinjam'
");
$upd->bind_param('ii', $durasi, $id_pinjam);
$upd->execute();

$tgl_baru = date('Y-m-d', strtotime($p['tgl_jatuh_tempo'] . " +$durasi days"));
json_response(true, "Jatuh tempo berhasil diperpanjang +$durasi hari.", [
    'id_pinjam'            => $id_pinjam,
    'tgl_jatuh_tempo_baru' => $tgl_baru,
]);
