<?php
require_once __DIR__ . '/../config/config.php';
require_pengguna();

$pdo = db();
$pengguna = current_pengguna();
$idAnggota = (int) $pengguna['id_anggota'];

// Ringkasan KPI pribadi anggota
$stmtKpi = $pdo->prepare("
    SELECT
        (SELECT COUNT(*) FROM peminjaman WHERE id_anggota = :id1 AND status = 'Dipinjam') AS aktif,
        (SELECT COUNT(*) FROM peminjaman WHERE id_anggota = :id2 AND status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE()) AS terlambat,
        (SELECT COUNT(*) FROM peminjaman WHERE id_anggota = :id3 AND status = 'Kembali') AS kembali,
        (SELECT COUNT(*) FROM buku WHERE stok > 0) AS judul_tersedia
");
$stmtKpi->execute([
    ':id1' => $idAnggota,
    ':id2' => $idAnggota,
    ':id3' => $idAnggota,
]);
$kpi = $stmtKpi->fetch();

// Peminjaman aktif milik pengguna ini
$stmtActive = $pdo->prepare("
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.status,
        p.catatan,
        b.id_buku,
        b.kode_buku,
        b.judul,
        b.penulis,
        k.nama_kategori
    FROM peminjaman p
    INNER JOIN buku b ON b.id_buku = p.id_buku
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    WHERE p.id_anggota = :id AND p.status = 'Dipinjam'
    ORDER BY p.tgl_jatuh_tempo ASC
");
$stmtActive->execute([':id' => $idAnggota]);
$activeLoans = $stmtActive->fetchAll();

// Rekomendasi buku populer yang sedang tersedia
$recommended = $pdo->query("
    SELECT
        b.id_buku,
        b.kode_buku,
        b.judul,
        b.penulis,
        b.stok,
        k.nama_kategori,
        COUNT(p.id_pinjam) AS total_pinjam
    FROM buku b
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    LEFT JOIN peminjaman p ON p.id_buku = b.id_buku
    WHERE b.stok > 0
    GROUP BY b.id_buku, b.kode_buku, b.judul, b.penulis, b.stok, k.nama_kategori
    ORDER BY total_pinjam DESC, b.judul ASC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard Anggota — ' . APP_NAME;
$topbarTitle = 'Dashboard Pengguna';
require_once __DIR__ . '/../includes/user_header.php';
?>

<div class="page-header">
  <div>
    <h1>Halo, <?= e($pengguna['nama_lengkap']) ?></h1>
    <p>NIM <strong><?= e($pengguna['nim']) ?></strong> • Kelas <strong><?= e($pengguna['kelas']) ?></strong> — Pantau pinjaman aktif dan cari koleksi buku kelas.</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-primary" href="<?= e(url('user/katalog.php')) ?>">
      <?= svg_icon('search', 'icon icon-sm') ?>
      <span>Cari Buku</span>
    </a>
    <a class="btn btn-secondary" href="<?= e(url('user/riwayat.php')) ?>">
      <?= svg_icon('clock', 'icon icon-sm') ?>
      <span>Riwayat Saya</span>
    </a>
  </div>
</div>

<?php if ((int) $kpi['terlambat'] > 0): ?>
  <div class="alert alert-warning">
    <?= svg_icon('alert-triangle', 'icon') ?>
    <div class="alert-body">
      Anda memiliki <strong><?= e($kpi['terlambat']) ?> buku</strong> yang melewati tanggal jatuh tempo. Mohon segera kembalikan ke Petugas Perpustakaan Kelas.
    </div>
  </div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat-card">
    <div>
      <div class="stat-label">Sedang Saya Pinjam</div>
      <div class="stat-value"><?= e($kpi['aktif']) ?></div>
      <div class="stat-hint">Buku aktif di tangan Anda</div>
    </div>
    <div class="stat-icon amber"><?= svg_icon('clock', 'icon icon-lg') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Lewat Jatuh Tempo</div>
      <div class="stat-value <?= (int) $kpi['terlambat'] > 0 ? 'text-danger' : '' ?>"><?= e($kpi['terlambat']) ?></div>
      <div class="stat-hint"><?= (int) $kpi['terlambat'] > 0 ? 'Segera dikembalikan' : 'Aman & tepat waktu' ?></div>
    </div>
    <div class="stat-icon <?= (int) $kpi['terlambat'] > 0 ? 'red' : 'green' ?>">
      <?= svg_icon((int) $kpi['terlambat'] > 0 ? 'alert-triangle' : 'check-circle', 'icon icon-lg') ?>
    </div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Sudah Dikembalikan</div>
      <div class="stat-value"><?= e($kpi['kembali']) ?></div>
      <div class="stat-hint">Riwayat selesai</div>
    </div>
    <div class="stat-icon green"><?= svg_icon('check-circle', 'icon icon-lg') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Judul Buku Tersedia</div>
      <div class="stat-value"><?= e($kpi['judul_tersedia']) ?></div>
      <div class="stat-hint">Siap dipinjam melalui petugas</div>
    </div>
    <div class="stat-icon"><?= svg_icon('books', 'icon icon-lg') ?></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?= svg_icon('book', 'icon') ?> Buku yang Sedang Saya Pinjam</h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('user/riwayat.php')) ?>">Lihat Riwayat &rarr;</a>
    </div>
    <?php if (empty($activeLoans)): ?>
      <div class="empty-state">
        <?= svg_icon('check-circle', 'icon') ?>
        <h3>Tidak ada pinjaman aktif</h3>
        <p>Saat ini Anda tidak sedang meminjam buku. Cek katalog untuk mencari bacaan menarik!</p>
        <a class="btn btn-primary btn-sm" href="<?= e(url('user/katalog.php')) ?>">Jelajahi Katalog</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Buku</th>
              <th>Tgl Pinjam</th>
              <th>Jatuh Tempo</th>
              <th class="text-center">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($activeLoans as $loan): ?>
              <?php $late = is_terlambat($loan['status'], $loan['tgl_jatuh_tempo']); ?>
              <tr>
                <td>
                  <div class="cell-primary">
                    <a href="<?= e(url('buku_detail.php?id=' . (int) $loan['id_buku'])) ?>" style="color:inherit;">
                      <?= e($loan['judul']) ?>
                    </a>
                  </div>
                  <div class="cell-sub"><span class="code-chip"><?= e($loan['kode_buku']) ?></span> • <?= e($loan['penulis']) ?></div>
                </td>
                <td class="nowrap"><?= e(format_tanggal($loan['tgl_pinjam'])) ?></td>
                <td class="nowrap"><?= e(format_tanggal($loan['tgl_jatuh_tempo'])) ?></td>
                <td class="text-center nowrap">
                  <?php if ($late): ?>
                    <span class="badge badge-danger">Terlambat <?= e(hari_terlambat($loan['tgl_jatuh_tempo'])) ?> hari</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Dipinjam</span>
                  <?php endif; ?>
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
      <h2 class="card-title"><?= svg_icon('books', 'icon') ?> Rekomendasi Tersedia</h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('user/katalog.php')) ?>">Semua &rarr;</a>
    </div>
    <div class="card-body">
      <?php if (empty($recommended)): ?>
        <div class="empty-state" style="padding:20px 10px;">
          <?= svg_icon('book', 'icon') ?>
          <h3>Semua stok sedang dipinjam</h3>
          <p>Cek kembali nanti saat buku sudah dikembalikan.</p>
        </div>
      <?php else: ?>
        <div class="rank-list">
          <?php foreach ($recommended as $b): ?>
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding-bottom:10px; border-bottom:1px dashed var(--border);">
              <div style="min-width:0;">
                <div class="rank-title">
                  <a href="<?= e(url('buku_detail.php?id=' . (int) $b['id_buku'])) ?>" style="color:inherit;">
                    <?= e($b['judul']) ?>
                  </a>
                </div>
                <div class="cell-sub"><?= e($b['kode_buku']) ?> • <?= e($b['nama_kategori']) ?></div>
              </div>
              <span class="badge badge-success">Stok <?= e($b['stok']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="alert alert-info" style="margin-top:16px; margin-bottom:0;">
        <?= svg_icon('info', 'icon') ?>
        <div class="alert-body" style="font-size:0.84rem;">
          Untuk meminjam atau mengembalikan buku, cukup sebutkan <strong>kode buku</strong> kepada Admin / Petugas Perpustakaan Kelas.
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
