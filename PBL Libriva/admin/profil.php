<?php
require_once __DIR__ . '/../config/config.php';
require_petugas();

$pdo = db();
$petugas = current_petugas();
$idPetugas = (int) $petugas['id_petugas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('admin/profil.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 100) {
            set_flash('error', 'Nama lengkap wajib diisi (maksimal 100 karakter).');
            redirect('admin/profil.php');
        }
        $stmt = $pdo->prepare('UPDATE petugas SET nama_lengkap = :nama WHERE id_petugas = :id');
        $stmt->execute([':nama' => $nama, ':id' => $idPetugas]);
        $_SESSION['auth']['nama_lengkap'] = $nama;
        if (isset($_SESSION['petugas'])) {
            $_SESSION['petugas']['nama_lengkap'] = $nama;
        }
        set_flash('success', 'Profil petugas berhasil diperbarui.');
        redirect('admin/profil.php');
    }

    if ($action === 'update_password') {
        $lama = (string) ($_POST['password_lama'] ?? '');
        $baru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');

        if ($lama === '' || $baru === '' || $konfirmasi === '') {
            set_flash('error', 'Semua kolom password wajib diisi.');
            redirect('admin/profil.php');
        }
        if (strlen($baru) < 6) {
            set_flash('error', 'Password baru minimal 6 karakter.');
            redirect('admin/profil.php');
        }
        if ($baru !== $konfirmasi) {
            set_flash('error', 'Konfirmasi password baru tidak cocok.');
            redirect('admin/profil.php');
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM petugas WHERE id_petugas = :id');
        $stmt->execute([':id' => $idPetugas]);
        $hash = (string) $stmt->fetchColumn();

        if (!verify_and_upgrade_password($pdo, 'petugas', $idPetugas, $lama, $hash)) {
            set_flash('error', 'Password saat ini salah.');
            redirect('admin/profil.php');
        }

        $upd = $pdo->prepare('UPDATE petugas SET password_hash = :hash WHERE id_petugas = :id');
        $upd->execute([
            ':hash' => password_hash($baru, PASSWORD_DEFAULT),
            ':id' => $idPetugas,
        ]);
        set_flash('success', 'Password berhasil diubah.');
        redirect('admin/profil.php');
    }
}

$pageTitle = 'Akun Petugas — ' . APP_NAME;
$topbarTitle = 'Pengaturan Akun Petugas';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-header">
  <div>
    <h1>Akun Petugas</h1>
    <p>Kelola informasi nama tampilan dan keamanan password petugas perpustakaan kelas.</p>
  </div>
</div>

<div class="grid-equal">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?= svg_icon('user', 'icon') ?> Profil Petugas</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('admin/profil.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="form-group">
          <label>Username</label>
          <input type="text" value="<?= e($petugas['username']) ?>" disabled style="background:var(--bg-subtle);">
          <div class="form-hint">Username digunakan untuk login dan tidak dapat diubah.</div>
        </div>
        <div class="form-group">
          <label for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
          <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="100" value="<?= e($petugas['nama_lengkap']) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Profil</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?= svg_icon('lock', 'icon') ?> Ubah Password</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('admin/profil.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_password">
        <div class="form-group">
          <label for="password_lama">Password Saat Ini <span class="required">*</span></label>
          <input type="password" id="password_lama" name="password_lama" required>
        </div>
        <div class="form-group">
          <label for="password_baru">Password Baru <span class="required">*</span></label>
          <input type="password" id="password_baru" name="password_baru" minlength="6" required>
          <div class="form-hint">Minimal 6 karakter.</div>
        </div>
        <div class="form-group">
          <label for="konfirmasi_password">Konfirmasi Password Baru <span class="required">*</span></label>
          <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="6" required>
        </div>
        <button type="submit" class="btn btn-primary">Perbarui Password</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
