<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_admin();

$dari   = trim((string)($_GET['dari'] ?? date('Y-m-01')));
$sampai = trim((string)($_GET['sampai'] ?? date('Y-m-d')));

if (!is_valid_date($dari) || !is_valid_date($sampai)) {
    json_response(false, 'Format tanggal filter harus YYYY-MM-DD.', null, 422);
}

$stmt = $conn->prepare("
    SELECT p.*, a.nim, a.nama AS nama_anggota, a.kelas, b.kode_buku, b.judul
    FROM peminjaman p
    JOIN anggota a ON p.id_anggota = a.id_anggota
    JOIN buku b ON p.id_buku = b.id_buku
    WHERE p.tgl_pinjam BETWEEN ? AND ?
    ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC
");
$stmt->bind_param('ss', $dari, $sampai);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$rekap_buku = $conn->query("
    SELECT b.id_buku, b.kode_buku, b.judul, k.nama_kategori, b.stok, COUNT(p.id_pinjam) AS total_dipinjam
    FROM buku b
    JOIN kategori_buku k ON b.id_kategori = k.id_kategori
    LEFT JOIN peminjaman p ON b.id_buku = p.id_buku
    GROUP BY b.id_buku
    ORDER BY total_dipinjam DESC, b.judul ASC
")->fetch_all(MYSQLI_ASSOC);

$total_denda_periode = 0;
$aktif_periode = 0;
$kembali_periode = 0;
foreach ($transaksi as $t) {
    $total_denda_periode += (int)$t['denda'];
    if ($t['status'] === 'Dipinjam') $aktif_periode++;
    else $kembali_periode++;
}

json_response(true, 'Laporan rekap berhasil dibuat.', [
    'periode' => ['dari' => $dari, 'sampai' => $sampai],
    'ringkasan' => [
        'total_transaksi' => count($transaksi),
        'masih_dipinjam'  => $aktif_periode,
        'sudah_kembali'   => $kembali_periode,
        'total_denda'     => $total_denda_periode,
    ],
    'transaksi'  => $transaksi,
    'rekap_buku' => $rekap_buku,
]);
