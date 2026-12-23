<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/xlsx_export.php';
require_petugas();

$pdo = db();

$tab = (string) ($_GET['tab'] ?? 'aktif');
if (!in_array($tab, ['aktif', 'riwayat', 'populer'], true)) {
    $tab = 'aktif';
}

$idKategori = (int) ($_GET['kategori'] ?? 0);
$kondisi = (string) ($_GET['kondisi'] ?? '');
$idAnggota = (int) ($_GET['id_anggota'] ?? 0);
$statusFilter = (string) ($_GET['status'] ?? '');
$tglDari = trim((string) ($_GET['tgl_dari'] ?? ''));
$tglSampai = trim((string) ($_GET['tgl_sampai'] ?? ''));

if ($tglDari !== '' && !is_valid_date($tglDari)) {
    $tglDari = '';
}
if ($tglSampai !== '' && !is_valid_date($tglSampai)) {
    $tglSampai = '';
}

$stamp = date('Y-m-d');
$waktuEkspor = format_tanggal($stamp, false) . ', ' . date('H:i') . ' WIB';

// Helper label kategori
$namaKategoriFilter = 'Semua Kategori';
if ($idKategori > 0) {
    $st = $pdo->prepare('SELECT nama_kategori FROM kategori_buku WHERE id_kategori = :id');
    $st->execute([':id' => $idKategori]);
    $namaKategoriFilter = (string) ($st->fetchColumn() ?: 'Kategori #' . $idKategori);
}

if ($tab === 'aktif') {
    $sql = "
        SELECT
            p.id_pinjam,
            p.tgl_pinjam,
            p.tgl_jatuh_tempo,
            p.status,
            b.id_buku,
            b.kode_buku,
            b.judul,
            k.nama_kategori,
            a.nim,
            a.nama AS nama_anggota,
            a.kelas
        FROM peminjaman p
        INNER JOIN buku b ON b.id_buku = p.id_buku
        INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
        INNER JOIN anggota a ON a.id_anggota = p.id_anggota
        WHERE p.status = 'Dipinjam'
    ";
    $params = [];
    if ($idKategori > 0) {
        $sql .= ' AND b.id_kategori = :kategori';
        $params[':kategori'] = $idKategori;
    }
    if ($kondisi === 'terlambat') {
        $sql .= ' AND p.tgl_jatuh_tempo < CURDATE()';
    } elseif ($kondisi === 'tepat') {
        $sql .= ' AND p.tgl_jatuh_tempo >= CURDATE()';
    }
    $sql .= ' ORDER BY p.tgl_jatuh_tempo ASC, p.id_pinjam ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $jmlTerlambat = 0;
    $uniqueBooks = [];
    $excelRows = [];

    foreach ($rows as $i => $r) {
        $late = is_terlambat($r['status'], $r['tgl_jatuh_tempo']);
        if ($late) {
            $jmlTerlambat++;
            $ketCell = ['value' => 'Terlambat ' . hari_terlambat($r['tgl_jatuh_tempo']) . ' hari', 'style' => 'danger'];
        } else {
            $ketCell = ['value' => 'Dalam batas waktu', 'style' => 'warning'];
        }
        $uniqueBooks[(int) $r['id_buku']] = true;

        $excelRows[] = [
            $i + 1,
            ['value' => $r['kode_buku'], 'style' => 'bold'],
            $r['judul'],
            $r['nama_kategori'],
            $r['nim'],
            $r['nama_anggota'],
            $r['kelas'],
            format_tanggal($r['tgl_pinjam']),
            format_tanggal($r['tgl_jatuh_tempo']),
            $ketCell,
        ];
    }

    $labelKondisi = $kondisi === 'terlambat' ? 'Terlambat' : ($kondisi === 'tepat' ? 'Masih Dalam Batas' : 'Semua Kondisi');
    $subtitle = sprintf(
        'Kelas: %s  |  Kategori: %s  |  %s  •  Diekspor: %s',
        APP_CLASS,
        $namaKategoriFilter,
        $labelKondisi,
        $waktuEkspor
    );

    xlsx_download([
        'filename' => "Laporan_Buku_Sedang_Dipinjam_IF1B_Pagi_{$stamp}.xlsx",
        'sheet_name' => 'Sedang Dipinjam',
        'title' => strtoupper(APP_NAME) . ' ' . strtoupper(APP_CLASS) . ' — LAPORAN BUKU SEDANG DIPINJAM',
        'subtitle' => $subtitle,
        'columns' => [
            ['label' => 'No', 'width' => 6, 'align' => 'center', 'type' => 'num'],
            ['label' => 'Kode Buku', 'width' => 13, 'align' => 'center'],
            ['label' => 'Judul Buku', 'width' => 36, 'align' => 'left'],
            ['label' => 'Kategori', 'width' => 22, 'align' => 'left'],
            ['label' => 'NIM', 'width' => 15, 'align' => 'center'],
            ['label' => 'Nama Peminjam', 'width' => 24, 'align' => 'left'],
            ['label' => 'Kelas', 'width' => 11, 'align' => 'center'],
            ['label' => 'Tgl Pinjam', 'width' => 15, 'align' => 'center'],
            ['label' => 'Jatuh Tempo', 'width' => 15, 'align' => 'center'],
            ['label' => 'Keterangan', 'width' => 21, 'align' => 'center'],
        ],
        'rows' => $excelRows,
        'summary' => [
            ['label' => 'Total Buku Sedang Dipinjam (transaksi)', 'value' => count($rows)],
            ['label' => 'Jumlah Judul Berbeda', 'value' => count($uniqueBooks)],
            ['label' => 'Masih Dalam Batas Waktu', 'value' => count($rows) - $jmlTerlambat],
            ['label' => 'Melewati Jatuh Tempo (Terlambat)', 'value' => $jmlTerlambat],
        ],
    ]);
}

