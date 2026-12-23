<?php
require_once __DIR__ . '/../config/config.php';
require_petugas();

$pdo = db();

// Proses aksi POST (Create / Update / Delete) — FR-01
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('admin/anggota.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id_anggota'] ?? 0);
        $nim = trim((string) ($_POST['nim'] ?? ''));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $kelas = APP_CLASS;
        $noHp = trim((string) ($_POST['no_hp'] ?? ''));

        if ($nim === '' || $nama === '' || $noHp === '') {
            set_flash('error', 'Semua kolom wajib diisi (NIM, Nama, dan No. HP).');
            redirect('admin/anggota.php');
        }
        if (mb_strlen($nim) > 20 || mb_strlen($nama) > 100 || mb_strlen($noHp) > 20) {
            set_flash('error', 'Panjang karakter melebihi batas kolom basis data.');
            redirect('admin/anggota.php');
        }

        try {
            if ($action === 'create') {
                $akunUsername = strtolower(trim((string) ($_POST['username'] ?? '')));
                $akunPassword = (string) ($_POST['password'] ?? '');
                $buatAkun = ($akunUsername !== '' || $akunPassword !== '');

                if ($buatAkun) {
                    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $akunUsername)) {
                        set_flash('error', 'Username login hanya boleh huruf kecil, angka, titik, garis bawah, atau strip (3–30 karakter).');
                        redirect('admin/anggota.php?tambah=1');
                    }
                    if (strlen($akunPassword) < 6) {
                        set_flash('error', 'Password login minimal 6 karakter.');
                        redirect('admin/anggota.php?tambah=1');
                    }
                    ensure_akun_pengguna_table($pdo);
                    $cekUser = $pdo->prepare('SELECT COUNT(*) FROM akun_pengguna WHERE username = :u');
                    $cekUser->execute([':u' => $akunUsername]);
                    if ((int) $cekUser->fetchColumn() > 0) {
                        set_flash('error', "Username \"{$akunUsername}\" sudah dipakai akun lain.");
                        redirect('admin/anggota.php?tambah=1');
                    }
                }

                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO anggota (nim, nama, kelas, no_hp) VALUES (:nim, :nama, :kelas, :no_hp)'
                );
                $stmt->execute([
                    ':nim' => $nim,
                    ':nama' => $nama,
                    ':kelas' => $kelas,
                    ':no_hp' => $noHp,
                ]);
                $idBaru = (int) $pdo->lastInsertId();

                if ($buatAkun) {
                    $insAkun = $pdo->prepare(
                        'INSERT INTO akun_pengguna (id_anggota, username, password_hash) VALUES (:id_anggota, :u, :h)'
                    );
                    $insAkun->execute([
                        ':id_anggota' => $idBaru,
                        ':u' => $akunUsername,
                        ':h' => password_hash($akunPassword, PASSWORD_DEFAULT),
                    ]);
                }
                $pdo->commit();

                $pesan = $buatAkun
                    ? "Anggota \"{$nama}\" ({$nim}) dan akun login (@{$akunUsername}) berhasil ditambahkan."
                    : "Anggota \"{$nama}\" ({$nim}) berhasil ditambahkan.";
                set_flash('success', $pesan);
            } else {
                if ($id <= 0) {
                    set_flash('error', 'ID anggota tidak valid.');
                    redirect('admin/anggota.php');
                }
                $stmt = $pdo->prepare(
                    'UPDATE anggota SET nim = :nim, nama = :nama, kelas = :kelas, no_hp = :no_hp WHERE id_anggota = :id'
                );
                $stmt->execute([
                    ':nim' => $nim,
                    ':nama' => $nama,
                    ':kelas' => $kelas,
                    ':no_hp' => $noHp,
                    ':id' => $id,
                ]);
                set_flash('success', "Data anggota \"{$nama}\" berhasil diperbarui.");
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                set_flash('error', "NIM \"{$nim}\" atau username sudah terdaftar.");
            } else {
                set_flash('error', 'Gagal menyimpan data anggota. Silakan coba lagi.');
            }
        }
        redirect('admin/anggota.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'ID anggota tidak valid.');
            redirect('admin/anggota.php');
        }

        $cekAktif = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_anggota = :id AND status = 'Dipinjam'");
        $cekAktif->execute([':id' => $id]);
        if ((int) $cekAktif->fetchColumn() > 0) {
            set_flash('warning', 'Anggota tidak dapat dihapus karena masih memiliki buku yang sedang dipinjam.');
            redirect('admin/anggota.php');
        }

        $cekRiwayat = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE id_anggota = :id');
        $cekRiwayat->execute([':id' => $id]);
        if ((int) $cekRiwayat->fetchColumn() > 0) {
            set_flash('warning', 'Anggota tidak dapat dihapus karena tercatat dalam riwayat peminjaman (untuk menjaga integritas laporan).');
            redirect('admin/anggota.php');
        }

        try {
            $stmt = $pdo->prepare('DELETE FROM anggota WHERE id_anggota = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Data anggota berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash('error', 'Data anggota gagal dihapus karena masih terkait dengan data lain.');
        }
        redirect('admin/anggota.php');
    }

    if ($action === 'set_account') {
        ensure_akun_pengguna_table($pdo);
        $idAnggota = (int) ($_POST['id_anggota'] ?? 0);
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($idAnggota <= 0) {
            set_flash('error', 'Anggota tidak valid.');
            redirect('admin/anggota.php');
        }
        if (!preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
            set_flash('error', 'Username hanya boleh huruf kecil, angka, titik, garis bawah, atau strip (3–30 karakter).');
            redirect('admin/anggota.php');
        }
        if (strlen($password) < 6) {
            set_flash('error', 'Password minimal 6 karakter.');
            redirect('admin/anggota.php');
        }

        try {
            $cek = $pdo->prepare('SELECT id_akun FROM akun_pengguna WHERE id_anggota = :id LIMIT 1');
            $cek->execute([':id' => $idAnggota]);
            $existingId = (int) $cek->fetchColumn();

            if ($existingId > 0) {
                $upd = $pdo->prepare(
                    'UPDATE akun_pengguna SET username = :u, password_hash = :h WHERE id_akun = :id_akun'
                );
                $upd->execute([
                    ':u' => $username,
                    ':h' => password_hash($password, PASSWORD_DEFAULT),
                    ':id_akun' => $existingId,
                ]);
                set_flash('success', "Akun login anggota berhasil diperbarui (@{$username}).");
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO akun_pengguna (id_anggota, username, password_hash) VALUES (:id_anggota, :u, :h)'
                );
                $ins->execute([
                    ':id_anggota' => $idAnggota,
                    ':u' => $username,
                    ':h' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                set_flash('success', "Akun login anggota (@{$username}) berhasil dibuat.");
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                set_flash('error', "Username \"{$username}\" sudah dipakai akun lain.");
            } else {
                set_flash('error', 'Gagal menyimpan akun login anggota.');
            }
        }
        redirect('admin/anggota.php');
    }
}

