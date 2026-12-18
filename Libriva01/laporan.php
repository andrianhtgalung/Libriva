<?php
require 'config/koneksi.php';
wajib_petugas();

$judul_halaman = 'Laporan';
$subjudul_halaman = 'Rekap peminjaman aktif, riwayat, dan buku paling sering dipinjam';

$dari       = trim($_GET['dari'] ?? '');
$sampai     = trim($_GET['sampai'] ?? '');
$id_anggota = (int)($_GET['id_anggota'] ?? 0);

$daftar_anggota = mysqli_query($koneksi, "SELECT id_anggota, nim, nama FROM anggota ORDER BY nama ASC");

// 1. Daftar buku sedang dipinjam
$sql_aktif = "
    SELECT p.id_pinjam, p.tgl_pinjam, p.tgl_jatuh_tempo,
           a.nim, a.nama AS nama_anggota,
           b.kode_buku, b.judul
    FROM peminjaman p
    JOIN anggota a ON p.id_anggota = a.id_anggota
    JOIN buku b ON p.id_buku = b.id_buku
    WHERE p.status = 'Dipinjam'
";
$params_aktif = [];
$types_aktif  = '';

if ($dari !== '') {
    $sql_aktif .= " AND p.tgl_pinjam >= ?";
    $params_aktif[] = $dari;
    $types_aktif .= 's';
}
if ($sampai !== '') {
    $sql_aktif .= " AND p.tgl_pinjam <= ?";
    $params_aktif[] = $sampai;
    $types_aktif .= 's';
}
if ($id_anggota > 0) {
    $sql_aktif .= " AND p.id_anggota = ?";
    $params_aktif[] = $id_anggota;
    $types_aktif .= 'i';
}
$sql_aktif .= " ORDER BY p.tgl_jatuh_tempo ASC";

$data_aktif = [];
$stmt_aktif = mysqli_prepare($koneksi, $sql_aktif);
if ($stmt_aktif) {
    if (!empty($params_aktif)) {
        mysqli_stmt_bind_param($stmt_aktif, $types_aktif, ...$params_aktif);
    }
    mysqli_stmt_execute($stmt_aktif);
    $res = mysqli_stmt_get_result($stmt_aktif);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $data_aktif[] = $r;
        }
    }
}

// 2. Riwayat peminjaman per anggota / periode
$sql_riwayat = "
    SELECT p.id_pinjam, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status,
           a.nim, a.nama AS nama_anggota,
           b.kode_buku, b.judul
    FROM peminjaman p
    JOIN anggota a ON p.id_anggota = a.id_anggota
    JOIN buku b ON p.id_buku = b.id_buku
    WHERE 1=1
";
$params_riwayat = [];
$types_riwayat  = '';

if ($dari !== '') {
    $sql_riwayat .= " AND p.tgl_pinjam >= ?";
    $params_riwayat[] = $dari;
    $types_riwayat .= 's';
}
if ($sampai !== '') {
    $sql_riwayat .= " AND p.tgl_pinjam <= ?";
    $params_riwayat[] = $sampai;
    $types_riwayat .= 's';
}
if ($id_anggota > 0) {
    $sql_riwayat .= " AND p.id_anggota = ?";
    $params_riwayat[] = $id_anggota;
    $types_riwayat .= 'i';
}
$sql_riwayat .= " ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC";

$data_riwayat = [];
$stmt_riwayat = mysqli_prepare($koneksi, $sql_riwayat);
if ($stmt_riwayat) {
    if (!empty($params_riwayat)) {
        mysqli_stmt_bind_param($stmt_riwayat, $types_riwayat, ...$params_riwayat);
    }
    mysqli_stmt_execute($stmt_riwayat);
    $res = mysqli_stmt_get_result($stmt_riwayat);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $data_riwayat[] = $r;
        }
    }
}

// 3. Rekap jumlah peminjaman per buku (aman untuk MySQL 8 ONLY_FULL_GROUP_BY)
$sql_per_buku = "
    SELECT b.id_buku, b.kode_buku, b.judul, b.penulis, k.nama_kategori,
           COUNT(p.id_pinjam) AS jumlah_pinjam
    FROM buku b
    JOIN kategori_buku k ON b.id_kategori = k.id_kategori
    LEFT JOIN peminjaman p ON b.id_buku = p.id_buku
";
$join_filter = [];
$params_buku = [];
$types_buku  = '';

if ($dari !== '') {
    $join_filter[] = "p.tgl_pinjam >= ?";
    $params_buku[] = $dari;
    $types_buku .= 's';
}
if ($sampai !== '') {
    $join_filter[] = "p.tgl_pinjam <= ?";
    $params_buku[] = $sampai;
    $types_buku .= 's';
}
if ($id_anggota > 0) {
    $join_filter[] = "p.id_anggota = ?";
    $params_buku[] = $id_anggota;
    $types_buku .= 'i';
}
if (!empty($join_filter)) {
    $sql_per_buku .= " AND " . implode(" AND ", $join_filter);
}
$sql_per_buku .= "
    GROUP BY b.id_buku, b.kode_buku, b.judul, b.penulis, k.nama_kategori
    ORDER BY jumlah_pinjam DESC, b.judul ASC
";

$rekap_buku_rows = [];
$total_semua_pinjam = 0;
$stmt_buku = mysqli_prepare($koneksi, $sql_per_buku);
if ($stmt_buku) {
    if (!empty($params_buku)) {
        mysqli_stmt_bind_param($stmt_buku, $types_buku, ...$params_buku);
    }
    mysqli_stmt_execute($stmt_buku);
    $res = mysqli_stmt_get_result($stmt_buku);
    if ($res) {
        while ($rb = mysqli_fetch_assoc($res)) {
            $rekap_buku_rows[] = $rb;
            $total_semua_pinjam += (int)$rb['jumlah_pinjam'];
        }
    }
}

