<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
$nama_user = $_SESSION['nama'] ?? 'Pengguna';
$inisial = inisial_nama($nama_user);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($judul_halaman ?? 'Libriva') ?> - Libriva</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>

<div class="app-layout">
  <aside class="app-sidebar" id="appSidebar">
    <div>
      <a href="<?= $role === 'petugas' ? 'index.php' : 'buku.php' ?>" class="sidebar-brand">
        <div class="brand-badge-icon"><i class="bi bi-book-half"></i></div>
        <div>
          <div class="fw-bold fs-5 lh-1 text-white">Libriva</div>
          <div class="small mt-1" style="color: var(--sidebar-muted); font-size: 0.74rem;">Perpustakaan IF1B</div>
        </div>
      </a>

      <?php if ($role === 'petugas'): ?>
        <div class="sidebar-nav-label">Menu Utama</div>
        <ul class="sidebar-nav">
          <li>
            <a href="index.php" class="sidebar-link <?= $halaman_aktif === 'index.php' ? 'active' : '' ?>">
              <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
            </a>
          </li>
        </ul>

        <div class="sidebar-nav-label">Data Master</div>
        <ul class="sidebar-nav">
          <li>
            <a href="buku.php" class="sidebar-link <?= $halaman_aktif === 'buku.php' ? 'active' : '' ?>">
              <i class="bi bi-journal-bookmark-fill"></i><span>Katalog Buku</span>
            </a>
          </li>
          <li>
            <a href="kategori.php" class="sidebar-link <?= $halaman_aktif === 'kategori.php' ? 'active' : '' ?>">
              <i class="bi bi-tags-fill"></i><span>Kategori Buku</span>
            </a>
          </li>
          <li>
            <a href="anggota.php" class="sidebar-link <?= $halaman_aktif === 'anggota.php' ? 'active' : '' ?>">
              <i class="bi bi-people-fill"></i><span>Data Anggota</span>
            </a>
          </li>
        </ul>

        <div class="sidebar-nav-label">Transaksi &amp; Laporan</div>
        <ul class="sidebar-nav">
          <li>
            <a href="peminjaman.php" class="sidebar-link <?= $halaman_aktif === 'peminjaman.php' ? 'active' : '' ?>">
              <i class="bi bi-arrow-left-right"></i><span>Peminjaman</span>
            </a>
          </li>
          <li>
            <a href="laporan.php" class="sidebar-link <?= $halaman_aktif === 'laporan.php' ? 'active' : '' ?>">
              <i class="bi bi-file-earmark-bar-graph-fill"></i><span>Laporan</span>
            </a>
          </li>
        </ul>
      <?php else: ?>
        <div class="sidebar-nav-label">Menu Anggota</div>
        <ul class="sidebar-nav">
          <li>
            <a href="buku.php" class="sidebar-link <?= $halaman_aktif === 'buku.php' ? 'active' : '' ?>">
              <i class="bi bi-journal-bookmark-fill"></i><span>Katalog Buku</span>
            </a>
          </li>
          <li>
            <a href="peminjaman.php" class="sidebar-link <?= $halaman_aktif === 'peminjaman.php' ? 'active' : '' ?>">
              <i class="bi bi-clock-history"></i><span>Pinjaman Saya</span>
            </a>
          </li>
        </ul>
      <?php endif; ?>
    </div>

    <div class="sidebar-user-card">
      <div class="d-flex align-items-center gap-2 mb-2">
        <div class="avatar-circle"><?= e($inisial) ?></div>
        <div class="min-w-0">
          <div class="fw-bold text-white text-truncate small"><?= e($nama_user) ?></div>
          <span class="badge rounded-pill bg-white text-dark" style="font-size: 0.68rem;">
            <?= $role === 'petugas' ? 'Petugas' : 'Anggota' ?>
          </span>
        </div>
      </div>
      <a href="logout.php" class="btn btn-sm btn-outline-light w-100 mt-1" onclick="return confirm('Yakin ingin keluar?')">
        <i class="bi bi-box-arrow-right me-1"></i>Keluar
      </a>
    </div>
  </aside>

  <div class="app-main">
    <header class="app-topbar">
      <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-soft-pink btn-sm mobile-menu-btn" onclick="document.getElementById('appSidebar').classList.toggle('open')">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div>
          <h1 class="fs-5 fw-bold mb-0"><?= e($judul_halaman ?? 'Libriva') ?></h1>
          <div class="small text-muted"><?= e($subjudul_halaman ?? 'Perpustakaan Kelas IF1B') ?></div>
        </div>
      </div>

      <form action="buku.php" method="get" class="d-none d-md-flex" style="width: 300px;">
        <div class="input-group input-group-sm">
          <input type="text" name="cari" class="form-control" placeholder="Cari buku, penulis, kode..." value="<?= e($_GET['cari'] ?? '') ?>">
          <button class="btn btn-pink" type="submit"><i class="bi bi-search"></i></button>
        </div>
      </form>
    </header>

    <main class="app-content">
      <?php if (isset($_SESSION['pesan'])): ?>
        <div class="alert alert-<?= e($_SESSION['pesan']['tipe']) ?> alert-dismissible fade show" role="alert">
          <?= e($_SESSION['pesan']['isi']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['pesan']); ?>
      <?php endif; ?>
