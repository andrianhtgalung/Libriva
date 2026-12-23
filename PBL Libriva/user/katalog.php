<?php
require_once __DIR__ . '/../config/config.php';
require_pengguna();

$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
$kategoriId = (int) ($_GET['kategori'] ?? 0);
$ketersediaan = (string) ($_GET['status'] ?? '');

$categories = $pdo->query(
    'SELECT id_kategori, nama_kategori FROM kategori_buku ORDER BY nama_kategori ASC'
)->fetchAll();

$sql = "
    SELECT
        b.id_buku,
        b.kode_buku,
        b.judul,
        b.penulis,
        b.tahun,
        b.stok,
        k.nama_kategori,
        COALESCE(p.aktif, 0) AS sedang_dipinjam
    FROM buku b
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    LEFT JOIN (
        SELECT id_buku, COUNT(*) AS aktif
        FROM peminjaman
        WHERE status = 'Dipinjam'
        GROUP BY id_buku
    ) p ON p.id_buku = b.id_buku
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= ' AND (b.judul LIKE :q1 OR b.penulis LIKE :q2 OR b.kode_buku LIKE :q3 OR k.nama_kategori LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($kategoriId > 0) {
    $sql .= ' AND b.id_kategori = :kategori';
    $params[':kategori'] = $kategoriId;
}
if ($ketersediaan === 'tersedia') {
    $sql .= ' AND b.stok > 0';
} elseif ($ketersediaan === 'habis') {
    $sql .= ' AND b.stok <= 0';
}
$sql .= ' ORDER BY b.judul ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$hasFilter = ($q !== '' || $kategoriId > 0 || $ketersediaan !== '');
$pageTitle = 'Katalog Buku — ' . APP_NAME;
$topbarTitle = 'Katalog & Ketersediaan Buku';
require_once __DIR__ . '/../includes/user_header.php';
?>

<div class="page-header">
  <div>
    <h1>Katalog Buku Kelas</h1>
    <p>Cari koleksi berdasarkan judul, penulis, kode buku, atau kategori (mode hanya lihat).</p>
  </div>
</div>

<div class="card">
  <div class="card-body tight">
    <form class="filter-bar" method="get" action="<?= e(url('user/katalog.php')) ?>">
      <div class="filter-field wide">
        <label for="q">Cari Buku</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Judul, penulis, kode buku, atau kategori...">
      </div>
      <div class="filter-field">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $kat): ?>
            <option value="<?= e($kat['id_kategori']) ?>" <?= $kategoriId === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
              <?= e($kat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-field">
        <label for="status">Ketersediaan</label>
        <select id="status" name="status">
          <option value="">Semua Status</option>
          <option value="tersedia" <?= $ketersediaan === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
          <option value="habis" <?= $ketersediaan === 'habis' ? 'selected' : '' ?>>Sedang Habis</option>
        </select>
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon('search', 'icon icon-sm') ?> Cari
        </button>
        <?php if ($hasFilter): ?>
          <a class="btn btn-secondary" href="<?= e(url('user/katalog.php')) ?>">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="toolbar">
  <span class="badge badge-neutral"><?= count($books) ?> judul ditemukan</span>
  <div class="view-toggle" role="group" aria-label="Pilih tampilan">
    <button type="button" data-view-mode="table" class="active">
      <?= svg_icon('list', 'icon icon-sm') ?> <span>Tabel</span>
    </button>
    <button type="button" data-view-mode="grid">
      <?= svg_icon('grid', 'icon icon-sm') ?> <span>Kartu</span>
    </button>
  </div>
</div>

<?php if (empty($books)): ?>
  <div class="card">
    <div class="empty-state">
      <?= svg_icon('search', 'icon') ?>
      <h3>Buku tidak ditemukan</h3>
      <p>Ubah kata kunci pencarian atau filter kategori untuk melihat koleksi lainnya.</p>
      <?php if ($hasFilter): ?>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('user/katalog.php')) ?>">Tampilkan Semua</a>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="card" id="catalogTableView">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Judul &amp; Penulis</th>
            <th>Kategori</th>
            <th class="text-center">Tahun</th>
            <th class="text-center">Stok Tersedia</th>
            <th class="text-center">Status</th>
            <th class="text-right">Detail</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($books as $b): ?>
            <?php $stok = (int) $b['stok']; ?>
            <tr>
              <td class="nowrap"><span class="code-chip"><?= e($b['kode_buku']) ?></span></td>
              <td>
                <div class="cell-primary"><?= e($b['judul']) ?></div>
                <div class="cell-sub"><?= e($b['penulis']) ?></div>
              </td>
              <td><span class="badge badge-neutral"><?= e($b['nama_kategori']) ?></span></td>
              <td class="text-center nowrap"><?= e($b['tahun']) ?></td>
              <td class="text-center nowrap">
                <strong><?= e($stok) ?></strong>
                <?php if ((int) $b['sedang_dipinjam'] > 0): ?>
                  <div class="cell-sub"><?= e($b['sedang_dipinjam']) ?> dipinjam</div>
                <?php endif; ?>
              </td>
              <td class="text-center nowrap">
                <?php if ($stok > 0): ?>
                  <span class="badge badge-success">Tersedia</span>
                <?php else: ?>
                  <span class="badge badge-danger">Habis</span>
                <?php endif; ?>
              </td>
              <td class="text-right nowrap">
                <a class="btn btn-soft btn-sm" href="<?= e(url('buku_detail.php?id=' . (int) $b['id_buku'])) ?>">
                  <?= svg_icon('eye', 'icon icon-sm') ?> <span>Lihat</span>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="book-grid hidden" id="catalogCardView">
    <?php foreach ($books as $b): ?>
      <?php $stok = (int) $b['stok']; ?>
      <article class="book-card">
        <div class="book-card-top">
          <span class="code-chip"><?= e($b['kode_buku']) ?></span>
          <?php if ($stok > 0): ?>
            <span class="badge badge-success">Tersedia (<?= e($stok) ?>)</span>
          <?php else: ?>
            <span class="badge badge-danger">Habis</span>
          <?php endif; ?>
        </div>
        <div>
          <h3 class="book-card-title">
            <a href="<?= e(url('buku_detail.php?id=' . (int) $b['id_buku'])) ?>" style="color:inherit;"><?= e($b['judul']) ?></a>
          </h3>
          <div class="book-card-author"><?= e($b['penulis']) ?></div>
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
          <span class="badge badge-neutral"><?= e($b['nama_kategori']) ?></span>
          <span class="badge badge-neutral"><?= e($b['tahun']) ?></span>
        </div>
        <div class="book-card-meta">
          <span><?= (int) $b['sedang_dipinjam'] > 0 ? e($b['sedang_dipinjam']) . ' sedang dipinjam' : 'Tidak ada pinjaman aktif' ?></span>
          <a href="<?= e(url('buku_detail.php?id=' . (int) $b['id_buku'])) ?>" style="font-weight:600;">Detail &rarr;</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
