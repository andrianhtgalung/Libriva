<?php
require_once __DIR__ . '/config/config.php';

if (!is_logged_in()) {
    set_flash('warning', 'Silakan login terlebih dahulu untuk melihat detail buku.');
    redirect('login.php');
}

$backUrl = is_admin() ? 'admin/buku.php' : 'user/katalog.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('warning', 'Buku yang diminta tidak valid.');
    redirect($backUrl);
}

$pdo = db();
$stmt = $pdo->prepare("
    SELECT
        b.*,
        k.nama_kategori,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_buku = b.id_buku AND p.status = 'Dipinjam') AS sedang_dipinjam,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_buku = b.id_buku) AS total_dipinjam
    FROM buku b
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    WHERE b.id_buku = :id
");
$stmt->execute([':id' => $id]);
$book = $stmt->fetch();

if (!$book) {
    set_flash('error', 'Data buku tidak ditemukan.');
    redirect($backUrl);
}

$stok = (int) $book['stok'];
$totalKoleksi = $stok + (int) $book['sedang_dipinjam'];
$pageTitle = $book['judul'] . ' — ' . APP_NAME;
require_once __DIR__ . '/includes/public_header.php';
?>

<main class="public-main">
  <div class="container">
    <div style="margin-bottom:18px;">
      <a class="btn btn-secondary btn-sm" href="<?= e(url($backUrl)) ?>">
        <?= svg_icon('arrow-left', 'icon icon-sm') ?>
        <span>Kembali ke Katalog</span>
      </a>
    </div>

    <div class="card">
      <div class="card-body">
        <div class="detail-grid">
          <div class="book-cover-placeholder" aria-hidden="true">
            <div class="cover-code"><?= e($book['kode_buku']) ?></div>
            <div class="cover-title"><?= e($book['judul']) ?></div>
            <div class="cover-author"><?= e($book['penulis']) ?> • <?= e($book['tahun']) ?></div>
          </div>

          <div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; align-items:center;">
              <span class="code-chip"><?= e($book['kode_buku']) ?></span>
              <span class="badge badge-neutral"><?= e($book['nama_kategori']) ?></span>
              <?php if ($stok > 0): ?>
                <span class="badge badge-success">Tersedia untuk dipinjam</span>
              <?php else: ?>
                <span class="badge badge-danger">Stok sementara habis</span>
              <?php endif; ?>
            </div>

            <h1 style="font-family:var(--font-serif); font-size:1.75rem; color:var(--primary); margin-bottom:6px;">
              <?= e($book['judul']) ?>
            </h1>
            <p style="margin:0 0 18px; color:var(--text-secondary); font-size:1rem;">
              Ditulis oleh <strong><?= e($book['penulis']) ?></strong>
            </p>

            <div class="meta-grid">
              <div class="meta-item">
                <div class="meta-item-label">Stok Tersedia</div>
                <div class="meta-item-value <?= $stok > 0 ? 'text-success' : 'text-danger' ?>">
                  <?= e($stok) ?> eksemplar
                </div>
              </div>
              <div class="meta-item">
                <div class="meta-item-label">Sedang Dipinjam</div>
                <div class="meta-item-value"><?= e($book['sedang_dipinjam']) ?> eksemplar</div>
              </div>
              <div class="meta-item">
                <div class="meta-item-label">Total Koleksi Kelas</div>
                <div class="meta-item-value"><?= e($totalKoleksi) ?> eksemplar</div>
              </div>
              <div class="meta-item">
                <div class="meta-item-label">Tahun Terbit</div>
                <div class="meta-item-value"><?= e($book['tahun']) ?></div>
              </div>
              <div class="meta-item">
                <div class="meta-item-label">Total Kali Dipinjam</div>
                <div class="meta-item-value"><?= e($book['total_dipinjam']) ?> kali</div>
              </div>
            </div>

            <div class="alert alert-info" style="margin-top:22px; margin-bottom:0;">
              <?= svg_icon('info', 'icon') ?>
              <div class="alert-body">
                <?php if ($stok > 0): ?>
                  Buku ini sedang <strong>tersedia</strong>. Untuk meminjam, sebutkan kode buku <strong><?= e($book['kode_buku']) ?></strong> kepada Petugas Perpustakaan Kelas.
                <?php else: ?>
                  Seluruh eksemplar buku ini sedang dipinjam. Silakan cek kembali nanti atau tanyakan estimasi pengembalian kepada Petugas Perpustakaan Kelas.
                <?php endif; ?>
              </div>
            </div>

            <?php if (is_admin()): ?>
              <div style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
                <?php if ($stok > 0): ?>
                  <a class="btn btn-primary btn-sm" href="<?= e(url('admin/peminjaman.php?baru=1&id_buku=' . (int) $book['id_buku'])) ?>">
                    <?= svg_icon('swap', 'icon icon-sm') ?>
                    <span>Catat Peminjaman</span>
                  </a>
                <?php endif; ?>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/buku.php?q=' . urlencode($book['kode_buku']))) ?>">
                  <?= svg_icon('edit', 'icon icon-sm') ?>
                  <span>Kelola di Panel Admin</span>
                </a>
              </div>
            <?php elseif (is_pengguna()): ?>
              <div style="margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;">
                <a class="btn btn-primary btn-sm" href="<?= e(url('user/katalog.php')) ?>">
                  <?= svg_icon('books', 'icon icon-sm') ?>
                  <span>Buka Katalog Anggota</span>
                </a>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('user/riwayat.php')) ?>">
                  <?= svg_icon('clock', 'icon icon-sm') ?>
                  <span>Riwayat Pinjaman Saya</span>
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/public_footer.php'; ?>
