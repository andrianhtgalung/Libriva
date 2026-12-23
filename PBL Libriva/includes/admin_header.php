<?php
$pageTitle = $pageTitle ?? 'Panel Petugas — ' . APP_NAME;
$topbarTitle = $topbarTitle ?? 'Panel Petugas';
$petugas = current_petugas();

// Hitung jumlah pinjaman terlambat untuk badge navigasi
$overdueBadge = 0;
try {
    $overdueBadge = (int) db()->query(
        "SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE()"
    )->fetchColumn();
} catch (Throwable $ignored) {
    $overdueBadge = 0;
}

$inisial = 'P';
if (!empty($petugas['nama_lengkap'])) {
    $inisial = strtoupper(substr(trim($petugas['nama_lengkap']), 0, 1));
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

    <aside class="sidebar" id="adminSidebar" aria-label="Navigasi Petugas">
      <a class="sidebar-brand" href="<?= e(url('admin/index.php')) ?>">
        <span class="brand-mark"><?= svg_icon('book-open', 'icon') ?></span>
        <span class="brand-text">
          <span class="brand-name"><?= e(APP_NAME) ?></span>
          <span class="brand-sub"><?= e(APP_TAGLINE) ?></span>
        </span>
      </a>

      <nav class="sidebar-nav">
        <div class="sidebar-label">Menu Utama</div>
        <a class="sidebar-link<?= is_nav_active('index.php') ?>" href="<?= e(url('admin/index.php')) ?>">
          <?= svg_icon('dashboard', 'icon') ?>
          <span>Dashboard</span>
        </a>
        <a class="sidebar-link<?= is_nav_active('peminjaman.php') ?>" href="<?= e(url('admin/peminjaman.php')) ?>">
          <?= svg_icon('swap', 'icon') ?>
          <span>Peminjaman &amp; Pengembalian</span>
          <?php if ($overdueBadge > 0): ?>
            <span class="badge-pill" title="<?= e($overdueBadge) ?> terlambat"><?= e($overdueBadge) ?></span>
          <?php endif; ?>
        </a>
        <a class="sidebar-link<?= is_nav_active('laporan.php') ?>" href="<?= e(url('admin/laporan.php')) ?>">
          <?= svg_icon('chart', 'icon') ?>
          <span>Rekap &amp; Laporan</span>
        </a>

        <div class="sidebar-label">Data Master</div>
        <a class="sidebar-link<?= is_nav_active('buku.php') ?>" href="<?= e(url('admin/buku.php')) ?>">
          <?= svg_icon('books', 'icon') ?>
          <span>Koleksi Buku</span>
        </a>
        <a class="sidebar-link<?= is_nav_active('kategori.php') ?>" href="<?= e(url('admin/kategori.php')) ?>">
          <?= svg_icon('tag', 'icon') ?>
          <span>Kategori Buku</span>
        </a>
        <a class="sidebar-link<?= is_nav_active('anggota.php') ?>" href="<?= e(url('admin/anggota.php')) ?>">
          <?= svg_icon('users', 'icon') ?>
          <span>Anggota</span>
        </a>

        <div class="sidebar-label">Sistem</div>
        <a class="sidebar-link<?= is_nav_active('profil.php') ?>" href="<?= e(url('admin/profil.php')) ?>">
          <?= svg_icon('shield', 'icon') ?>
          <span>Akun Admin</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-user">
          <div class="sidebar-avatar"><?= e($inisial) ?></div>
          <div style="min-width:0;">
            <div class="sidebar-user-name"><?= e($petugas['nama_lengkap'] ?? 'Admin') ?></div>
            <div class="sidebar-user-role">Admin • @<?= e($petugas['username'] ?? '') ?></div>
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
          <a class="btn btn-soft btn-sm no-print" href="<?= e(url('admin/peminjaman.php?baru=1')) ?>">
            <?= svg_icon('plus', 'icon icon-sm') ?>
            <span>Catat Pinjaman</span>
          </a>
        </div>
      </header>

      <main class="admin-main">
        <?= render_flash() ?>
