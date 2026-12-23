<?php
require_once __DIR__ . '/config/config.php';

if (is_admin()) {
    redirect('admin/index.php');
}
if (is_pengguna()) {
    redirect('user/index.php');
}

$pdo = db();
ensure_default_petugas($pdo);
ensure_default_pengguna($pdo);

$roleParam = (string) ($_GET['role'] ?? $_POST['role'] ?? 'pengguna');
if ($roleParam === 'anggota') {
    $roleParam = 'pengguna';
}
$role = in_array($roleParam, ['pengguna', 'admin'], true) ? $roleParam : 'pengguna';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } elseif ($role === 'admin') {
            $stmt = $pdo->prepare(
                'SELECT id_petugas, username, nama_lengkap, password_hash FROM petugas WHERE username = :username LIMIT 1'
            );
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();

            if ($user && verify_and_upgrade_password($pdo, 'petugas', (int) $user['id_petugas'], $password, (string) $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['petugas']);
                $_SESSION['auth'] = [
                    'role' => 'admin',
                    'id' => (int) $user['id_petugas'],
                    'id_petugas' => (int) $user['id_petugas'],
                    'username' => $user['username'],
                    'nama_lengkap' => $user['nama_lengkap'],
                ];
                set_flash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');
                redirect('admin/index.php');
            } else {
                $error = 'Username atau password Admin tidak sesuai.';
            }
        } else {
            $stmt = $pdo->prepare('
                SELECT
                    u.id_akun,
                    u.id_anggota,
                    u.username,
                    u.password_hash,
                    a.nim,
                    a.nama,
                    a.kelas
                FROM akun_pengguna u
                INNER JOIN anggota a ON a.id_anggota = u.id_anggota
                WHERE u.username = :username
                LIMIT 1
            ');
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();

            if ($user && verify_and_upgrade_password($pdo, 'akun_pengguna', (int) $user['id_akun'], $password, (string) $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['petugas']);
                $_SESSION['auth'] = [
                    'role' => 'pengguna',
                    'id' => (int) $user['id_akun'],
                    'id_anggota' => (int) $user['id_anggota'],
                    'nim' => $user['nim'],
                    'kelas' => $user['kelas'],
                    'username' => $user['username'],
                    'nama_lengkap' => $user['nama'],
                ];
                set_flash('success', 'Halo, ' . $user['nama'] . '! Selamat datang di Libriva.');
                redirect('user/index.php');
            } else {
                $error = 'Username atau password Anggota tidak sesuai.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-brand">
      <div class="brand-mark"><?= svg_icon('book-open', 'icon icon-lg') ?></div>
      <h1><?= e(APP_NAME) ?></h1>
      <p>Perpustakaan Kelas <?= e(APP_CLASS) ?></p>
    </div>

    <div class="role-switch" role="tablist" aria-label="Pilih peran login">
      <a
        href="<?= e(url('login.php?role=pengguna')) ?>"
        class="role-tab<?= $role === 'pengguna' ? ' active' : '' ?>"
        role="tab"
        aria-selected="<?= $role === 'pengguna' ? 'true' : 'false' ?>"
      >
        <?= svg_icon('user', 'icon icon-sm') ?>
        <span>Anggota</span>
      </a>
      <a
        href="<?= e(url('login.php?role=admin')) ?>"
        class="role-tab<?= $role === 'admin' ? ' active' : '' ?>"
        role="tab"
        aria-selected="<?= $role === 'admin' ? 'true' : 'false' ?>"
      >
        <?= svg_icon('shield', 'icon icon-sm') ?>
        <span>Admin</span>
      </a>
    </div>

    <?= render_flash() ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert">
        <?= svg_icon('alert-circle', 'icon') ?>
        <div class="alert-body"><?= e($error) ?></div>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php?role=' . $role)) ?>" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="role" value="<?= e($role) ?>">
      <div class="form-group">
        <label for="username">
          <?= $role === 'admin' ? 'Username Admin' : 'Username Anggota' ?>
        </label>
        <input
          type="text"
          id="username"
          name="username"
          value="<?= e($username) ?>"
          placeholder="<?= $role === 'admin' ? 'Masukkan username admin' : 'Masukkan username anggota' ?>"
          required
          autofocus
        >
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          placeholder="Masukkan password"
          required
        >
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%; margin-top:4px; padding:11px;">
        <?= svg_icon('login', 'icon icon-sm') ?>
        <span><?= $role === 'admin' ? 'Masuk sebagai Admin' : 'Masuk sebagai Anggota' ?></span>
      </button>
    </form>

    <?php if ($role === 'pengguna'): ?>
      <div style="text-align:center; margin-top:16px; font-size:0.84rem; color:var(--text-secondary);">
        Belum punya akun anggota? Hubungi <strong>Admin</strong> untuk didaftarkan.
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
