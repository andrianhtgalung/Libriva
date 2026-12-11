<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';
require_admin();

$pengaturan = get_pengaturan($conn);

$kpi = [
    'total_judul'     => (int)$conn->query("SELECT COUNT(*) FROM buku")->fetch_row()[0],
    'total_stok'      => (int)$conn->query("SELECT COALESCE(SUM(stok), 0) FROM buku")->fetch_row()[0],
    'total_anggota'   => (int)$conn->query("SELECT COUNT(*) FROM anggota WHERE status = 'Aktif'")->fetch_row()[0],
    'total_kategori'  => (int)$conn->query("SELECT COUNT(*) FROM kategori_buku")->fetch_row()[0],
    'sedang_dipinjam' => (int)$conn->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'")->fetch_row()[0],
    'total_terlambat' => (int)$conn->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE()")->fetch_row()[0],
    'total_kembali'   => (int)$conn->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Kembali'")->fetch_row()[0],
];

$terbaru = $conn->query("
    SELECT p.*, a.nim, a.nama AS nama_anggota, a.kelas, b.kode_buku, b.judul
    FROM peminjaman p
    JOIN anggota a ON p.id_anggota = a.id_anggota
    JOIN buku b ON p.id_buku = b.id_buku
    ORDER BY p.id_pinjam DESC
    LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

foreach ($terbaru as &$row) {
    if ($row['status'] === 'Dipinjam') {
        $telat = hitung_terlambat($row['tgl_jatuh_tempo'], (int)$pengaturan['denda_per_hari']);
        $row['hari_telat']     = $telat['hari_telat'];
        $row['estimasi_denda'] = $telat['denda'];
    } else {
        $row['hari_telat']     = 0;
        $row['estimasi_denda'] = (int)$row['denda'];
    }
}
unset($row);

$distribusi_kategori = $conn->query("
    SELECT k.nama_kategori, COUNT(b.id_buku) AS jumlah_judul, COALESCE(SUM(b.stok), 0) AS total_stok
    FROM kategori_buku k
    LEFT JOIN buku b ON k.id_kategori = b.id_kategori
    GROUP BY k.id_kategori
    ORDER BY jumlah_judul DESC, k.nama_kategori ASC
")->fetch_all(MYSQLI_ASSOC);

$buku_populer = $conn->query("
    SELECT b.id_buku, b.kode_buku, b.judul, b.penulis, COUNT(p.id_pinjam) AS total_pinjam
    FROM buku b
    LEFT JOIN peminjaman p ON b.id_buku = p.id_buku
    GROUP BY b.id_buku
    ORDER BY total_pinjam DESC, b.judul ASC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

json_response(true, 'Ringkasan dashboard berhasil dimuat.', [
    'kpi'                 => $kpi,
    'pengaturan'          => $pengaturan,
    'transaksi_terbaru'   => $terbaru,
    'distribusi_kategori' => $distribusi_kategori,
    'buku_populer'        => $buku_populer,
]);