include 'layout/header.php';
?>

<!-- Filter Periode & Anggota -->
<div class="surface-card p-3 p-md-4 mb-4 d-print-none">
  <form method="get" class="row g-2 align-items-end">
    <div class="col-sm-4 col-md-3">
      <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
      <input type="date" name="dari" class="form-control form-control-sm" value="<?= e($dari) ?>">
    </div>
    <div class="col-sm-4 col-md-3">
      <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
      <input type="date" name="sampai" class="form-control form-control-sm" value="<?= e($sampai) ?>">
    </div>
    <div class="col-sm-4 col-md-3">
      <label class="form-label small fw-semibold mb-1">Anggota</label>
      <select name="id_anggota" class="form-select form-select-sm">
        <option value="0">Semua Anggota</option>
        <?php if ($daftar_anggota): while ($a = mysqli_fetch_assoc($daftar_anggota)): ?>
          <option value="<?= $a['id_anggota'] ?>" <?= $id_anggota === (int)$a['id_anggota'] ? 'selected' : '' ?>>
            <?= e($a['nama']) ?> (<?= e($a['nim']) ?>)
          </option>
        <?php endwhile; endif; ?>
      </select>
    </div>
    <div class="col-auto d-flex gap-2">
      <button type="submit" class="btn btn-sm btn-pink"><i class="bi bi-funnel"></i> Tampilkan</button>
      <?php if ($dari !== '' || $sampai !== '' || $id_anggota > 0): ?>
        <a href="laporan.php" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
      <button type="button" onclick="window.print()" class="btn btn-sm btn-soft-pink">
        <i class="bi bi-printer"></i> Cetak
      </button>
    </div>
  </form>
</div>

<!-- 1. Daftar Buku Sedang Dipinjam -->
<div class="surface-card p-3 p-md-4 mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h6 class="fw-bold mb-0">1. Daftar Buku Sedang Dipinjam</h6>
    <span class="badge badge-pink py-2 px-3">Total Sedang Dipinjam: <?= count($data_aktif) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>Anggota</th>
          <th>Buku</th>
          <th>Tgl Pinjam</th>
          <th>Jatuh Tempo</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($data_aktif)): ?>
          <tr><td colspan="6" class="text-center text-muted py-3">Data tidak ditemukan</td></tr>
        <?php else: ?>
          <?php $no = 1; foreach ($data_aktif as $row): ?>
            <?php $terlambat = ($row['tgl_jatuh_tempo'] < date('Y-m-d')); ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= e($row['nama_anggota']) ?> <small class="text-muted">(<?= e($row['nim']) ?>)</small></td>
              <td><?= e($row['judul']) ?> <small class="text-muted">(<?= e($row['kode_buku']) ?>)</small></td>
              <td><?= tgl_indo($row['tgl_pinjam']) ?></td>
              <td><?= tgl_indo($row['tgl_jatuh_tempo']) ?></td>
              <td>
                <?php if ($terlambat): ?>
                  <span class="badge bg-danger-subtle text-danger">Terlambat</span>
                <?php else: ?>
                  <span class="badge badge-pink">Aktif</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 2. Riwayat Peminjaman per Anggota / Periode -->
<div class="surface-card p-3 p-md-4 mb-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h6 class="fw-bold mb-0">2. Riwayat Peminjaman per Anggota / Periode</h6>
    <span class="badge badge-pink py-2 px-3">Total Transaksi: <?= count($data_riwayat) ?></span>
  </div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>Anggota</th>
          <th>Buku</th>
          <th>Tgl Pinjam</th>
          <th>Jatuh Tempo</th>
          <th>Tgl Kembali</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($data_riwayat)): ?>
          <tr><td colspan="7" class="text-center text-muted py-3">Data tidak ditemukan</td></tr>
        <?php else: ?>
          <?php $no = 1; foreach ($data_riwayat as $row): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= e($row['nama_anggota']) ?> <small class="text-muted">(<?= e($row['nim']) ?>)</small></td>
              <td><?= e($row['judul']) ?></td>
              <td><?= tgl_indo($row['tgl_pinjam']) ?></td>
              <td><?= tgl_indo($row['tgl_jatuh_tempo']) ?></td>
              <td><?= tgl_indo($row['tgl_kembali']) ?></td>
              <td>
                <?php if ($row['status'] === 'Kembali'): ?>
                  <span class="badge bg-success-subtle text-success">Kembali</span>
                <?php else: ?>
                  <span class="badge badge-pink">Dipinjam</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 3. Rekap Jumlah Peminjaman per Buku -->
<div class="surface-card p-3 p-md-4">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h6 class="fw-bold mb-0">3. Rekap Jumlah Peminjaman per Buku (Paling Sering Dipinjam)</h6>
    <span class="badge badge-pink py-2 px-3">Total Peminjaman: <?= $total_semua_pinjam ?> kali</span>
  </div>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>Kode</th>
          <th>Judul Buku</th>
          <th>Penulis</th>
          <th>Kategori</th>
          <th>Jumlah Dipinjam</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rekap_buku_rows)): ?>
          <tr><td colspan="6" class="text-center text-muted py-3">Data tidak ditemukan</td></tr>
        <?php else: ?>
          <?php $no = 1; foreach ($rekap_buku_rows as $rb): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td class="fw-semibold"><?= e($rb['kode_buku']) ?></td>
              <td><?= e($rb['judul']) ?></td>
              <td><?= e($rb['penulis']) ?></td>
              <td><?= e($rb['nama_kategori']) ?></td>
              <td><span class="badge badge-pink"><?= (int)$rb['jumlah_pinjam'] ?> kali</span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'layout/footer.php'; ?>
