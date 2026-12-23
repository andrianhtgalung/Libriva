<?php
require_once __DIR__ . '/../config/config.php';
require_pengguna();

$pdo = db();
$pengguna = current_pengguna();
$idAnggota = (int) $pengguna['id_anggota'];

$statusFilter = (string) ($_GET['status'] ?? '');
$tglDari = trim((string) ($_GET['tgl_dari'] ?? ''));
$tglSampai = trim((string) ($_GET['tgl_sampai'] ?? ''));
if ($tglDari !== '' && !is_valid_date($tglDari)) {
    $tglDari = '';
}
if ($tglSampai !== '' && !is_valid_date($tglSampai)) {
    $tglSampai = '';
}

$sql = "
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.tgl_kembali,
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
    WHERE p.id_anggota = :id_anggota
";
$params = [':id_anggota' => $idAnggota];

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

$jmlAktif = 0;
$jmlKembali = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'Dipinjam') {
        $jmlAktif++;
    } else {
        $jmlKembali++;
    }
}

$pageTitle = 'Riwayat Pinjaman Saya — ' . APP_NAME;
$topbarTitle = 'Riwayat Peminjaman Saya';
require_once __DIR__ . '/../includes/user_header.php';
?>

<div class="page-header">
  <div>
    <h1>Riwayat Peminjaman Saya</h1>
    <p>Catatan lengkap buku yang pernah dan sedang Anda pinjam di perpustakaan kelas.</p>
  </div>
</div>

<div class="card">
  <div class="card-body tight">
    <form class="filter-bar" method="get" action="<?= e(url('user/riwayat.php')) ?>">
      <div class="filter-field">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="">Semua Status</option>
          <option value="Dipinjam" <?= $statusFilter === 'Dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
          <option value="Kembali" <?= $statusFilter === 'Kembali' ? 'selected' : '' ?>>Kembali</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="tgl_dari">Dari Tgl Pinjam</label>
        <input type="date" id="tgl_dari" name="tgl_dari" value="<?= e($tglDari) ?>">
      </div>
      <div class="filter-field">
        <label for="tgl_sampai">Sampai Tgl Pinjam</label>
        <input type="date" id="tgl_sampai" name="tgl_sampai" value="<?= e($tglSampai) ?>">
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-primary"><?= svg_icon('filter', 'icon icon-sm') ?> Terapkan</button>
        <?php if ($statusFilter !== '' || $tglDari !== '' || $tglSampai !== ''): ?>
          <a class="btn btn-secondary" href="<?= e(url('user/riwayat.php')) ?>">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="summary-strip">
  <div class="summary-pill">
    <div class="sp-label">Total Transaksi Saya</div>
    <div class="sp-value"><?= count($rows) ?> transaksi</div>
  </div>
  <div class="summary-pill warn">
    <div class="sp-label">Masih Dipinjam</div>
    <div class="sp-value"><?= e($jmlAktif) ?> buku</div>
  </div>
  <div class="summary-pill">
    <div class="sp-label">Sudah Dikembalikan</div>
    <div class="sp-value"><?= e($jmlKembali) ?> buku</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= svg_icon('clock', 'icon') ?> Daftar Riwayat</h2>
    <span class="badge badge-neutral"><?= count($rows) ?> transaksi</span>
  </div>
  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <?= svg_icon('calendar', 'icon') ?>
      <h3>Belum ada riwayat peminjaman</h3>
      <p>Riwayat akan tampil otomatis setelah Admin / Petugas mencatat transaksi pinjaman Anda.</p>
      <a class="btn btn-primary btn-sm" href="<?= e(url('user/katalog.php')) ?>">Cari Buku</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th style="width:50px;">No</th>
            <th>Buku</th>
            <th>Tgl Pinjam</th>
            <th>Jatuh Tempo</th>
            <th>Tgl Kembali</th>
            <th class="text-center">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i => $r): ?>
            <?php $late = is_terlambat($r['status'], $r['tgl_jatuh_tempo']); ?>
            <tr>
              <td class="text-muted"><?= $i + 1 ?></td>
              <td>
                <div class="cell-primary">
                  <a href="<?= e(url('buku_detail.php?id=' . (int) $r['id_buku'])) ?>" style="color:inherit;">
                    <?= e($r['judul']) ?>
                  </a>
                </div>
                <div class="cell-sub">
                  <span class="code-chip"><?= e($r['kode_buku']) ?></span> • <?= e($r['nama_kategori']) ?>
                  <?php if (!empty($r['catatan'])): ?>
                    • <?= e($r['catatan']) ?>
                  <?php endif; ?>
                </div>
              </td>
              <td class="nowrap"><?= e(format_tanggal($r['tgl_pinjam'])) ?></td>
              <td class="nowrap"><?= e(format_tanggal($r['tgl_jatuh_tempo'])) ?></td>
              <td class="nowrap"><?= e(format_tanggal($r['tgl_kembali'])) ?></td>
              <td class="text-center nowrap">
                <?php if ($r['status'] === 'Kembali'): ?>
                  <span class="badge badge-success">Kembali</span>
                <?php elseif ($late): ?>
                  <span class="badge badge-danger">Terlambat <?= e(hari_terlambat($r['tgl_jatuh_tempo'])) ?> hari</span>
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

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
