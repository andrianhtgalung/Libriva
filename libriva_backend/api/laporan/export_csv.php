<?php
require_once __DIR__ . '/../../config/helpers.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_admin();

$dari   = trim((string)($_GET['dari'] ?? date('Y-m-01')));
$sampai = trim((string)($_GET['sampai'] ?? date('Y-m-d')));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan_libriva_' . $dari . '_sd_' . $sampai . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['ID Pinjam', 'NIM', 'Nama Anggota', 'Kelas', 'Kode Buku', 'Judul Buku', 'Tgl Pinjam', 'Jatuh Tempo', 'Tgl Kembali', 'Status', 'Denda (Rp)']);

$stmt = $conn->prepare("
    SELECT p.id_pinjam, a.nim, a.nama, a.kelas, b.kode_buku, b.judul,
           p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status, p.denda
    FROM peminjaman p
    JOIN anggota a ON p.id_anggota = a.id_anggota
    JOIN buku b ON p.id_buku = b.id_buku
    WHERE p.tgl_pinjam BETWEEN ? AND ?
    ORDER BY p.tgl_pinjam DESC
");
$stmt->bind_param('ss', $dari, $sampai);
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    fputcsv($out, $row);
}
fclose($out);
exit;
