<?php
$pageTitle = $pageTitle ?? APP_NAME . ' — ' . APP_SUBTITLE;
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
  <header class="public-header">
    <div class="container public-header-inner">
      <a class="brand" href="<?= e(url('index.php')) ?>">
        <span class="brand-mark"><?= svg_icon('book-open', 'icon') ?></span>
        <span class="brand-text">
          <span class="brand-name"><?= e(APP_NAME) ?></span>
          <span class="brand-sub"><?= e(APP_TAGLINE) ?></span>
        </span>
      </a>
      <nav class="public-nav">
        <a class="btn btn-ghost btn-sm" href="<?= e(url(is_admin() ? 'admin/buku.php' : (is_pengguna() ? 'user/katalog.php' : 'login.php'))) ?>">
          <?= svg_icon('books', 'icon icon-sm') ?>
          <span>Katalog Buku</span>
        </a>
        <?php if (is_admin()): ?>
          <a class="btn btn-primary btn-sm" href="<?= e(url('admin/index.php')) ?>">
            <?= svg_icon('dashboard', 'icon icon-sm') ?>
            <span>Panel Admin</span>
          </a>
        <?php elseif (is_pengguna()): ?>
          <a class="btn btn-primary btn-sm" href="<?= e(url('user/index.php')) ?>">
            <?= svg_icon('user', 'icon icon-sm') ?>
            <span>Akun Saya</span>
          </a>
        <?php else: ?>
          <a class="btn btn-primary btn-sm" href="<?= e(url('login.php')) ?>">
            <?= svg_icon('login', 'icon icon-sm') ?>
            <span>Masuk</span>
          </a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
