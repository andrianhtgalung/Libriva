<?php
require_once __DIR__ . '/../config/config.php';
require_pengguna();

$pdo = db();
$pengguna = current_pengguna();
$idAkun = (int) $pengguna['id'];
$idAnggota = (int) $pengguna['id_anggota'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('user/profil.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $kelas = APP_CLASS;
        $noHp = trim((string) ($_POST['no_hp'] ?? ''));

        if ($nama === '' || $noHp === '') {
            set_flash('error', 'Nama dan nomor HP wajib diisi.');
            redirect('user/profil.php');
        }
        if (mb_strlen($nama) > 100 || mb_strlen($noHp) > 20) {
            set_flash('error', 'Panjang data melebihi batas karakter.');
            redirect('user/profil.php');
        }

        $upd = $pdo->prepare('UPDATE anggota SET nama = :nama, kelas = :kelas, no_hp = :no_hp WHERE id_anggota = :id');
        $upd->execute([
            ':nama' => $nama,
            ':kelas' => $kelas,
            ':no_hp' => $noHp,
            ':id' => $idAnggota,
        ]);
        $_SESSION['auth']['nama_lengkap'] = $nama;
        $_SESSION['auth']['kelas'] = $kelas;
        set_flash('success', 'Profil Anda berhasil diperbarui.');
        redirect('user/profil.php');
    }

    if ($action === 'update_password') {
        $lama = (string) ($_POST['password_lama'] ?? '');
        $baru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');

        if ($lama === '' || $baru === '' || $konfirmasi === '') {
            set_flash('error', 'Semua kolom password wajib diisi.');
            redirect('user/profil.php');
        }
        if (strlen($baru) < 6) {
            set_flash('error', 'Password baru minimal 6 karakter.');
            redirect('user/profil.php');
        }
        if ($baru !== $konfirmasi) {
            set_flash('error', 'Konfirmasi password baru tidak cocok.');
            redirect('user/profil.php');
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM akun_pengguna WHERE id_akun = :id');
        $stmt->execute([':id' => $idAkun]);
        $hash = (string) $stmt->fetchColumn();

        if (!verify_and_upgrade_password($pdo, 'akun_pengguna', $idAkun, $lama, $hash)) {
            set_flash('error', 'Password saat ini salah.');
            redirect('user/profil.php');
        }

        $upd = $pdo->prepare('UPDATE akun_pengguna SET password_hash = :hash WHERE id_akun = :id');
        $upd->execute([
            ':hash' => password_hash($baru, PASSWORD_DEFAULT),
            ':id' => $idAkun,
        ]);
        set_flash('success', 'Password akun Anda berhasil diubah.');
        redirect('user/profil.php');
    }
}

$stmtData = $pdo->prepare('SELECT nim, nama, kelas, no_hp FROM anggota WHERE id_anggota = :id');
$stmtData->execute([':id' => $idAnggota]);
$anggota = $stmtData->fetch();

$pageTitle = 'Profil Saya — ' . APP_NAME;
$topbarTitle = 'Profil & Keamanan Akun';
require_once __DIR__ . '/../includes/user_header.php';
?>

<div class="page-header">
  <div>
    <h1>Profil Saya</h1>
    <p>Perbarui informasi kontak atau ubah password login akun anggota Anda.</p>
  </div>
</div>

<div class="grid-equal">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title"><?= svg_icon('user', 'icon') ?> Data Anggota</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('user/profil.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">
        <div class="form-row">
          <div class="form-group">
            <label>NIM</label>
            <input type="text" value="<?= e($anggota['nim'] ?? '') ?>" disabled style="background:var(--bg-subtle);">
          </div>
          <div class="form-group">
            <label>Username</label>
            <input type="text" value="<?= e($pengguna['username']) ?>" disabled style="background:var(--bg-subtle);">
          </div>
        </div>
        <div class="form-group">
          <label for="nama">Nama Lengkap <span class="required">*</span></label>
          <input type="text" id="nama" name="nama" maxlength="100" value="<?= e($anggota['nama'] ?? '') ?>" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Kelas</label>
            <input type="text" value="<?= e(APP_CLASS) ?>" disabled style="background:var(--bg-subtle);">
          </div>
          <div class="form-group">
            <label for="no_hp">No. HP / WhatsApp <span class="required">*</span></label>
            <input type="tel" id="no_hp" name="no_hp" maxlength="20" value="<?= e($anggota['no_hp'] ?? '') ?>" required>
          </div>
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
      <form method="post" action="<?= e(url('user/profil.php')) ?>">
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

<?php require_once __DIR__ . '/../includes/user_footer.php'; ?>
