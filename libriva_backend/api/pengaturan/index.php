<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

$body   = get_request_body();
$method = get_http_method($body);

if ($method === 'GET') {
    json_response(true, 'Pengaturan sistem berhasil dimuat.', get_pengaturan($conn));
}

if (in_array($method, ['PUT', 'POST'], true)) {
    require_admin();
    $nama   = trim((string)($body['nama_perpustakaan'] ?? 'Perpustakaan Kelas IF1B - Polibatam'));
    $maks   = max(1, (int)($body['maks_pinjam'] ?? 3));
    $durasi = max(1, (int)($body['durasi_hari'] ?? 7));
    $denda  = max(0, (int)($body['denda_per_hari'] ?? 1000));

    $stmt = $conn->prepare("
        UPDATE pengaturan
        SET nama_perpustakaan = ?, maks_pinjam = ?, durasi_hari = ?, denda_per_hari = ?
        WHERE id_pengaturan = 1
    ");
    $stmt->bind_param('siii', $nama, $maks, $durasi, $denda);
    $stmt->execute();
    json_response(true, 'Pengaturan sistem berhasil disimpan.', get_pengaturan($conn));
}

json_response(false, 'Method tidak didukung.', null, 405);