ensure_default_pengguna($pdo);

// Pencarian anggota kelas IF1B Pagi
$q = trim((string) ($_GET['q'] ?? ''));

$sql = "
    SELECT
        a.*,
        u.username AS akun_username,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota AND p.status = 'Dipinjam') AS pinjaman_aktif,
        (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota) AS total_pinjam
    FROM anggota a
    LEFT JOIN akun_pengguna u ON u.id_anggota = a.id_anggota
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= ' AND (a.nim LIKE :q1 OR a.nama LIKE :q2 OR a.no_hp LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
$sql .= ' ORDER BY a.nama ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

$openCreateModal = isset($_GET['tambah']);
$pageTitle = 'Data Anggota — ' . APP_NAME;
$topbarTitle = 'Manajemen Anggota';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-header">
  <div>
    <h1>Data Anggota</h1>
    <p>Kelola daftar mahasiswa kelas <strong><?= e(APP_CLASS) ?></strong> beserta akun login anggotanya (FR-01).</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-primary" data-open-modal="modalTambahAnggota">
      <?= svg_icon('plus', 'icon icon-sm') ?>
      <span>Tambah Anggota</span>
    </button>
  </div>
</div>

<div class="card">
  <div class="card-body tight">
    <form class="filter-bar" method="get" action="<?= e(url('admin/anggota.php')) ?>">
      <div class="filter-field wide">
        <label for="q">Cari Anggota</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Cari NIM, nama, atau nomor HP...">
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon('search', 'icon icon-sm') ?> Cari
        </button>
        <?php if ($q !== ''): ?>
          <a class="btn btn-secondary" href="<?= e(url('admin/anggota.php')) ?>">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= svg_icon('users', 'icon') ?> Daftar Anggota</h2>
    <span class="badge badge-neutral"><?= count($members) ?> anggota</span>
  </div>
  <?php if (empty($members)): ?>
    <div class="empty-state">
      <?= svg_icon('users', 'icon') ?>
      <h3>Belum ada data anggota yang sesuai</h3>
      <p>Tambahkan anggota baru atau sesuaikan kata kunci pencarian Anda.</p>
      <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalTambahAnggota">Tambah Anggota</button>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>No</th>
            <th>NIM</th>
            <th>Nama Lengkap</th>
            <th>Kelas</th>
            <th>No. HP</th>
            <th>Akun Login</th>
            <th class="text-center">Pinjaman Aktif</th>
            <th class="text-center">Total Pinjam</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($members as $i => $m): ?>
            <tr>
              <td class="text-muted"><?= $i + 1 ?></td>
              <td class="nowrap"><span class="code-chip"><?= e($m['nim']) ?></span></td>
              <td class="cell-primary"><?= e($m['nama']) ?></td>
              <td><span class="badge badge-neutral"><?= e($m['kelas']) ?></span></td>
              <td class="nowrap"><?= e($m['no_hp']) ?></td>
              <td class="nowrap">
                <?php if (!empty($m['akun_username'])): ?>
                  <span class="badge badge-success">@<?= e($m['akun_username']) ?></span>
                <?php else: ?>
                  <span class="badge badge-neutral">Belum ada</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <?php if ((int) $m['pinjaman_aktif'] > 0): ?>
                  <span class="badge badge-warning"><?= e($m['pinjaman_aktif']) ?> buku</span>
                <?php else: ?>
                  <span class="text-muted">0</span>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <a href="<?= e(url('admin/laporan.php?tab=riwayat&id_anggota=' . (int) $m['id_anggota'])) ?>" title="Lihat riwayat anggota">
                  <?= e($m['total_pinjam']) ?>×
                </a>
              </td>
              <td class="text-right nowrap">
                <div class="table-actions">
                  <button
                    type="button"
                    class="btn btn-soft btn-sm btn-icon btn-akun-anggota"
                    data-id="<?= e($m['id_anggota']) ?>"
                    data-nama="<?= e($m['nama']) ?>"
                    data-username="<?= e($m['akun_username'] ?? '') ?>"
                    title="<?= !empty($m['akun_username']) ? 'Reset password akun login' : 'Buat akun login anggota' ?>"
                  >
                    <?= svg_icon('lock', 'icon icon-sm') ?>
                  </button>
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm btn-edit-anggota"
                    data-id="<?= e($m['id_anggota']) ?>"
                    data-nim="<?= e($m['nim']) ?>"
                    data-nama="<?= e($m['nama']) ?>"
                    data-kelas="<?= e($m['kelas']) ?>"
                    data-nohp="<?= e($m['no_hp']) ?>"
                    title="Ubah data"
                  >
                    <?= svg_icon('edit', 'icon icon-sm') ?>
                    <span>Ubah</span>
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm btn-icon"
                    data-confirm-delete
                    data-id="<?= e($m['id_anggota']) ?>"
                    data-label="<?= e($m['nama'] . ' (' . $m['nim'] . ')') ?>"
                    title="Hapus anggota"
                  >
                    <?= svg_icon('trash', 'icon icon-sm') ?>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Modal Tambah Anggota -->
