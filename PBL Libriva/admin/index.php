<?php
require_once __DIR__ . '/../config/config.php';
require_petugas();

$pdo = db();

// Ringkasan KPI
$kpi = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM anggota) AS total_anggota,
        (SELECT COUNT(*) FROM buku) AS total_judul,
        (SELECT COALESCE(SUM(stok), 0) FROM buku) AS total_stok,
        (SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam') AS pinjaman_aktif,
        (SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE()) AS terlambat,
        (SELECT COUNT(*) FROM peminjaman WHERE status = 'Kembali') AS total_kembali
")->fetch();

// Peminjaman aktif terbaru / paling mendesak (urutkan berdasarkan jatuh tempo terdekat)
$activeLoans = $pdo->query("
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.status,
        a.nim,
        a.nama AS nama_anggota,
        a.kelas,
        b.kode_buku,
        b.judul AS judul_buku
    FROM peminjaman p
    INNER JOIN anggota a ON a.id_anggota = p.id_anggota
    INNER JOIN buku b ON b.id_buku = p.id_buku
    WHERE p.status = 'Dipinjam'
    ORDER BY p.tgl_jatuh_tempo ASC, p.id_pinjam DESC
    LIMIT 6
")->fetchAll();

// Top 5 buku paling sering dipinjam
$topBooks = $pdo->query("
    SELECT
        b.id_buku,
        b.kode_buku,
        b.judul,
        b.penulis,
        k.nama_kategori,
        COUNT(p.id_pinjam) AS total_pinjam
    FROM buku b
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    LEFT JOIN peminjaman p ON p.id_buku = b.id_buku
    GROUP BY b.id_buku, b.kode_buku, b.judul, b.penulis, k.nama_kategori
    HAVING total_pinjam > 0
    ORDER BY total_pinjam DESC, b.judul ASC
    LIMIT 5
")->fetchAll();

$maxPinjam = 1;
foreach ($topBooks as $tb) {
    if ((int) $tb['total_pinjam'] > $maxPinjam) {
        $maxPinjam = (int) $tb['total_pinjam'];
    }
}

$pageTitle = 'Dashboard — ' . APP_NAME;
$topbarTitle = 'Dashboard Admin';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-header">
  <div>
    <h1>Ringkasan Perpustakaan <?= e(APP_CLASS) ?></h1>
    <p>Pantau koleksi, ketersediaan stok, peminjaman aktif, dan buku favorit kelas <?= e(APP_CLASS) ?> secara cepat.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-primary" href="<?= e(url('admin/peminjaman.php?baru=1')) ?>">
      <?= svg_icon('plus', 'icon icon-sm') ?>
      <span>Catat Peminjaman</span>
    </a>
    <a class="btn btn-secondary" href="<?= e(url('admin/laporan.php')) ?>">
      <?= svg_icon('chart', 'icon icon-sm') ?>
      <span>Buka Rekap</span>
    </a>
  </div>
</div>

<div class="stat-grid stat-grid-5">
  <div class="stat-card">
    <div>
      <div class="stat-label">Total Anggota</div>
      <div class="stat-value"><?= e($kpi['total_anggota']) ?></div>
      <div class="stat-hint">Mahasiswa terdaftar</div>
    </div>
    <div class="stat-icon blue"><?= svg_icon('users', 'icon icon-lg') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Judul Buku</div>
      <div class="stat-value"><?= e($kpi['total_judul']) ?></div>
      <div class="stat-hint"><?= e($kpi['total_stok']) ?> eksemplar tersedia</div>
    </div>
    <div class="stat-icon"><?= svg_icon('books', 'icon icon-lg') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Sedang Dipinjam</div>
      <div class="stat-value"><?= e($kpi['pinjaman_aktif']) ?></div>
      <div class="stat-hint">Transaksi aktif</div>
    </div>
    <div class="stat-icon amber"><?= svg_icon('clock', 'icon icon-lg') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Lewat Jatuh Tempo</div>
      <div class="stat-value <?= (int) $kpi['terlambat'] > 0 ? 'text-danger' : '' ?>"><?= e($kpi['terlambat']) ?></div>
      <div class="stat-hint"><?= (int) $kpi['terlambat'] > 0 ? 'Perlu tindak lanjut' : 'Semua tepat waktu' ?></div>
    </div>
    <div class="stat-icon <?= (int) $kpi['terlambat'] > 0 ? 'red' : 'green' ?>">
      <?= svg_icon((int) $kpi['terlambat'] > 0 ? 'alert-triangle' : 'check-circle', 'icon icon-lg') ?>
    </div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Sudah Dikembalikan</div>
      <div class="stat-value"><?= e($kpi['total_kembali']) ?></div>
      <div class="stat-hint">Riwayat selesai</div>
    </div>
    <div class="stat-icon green"><?= svg_icon('check-circle', 'icon icon-lg') ?></div>
  </div>
</div>

<div class="card">
  <div class="card-body tight">
    <div class="quick-actions">
      <a class="btn btn-soft btn-sm" href="<?= e(url('admin/peminjaman.php?baru=1')) ?>">
        <?= svg_icon('swap', 'icon icon-sm') ?> Transaksi Pinjam Baru
      </a>
      <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/buku.php?tambah=1')) ?>">
        <?= svg_icon('books', 'icon icon-sm') ?> Tambah Buku
      </a>
      <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/anggota.php?tambah=1')) ?>">
        <?= svg_icon('users', 'icon icon-sm') ?> Tambah Anggota
      </a>
      <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/laporan.php?tab=aktif')) ?>">
        <?= svg_icon('clock', 'icon icon-sm') ?> Rekap Sedang Dipinjam
      </a>
      <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/laporan.php?tab=populer')) ?>">
        <?= svg_icon('chart', 'icon icon-sm') ?> Buku Paling Sering Dipinjam
      </a>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?= svg_icon('clock', 'icon') ?> Peminjaman Aktif</h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/peminjaman.php?filter=Dipinjam')) ?>">Lihat Semua &rarr;</a>
    </div>
    <?php if (empty($activeLoans)): ?>
      <div class="empty-state">
        <?= svg_icon('check-circle', 'icon') ?>
        <h3>Tidak ada peminjaman aktif</h3>
        <p>Semua buku saat ini sudah kembali di rak kelas.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Buku</th>
              <th>Peminjam</th>
              <th>Jatuh Tempo</th>
              <th class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($activeLoans as $loan): ?>
              <?php $late = is_terlambat($loan['status'], $loan['tgl_jatuh_tempo']); ?>
              <tr>
                <td>
                  <div class="cell-primary"><?= e($loan['judul_buku']) ?></div>
                  <div class="cell-sub"><span class="code-chip"><?= e($loan['kode_buku']) ?></span></div>
                </td>
                <td>
                  <div class="cell-primary"><?= e($loan['nama_anggota']) ?></div>
                  <div class="cell-sub"><?= e($loan['nim']) ?> • <?= e($loan['kelas']) ?></div>
                </td>
                <td class="nowrap">
                  <div><?= e(format_tanggal($loan['tgl_jatuh_tempo'])) ?></div>
                  <?php if ($late): ?>
                    <span class="badge badge-danger" style="margin-top:3px;">
                      Terlambat <?= e(hari_terlambat($loan['tgl_jatuh_tempo'])) ?> hari
                    </span>
                  <?php else: ?>
                    <span class="badge badge-warning" style="margin-top:3px;">Dipinjam</span>
                  <?php endif; ?>
                </td>
                <td class="text-right nowrap">
                  <a class="btn btn-soft btn-sm" href="<?= e(url('admin/peminjaman.php?filter=Dipinjam&kembali=' . (int) $loan['id_pinjam'])) ?>">
                    <?= svg_icon('return', 'icon icon-sm') ?>
                    <span>Proses</span>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?= svg_icon('chart', 'icon') ?> Buku Paling Sering Dipinjam</h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/laporan.php?tab=populer')) ?>">Detail &rarr;</a>
    </div>
    <div class="card-body">
      <?php if (empty($topBooks)): ?>
        <div class="empty-state" style="padding:24px 10px;">
          <?= svg_icon('book', 'icon') ?>
          <h3>Belum ada data transaksi</h3>
          <p>Statistik akan muncul otomatis setelah ada peminjaman buku.</p>
        </div>
      <?php else: ?>
        <div class="rank-list">
          <?php foreach ($topBooks as $idx => $tb): ?>
            <?php $pct = max(8, (int) round(((int) $tb['total_pinjam'] / $maxPinjam) * 100)); ?>
            <div>
              <div class="rank-item-head">
                <div class="rank-title">
                  <span class="text-muted" style="margin-right:4px;"><?= $idx + 1 ?>.</span>
                  <?= e($tb['judul']) ?>
                </div>
                <span class="rank-count"><?= e($tb['total_pinjam']) ?>×</span>
              </div>
              <div class="cell-sub" style="margin-bottom:6px;"><?= e($tb['kode_buku']) ?> • <?= e($tb['nama_kategori']) ?></div>
              <div class="progress-track">
                <div class="progress-fill" style="width:<?= $pct ?>%;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