if ($tab === 'riwayat') {
    $sql = "
        SELECT
            p.id_pinjam,
            p.tgl_pinjam,
            p.tgl_jatuh_tempo,
            p.tgl_kembali,
            p.status,
            b.kode_buku,
            b.judul,
            a.nim,
            a.nama AS nama_anggota,
            a.kelas
        FROM peminjaman p
        INNER JOIN buku b ON b.id_buku = p.id_buku
        INNER JOIN anggota a ON a.id_anggota = p.id_anggota
        WHERE 1=1
    ";
    $params = [];
    if ($idAnggota > 0) {
        $sql .= ' AND p.id_anggota = :id_anggota';
        $params[':id_anggota'] = $idAnggota;
    }
    if ($statusFilter === 'Dipinjam' || $statusFilter === 'Kembali') {
        $sql .= ' AND p.status = :status';
        $params[':status'] = $statusFilter;
    }
    if ($tglDari !== '') {
        $sql .= ' AND p.tgl_pinjam >= :dari';
        $params[':dari'] = $tglDari;
    }
    if ($tglSampai !== '') {
        $sql .= ' AND p.tgl_pinjam <= :sampai';
        $params[':sampai'] = $tglSampai;
    }
    $sql .= ' ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $jmlDipinjam = 0;
    $jmlKembali = 0;
    $excelRows = [];

    foreach ($rows as $i => $r) {
        if ($r['status'] === 'Kembali') {
            $jmlKembali++;
            $statusCell = ['value' => 'Kembali', 'style' => 'success'];
        } elseif (is_terlambat($r['status'], $r['tgl_jatuh_tempo'])) {
            $jmlDipinjam++;
            $statusCell = ['value' => 'Dipinjam (Terlambat)', 'style' => 'danger'];
        } else {
            $jmlDipinjam++;
            $statusCell = ['value' => 'Dipinjam', 'style' => 'warning'];
        }

        $excelRows[] = [
            $i + 1,
            format_tanggal($r['tgl_pinjam']),
            format_tanggal($r['tgl_jatuh_tempo']),
            format_tanggal($r['tgl_kembali']),
            ['value' => $r['kode_buku'], 'style' => 'bold'],
            $r['judul'],
            $r['nim'],
            $r['nama_anggota'],
            $r['kelas'],
            $statusCell,
        ];
    }

    $namaAnggotaFilter = 'Semua Anggota';
    if ($idAnggota > 0) {
        $st = $pdo->prepare('SELECT CONCAT(nama, " (", nim, ")") FROM anggota WHERE id_anggota = :id');
        $st->execute([':id' => $idAnggota]);
        $namaAnggotaFilter = (string) ($st->fetchColumn() ?: 'Anggota #' . $idAnggota);
    }
    $periode = ($tglDari !== '' || $tglSampai !== '')
        ? ($tglDari !== '' ? format_tanggal($tglDari) : 'Awal') . ' s/d ' . ($tglSampai !== '' ? format_tanggal($tglSampai) : 'Sekarang')
        : 'Semua Periode';

    $subtitle = sprintf(
        'Kelas: %s  |  Anggota: %s  |  Status: %s  |  Periode: %s  •  Diekspor: %s',
        APP_CLASS,
        $namaAnggotaFilter,
        $statusFilter !== '' ? $statusFilter : 'Semua Status',
        $periode,
        $waktuEkspor
    );

    xlsx_download([
        'filename' => "Laporan_Riwayat_Peminjaman_IF1B_Pagi_{$stamp}.xlsx",
        'sheet_name' => 'Riwayat Peminjaman',
        'title' => strtoupper(APP_NAME) . ' ' . strtoupper(APP_CLASS) . ' — LAPORAN RIWAYAT PEMINJAMAN',
        'subtitle' => $subtitle,
        'columns' => [
            ['label' => 'No', 'width' => 6, 'align' => 'center', 'type' => 'num'],
            ['label' => 'Tgl Pinjam', 'width' => 15, 'align' => 'center'],
            ['label' => 'Jatuh Tempo', 'width' => 15, 'align' => 'center'],
            ['label' => 'Tgl Kembali', 'width' => 15, 'align' => 'center'],
            ['label' => 'Kode Buku', 'width' => 13, 'align' => 'center'],
            ['label' => 'Judul Buku', 'width' => 36, 'align' => 'left'],
            ['label' => 'NIM', 'width' => 15, 'align' => 'center'],
            ['label' => 'Nama Anggota', 'width' => 24, 'align' => 'left'],
            ['label' => 'Kelas', 'width' => 11, 'align' => 'center'],
            ['label' => 'Status', 'width' => 21, 'align' => 'center'],
        ],
        'rows' => $excelRows,
        'summary' => [
            ['label' => 'Total Transaksi pada Filter', 'value' => count($rows)],
            ['label' => 'Masih Dipinjam', 'value' => $jmlDipinjam],
            ['label' => 'Sudah Dikembalikan', 'value' => $jmlKembali],
        ],
    ]);
}