<div class="modal-backdrop" id="modalTambahAnggota" role="dialog" aria-modal="true" aria-labelledby="titleTambahAnggota">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="titleTambahAnggota">Tambah Anggota Baru</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/anggota.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="add_nim">NIM <span class="required">*</span></label>
            <input type="text" id="add_nim" name="nim" maxlength="20" placeholder="Contoh: 202601009" required>
          </div>
          <div class="form-group">
            <label for="add_kelas">Kelas</label>
            <input type="text" id="add_kelas" value="<?= e(APP_CLASS) ?>" disabled style="background:var(--bg-subtle);">
          </div>
        </div>
        <div class="form-group">
          <label for="add_nama">Nama Lengkap <span class="required">*</span></label>
          <input type="text" id="add_nama" name="nama" maxlength="100" placeholder="Nama lengkap mahasiswa" required>
        </div>
        <div class="form-group">
          <label for="add_no_hp">No. HP / WhatsApp <span class="required">*</span></label>
          <input type="tel" id="add_no_hp" name="no_hp" maxlength="20" placeholder="Contoh: 081234567890" required>
        </div>
        <div style="border-top:1px dashed var(--border); padding-top:14px; margin-top:6px;">
          <div style="font-size:0.84rem; font-weight:700; color:var(--primary); margin-bottom:10px;">
            Akun Login Anggota (Opsional)
          </div>
          <div class="form-row">
            <div class="form-group" style="margin-bottom:0;">
              <label for="add_username">Username</label>
              <input type="text" id="add_username" name="username" maxlength="30" placeholder="huruf kecil, tanpa spasi">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label for="add_password">Password</label>
              <input type="password" id="add_password" name="password" minlength="6" placeholder="Min. 6 karakter">
            </div>
          </div>
          <div class="form-hint">Isi jika ingin langsung membuat akun login untuk anggota ini, atau buat nanti lewat ikon gembok.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Anggota</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Anggota -->
