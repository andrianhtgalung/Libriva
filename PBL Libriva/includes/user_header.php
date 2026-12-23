<?php
$pageTitle = $pageTitle ?? 'Panel Pengguna — ' . APP_NAME;
$topbarTitle = $topbarTitle ?? 'Panel Pengguna';
$pengguna = current_pengguna();
$idAnggotaHeader = (int) ($pengguna['id_anggota'] ?? 0);

// Hitung jumlah pinjaman terlambat milik pengguna sendiri
$overdueBadge = 0;
try {
    $stmtBadge = db()->prepare(
        "SELECT COUNT(*) FROM peminjaman WHERE id_anggota = :id AND status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE()"
    );
    $stmtBadge->execute([':id' => $idAnggotaHeader]);
    $overdueBadge = (int) $stmtBadge->fetchColumn();
} catch (Throwable $ignored) {
    $overdueBadge = 0;
}

$inisial = 'U';
if (!empty($pengguna['nama_lengkap'])) {
    $inisial = strtoupper(substr(trim($pengguna['nama_lengkap']), 0, 1));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body>
  <div class="admin-shell">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar" id="adminSidebar" aria-label="Navigasi Pengguna">
      <a class="sidebar-brand" href="<?= e(url('user/index.php')) ?>">
        <span class="brand-mark"><?= svg_icon('book-open', 'icon') ?></span>
        <span class="brand-text">
          <span class="brand-name"><?= e(APP_NAME) ?></span>
          <span class="brand-sub">Anggota <?= e(APP_CLASS) ?></span>
        </span>
      </a>

      <nav class="sidebar-nav">
        <div class="sidebar-label">Menu Anggota</div>
        <a class="sidebar-link<?= is_nav_active('index.php') ?>" href="<?= e(url('user/index.php')) ?>">
          <?= svg_icon('dashboard', 'icon') ?>
          <span>Dashboard Saya</span>
          <?php if ($overdueBadge > 0): ?>
            <span class="badge-pill" title="<?= e($overdueBadge) ?> terlambat"><?= e($overdueBadge) ?></span>
          <?php endif; ?>
        </a>
        <a class="sidebar-link<?= is_nav_active('katalog.php') ?>" href="<?= e(url('user/katalog.php')) ?>">
          <?= svg_icon('books', 'icon') ?>
          <span>Katalog Buku</span>
        </a>
        <a class="sidebar-link<?= is_nav_active('riwayat.php') ?>" href="<?= e(url('user/riwayat.php')) ?>">
          <?= svg_icon('clock', 'icon') ?>
          <span>Riwayat Pinjaman</span>
        </a>

        <div class="sidebar-label">Akun</div>
        <a class="sidebar-link<?= is_nav_active('profil.php') ?>" href="<?= e(url('user/profil.php')) ?>">
          <?= svg_icon('user', 'icon') ?>
          <span>Profil Saya</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-user">
          <div class="sidebar-avatar"><?= e($inisial) ?></div>
          <div style="min-width:0;">
            <div class="sidebar-user-name"><?= e($pengguna['nama_lengkap'] ?? 'Anggota') ?></div>
            <div class="sidebar-user-role">Pengguna • <?= e($pengguna['nim'] ?? '') ?></div>
          </div>
        </div>
        <form action="<?= e(url('logout.php')) ?>" method="post">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-secondary btn-sm" style="width:100%; background:rgba(255,255,255,0.1); border-color:rgba(255,255,255,0.18); color:#fff;">
            <?= svg_icon('logout', 'icon icon-sm') ?>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="admin-content">
      <header class="topbar">
        <div class="topbar-left">
          <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka menu">
            <?= svg_icon('menu', 'icon') ?>
          </button>
          <span class="topbar-title"><?= e($topbarTitle) ?></span>
        </div>
        <div class="topbar-right">
          <a class="btn btn-soft btn-sm no-print" href="<?= e(url('user/katalog.php')) ?>">
            <?= svg_icon('search', 'icon icon-sm') ?>
            <span>Cari Buku</span>
          </a>
        </div>
      </header>

      <main class="admin-main">
        <?= render_flash() ?>
