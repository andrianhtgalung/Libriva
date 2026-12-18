<?php
require 'config/koneksi.php';

if (isset($_SESSION['role'])) {
    header('Location: ' . ($_SESSION['role'] === 'petugas' ? 'index.php' : 'buku.php'));
    exit;
}

$error = '';
$tab = $_POST['tipe_login'] ?? 'petugas';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($tab === 'petugas') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = mysqli_prepare($koneksi, "SELECT id_admin, nama_lengkap FROM admin WHERE username = ? AND password = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ss', $username, $password);
                mysqli_stmt_execute($stmt);
                $hasil = mysqli_stmt_get_result($stmt);
                $admin = $hasil ? mysqli_fetch_assoc($hasil) : null;

                if ($admin) {
                    $_SESSION['role'] = 'petugas';
                    $_SESSION['id_user'] = $admin['id_admin'];
                    $_SESSION['nama'] = $admin['nama_lengkap'];
                    header('Location: index.php');
                    exit;
                } else {
                    $error = 'Username atau password salah.';
                }
            } else {
                $error = 'Tabel admin belum ada. Pastikan database/db_libriva.sql sudah di-import.';
            }
        }
    } else {
        $nim = trim($_POST['nim'] ?? '');

        if ($nim === '') {
            $error = 'NIM wajib diisi.';
        } else {
            $stmt = mysqli_prepare($koneksi, "SELECT id_anggota, nim, nama FROM anggota WHERE nim = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $nim);
                mysqli_stmt_execute($stmt);
                $hasil = mysqli_stmt_get_result($stmt);
                $anggota = $hasil ? mysqli_fetch_assoc($hasil) : null;

                if ($anggota) {
                    $_SESSION['role'] = 'anggota';
                    $_SESSION['id_user'] = $anggota['id_anggota'];
                    $_SESSION['nama'] = $anggota['nama'];
                    $_SESSION['nim'] = $anggota['nim'];
                    header('Location: buku.php');
                    exit;
                } else {
                    $error = 'NIM tidak ditemukan di data anggota.';
                }
            } else {
                $error = 'Tabel anggota belum ada. Pastikan database/db_libriva.sql sudah di-import.';
            }
        }
    }
}

// Ambil statistik singkat untuk kartu di sisi kiri (aman jika tabel belum terisi)
$stat_buku = 0;
$stat_anggota = 0;
$q1 = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM buku");
if ($q1) { $stat_buku = (int)mysqli_fetch_assoc($q1)['total']; }
$q2 = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM anggota");
if ($q2) { $stat_anggota = (int)mysqli_fetch_assoc($q2)['total']; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Libriva Perpustakaan Kelas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body class="login-body">

<div class="login-wrapper">
  <div class="login-split">
    <!-- Sisi Kiri: Hero Pink seperti versi pertama -->
    <div class="login-hero">
      <div class="d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
          <div class="brand-badge-icon"><i class="bi bi-book-half"></i></div>
          <div>
            <div class="fw-bold fs-5 lh-1">Libriva</div>
            <div class="small opacity-75">Perpustakaan Kelas</div>
          </div>
        </div>
        <span class="polibatam-badge"><i class="bi bi-mortarboard-fill"></i> Polibatam &middot; IF1B</span>
      </div>

      <div>
        <h2 class="fw-bold mb-2">Kelola Buku Kelas Lebih Rapi &amp; Praktis</h2>
        <p class="small opacity-75 mb-0">
          Catat data anggota, katalog buku, transaksi peminjaman dan pengembalian, serta pantau rekap laporan kelas dalam satu tempat.
        </p>
      </div>

      <div class="row g-2">
        <div class="col-6">
          <div class="hero-stat-box">
            <div class="fs-4 fw-bold"><?= $stat_buku ?></div>
            <div class="small opacity-75">Judul Buku</div>
          </div>
        </div>
        <div class="col-6">
          <div class="hero-stat-box">
            <div class="fs-4 fw-bold"><?= $stat_anggota ?></div>
            <div class="small opacity-75">Anggota Kelas</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Sisi Kanan: Form Login -->
    <div class="login-form-panel">
      <h4 class="fw-bold mb-1">Selamat Datang</h4>
      <p class="text-muted small mb-4">Pilih peran lalu masuk ke akun Libriva</p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
      <?php endif; ?>

      <ul class="nav nav-pills nav-fill mb-3 p-1 rounded-3" style="background-color: var(--pink-soft);" role="tablist">
        <li class="nav-item">
          <button class="nav-link <?= $tab === 'petugas' ? 'active' : '' ?>"
                  style="<?= $tab === 'petugas' ? 'background: linear-gradient(135deg, #ec4899, #be185d); color: #fff;' : 'color: var(--pink-dark);' ?>"
                  data-bs-toggle="pill" data-bs-target="#tab-petugas" type="button">
            Petugas
          </button>
        </li>
        <li class="nav-item">
          <button class="nav-link <?= $tab === 'anggota' ? 'active' : '' ?>"
                  style="<?= $tab === 'anggota' ? 'background: linear-gradient(135deg, #ec4899, #be185d); color: #fff;' : 'color: var(--pink-dark);' ?>"
                  data-bs-toggle="pill" data-bs-target="#tab-anggota" type="button">
            Anggota / Mahasiswa
          </button>
        </li>
      </ul>

      <div class="tab-content">
        <div class="tab-pane fade <?= $tab === 'petugas' ? 'show active' : '' ?>" id="tab-petugas">
          <form method="post">
            <input type="hidden" name="tipe_login" value="petugas">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Username <span class="text-danger">*</span></label>
              <input type="text" name="username" class="form-control" placeholder="Masukkan username" required value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
              <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-pink w-100 py-2">Masuk sebagai Petugas</button>
          </form>
          <div class="text-center text-muted small mt-3">
            Akun uji: <code>admin</code> / <code>admin123</code>
          </div>
        </div>

        <div class="tab-pane fade <?= $tab === 'anggota' ? 'show active' : '' ?>" id="tab-anggota">
          <form method="post">
            <input type="hidden" name="tipe_login" value="anggota">
            <div class="mb-3">
              <label class="form-label small fw-semibold">NIM Mahasiswa <span class="text-danger">*</span></label>
              <input type="text" name="nim" class="form-control" placeholder="Contoh: 3312601037" required value="<?= e($_POST['nim'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-pink w-100 py-2">Masuk sebagai Anggota</button>
          </form>
          <div class="text-center text-muted small mt-3">
            Contoh NIM: <code>3312601037</code>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.querySelectorAll('[data-bs-toggle="pill"]').forEach(function(btn) {
    btn.addEventListener('shown.bs.tab', function() {
      document.querySelectorAll('[data-bs-toggle="pill"]').forEach(function(b) {
        if (b.classList.contains('active')) {
          b.style.background = 'linear-gradient(135deg, #ec4899, #be185d)';
          b.style.color = '#fff';
        } else {
          b.style.background = 'transparent';
          b.style.color = 'var(--pink-dark)';
        }
      });
    });
  });
</script>
</body>
</html>