<div class="modal-backdrop" id="modalEditAnggota" role="dialog" aria-modal="true" aria-labelledby="titleEditAnggota">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="titleEditAnggota">Ubah Data Anggota</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/anggota.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id_anggota" id="edit_id_anggota">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="edit_nim">NIM <span class="required">*</span></label>
            <input type="text" id="edit_nim" name="nim" maxlength="20" required>
          </div>
          <div class="form-group">
            <label for="edit_kelas">Kelas</label>
            <input type="text" id="edit_kelas" value="<?= e(APP_CLASS) ?>" disabled style="background:var(--bg-subtle);">
          </div>
        </div>
        <div class="form-group">
          <label for="edit_nama">Nama Lengkap <span class="required">*</span></label>
          <input type="text" id="edit_nama" name="nama" maxlength="100" required>
        </div>
        <div class="form-group">
          <label for="edit_no_hp">No. HP / WhatsApp <span class="required">*</span></label>
          <input type="tel" id="edit_no_hp" name="no_hp" maxlength="20" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Kelola Akun Login Anggota -->
<div class="modal-backdrop" id="modalAkunAnggota" role="dialog" aria-modal="true" aria-labelledby="titleAkunAnggota">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="titleAkunAnggota">Akun Login Anggota</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/anggota.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="set_account">
      <input type="hidden" name="id_anggota" id="akun_id_anggota">
      <div class="modal-body">
        <p style="margin:0 0 12px; font-size:0.9rem;">Anggota: <strong id="akun_nama_anggota"></strong></p>
        <div class="form-group">
          <label for="akun_username">Username Login <span class="required">*</span></label>
          <input type="text" id="akun_username" name="username" maxlength="30" placeholder="huruf kecil, tanpa spasi" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label for="akun_password">Password Baru <span class="required">*</span></label>
          <input type="password" id="akun_password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
          <div class="form-hint">Gunakan password unik agar tidak memicu peringatan password di browser.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Akun</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal-backdrop" id="modalHapus" role="dialog" aria-modal="true" aria-labelledby="titleHapus">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="titleHapus">Konfirmasi Hapus</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/anggota.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteTargetId">
      <div class="modal-body">
        <p style="margin:0;">Anda yakin ingin menghapus data anggota <strong id="deleteTargetLabel"></strong>? Tindakan ini tidak dapat dibatalkan.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-danger-solid">Ya, Hapus</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.btn-akun-anggota').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const existing = btn.getAttribute('data-username') || '';
      document.getElementById('akun_id_anggota').value = btn.getAttribute('data-id');
      document.getElementById('akun_nama_anggota').textContent = btn.getAttribute('data-nama');
      document.getElementById('akun_username').value = existing;
      document.getElementById('akun_password').value = '';
      document.getElementById('titleAkunAnggota').textContent = existing ? 'Reset Akun Login Anggota' : 'Buat Akun Login Anggota';
      window.librivaOpenModal('modalAkunAnggota');
    });
  });
  document.querySelectorAll('.btn-edit-anggota').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('edit_id_anggota').value = btn.getAttribute('data-id');
      document.getElementById('edit_nim').value = btn.getAttribute('data-nim');
      document.getElementById('edit_nama').value = btn.getAttribute('data-nama');
      document.getElementById('edit_kelas').value = btn.getAttribute('data-kelas');
      document.getElementById('edit_no_hp').value = btn.getAttribute('data-nohp');
      window.librivaOpenModal('modalEditAnggota');
    });
  });
  <?php if ($openCreateModal): ?>
  window.librivaOpenModal('modalTambahAnggota');
  <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