// Tab: populer (Rekap jumlah peminjaman per buku)
$joinCond = 'p.id_buku = b.id_buku';
$params = [];
if ($tglDari !== '') {
    $joinCond .= ' AND p.tgl_pinjam >= :dari';
    $params[':dari'] = $tglDari;
}
if ($tglSampai !== '') {
    $joinCond .= ' AND p.tgl_pinjam <= :sampai';
    $params[':sampai'] = $tglSampai;
}

$sql = "
    SELECT
        b.id_buku,
        b.kode_buku,
        b.judul,
        b.penulis,
        b.stok,
        k.nama_kategori,
        COUNT(p.id_pinjam) AS total_pinjam,
        SUM(CASE WHEN p.status = 'Dipinjam' THEN 1 ELSE 0 END) AS sedang_dipinjam
    FROM buku b
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    LEFT JOIN peminjaman p ON {$joinCond}
    WHERE 1=1
";
if ($idKategori > 0) {
    $sql .= ' AND b.id_kategori = :kategori';
    $params[':kategori'] = $idKategori;
}
$sql .= '
    GROUP BY b.id_buku, b.kode_buku, b.judul, b.penulis, b.stok, k.nama_kategori
    ORDER BY total_pinjam DESC, b.judul ASC
';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalSemuaPinjam = 0;
$judulPernahDipinjam = 0;
$bukuTerpopuler = '—';
$excelRows = [];

foreach ($rows as $i => $r) {
    $jml = (int) $r['total_pinjam'];
    $totalSemuaPinjam += $jml;
    if ($jml > 0) {
        $judulPernahDipinjam++;
    }
    if ($i === 0 && $jml > 0) {
        $bukuTerpopuler = $r['judul'] . ' (' . $jml . 'x)';
    }

    $excelRows[] = [
        $i + 1,
        ['value' => $r['kode_buku'], 'style' => 'bold'],
        $r['judul'],
        $r['penulis'],
        $r['nama_kategori'],
        (int) $r['stok'],
        (int) $r['sedang_dipinjam'],
        ['value' => $jml, 'style' => $i === 0 && $jml > 0 ? 'warning' : 'bold', 'type' => 'num'],
    ];
}

$periode = ($tglDari !== '' || $tglSampai !== '')
    ? ($tglDari !== '' ? format_tanggal($tglDari) : 'Awal') . ' s/d ' . ($tglSampai !== '' ? format_tanggal($tglSampai) : 'Sekarang')
    : 'Semua Periode';

$subtitle = sprintf(
    'Kelas: %s  |  Kategori: %s  |  Periode: %s  •  Diekspor: %s',
    APP_CLASS,
    $namaKategoriFilter,
    $periode,
    $waktuEkspor
);

xlsx_download([
    'filename' => "Rekap_Peminjaman_Per_Buku_IF1B_Pagi_{$stamp}.xlsx",
    'sheet_name' => 'Rekap per Buku',
    'title' => strtoupper(APP_NAME) . ' ' . strtoupper(APP_CLASS) . ' — REKAP JUMLAH PEMINJAMAN PER BUKU',
    'subtitle' => $subtitle,
    'columns' => [
        ['label' => 'Peringkat', 'width' => 11, 'align' => 'center', 'type' => 'num'],
        ['label' => 'Kode Buku', 'width' => 13, 'align' => 'center'],
        ['label' => 'Judul Buku', 'width' => 38, 'align' => 'left'],
        ['label' => 'Penulis', 'width' => 24, 'align' => 'left'],
        ['label' => 'Kategori', 'width' => 24, 'align' => 'left'],
        ['label' => 'Stok Saat Ini', 'width' => 14, 'align' => 'center', 'type' => 'num'],
        ['label' => 'Sedang Dipinjam', 'width' => 16, 'align' => 'center', 'type' => 'num'],
        ['label' => 'Total Dipinjam', 'width' => 15, 'align' => 'center', 'type' => 'num'],
    ],
    'rows' => $excelRows,
    'summary' => [
        ['label' => 'Total Seluruh Peminjaman (kali)', 'value' => $totalSemuaPinjam],
        ['label' => 'Judul Pernah Dipinjam', 'value' => $judulPernahDipinjam . ' dari ' . count($rows) . ' judul'],
        ['label' => 'Buku Paling Sering Dipinjam', 'value' => $bukuTerpopuler],
    ],
]);
