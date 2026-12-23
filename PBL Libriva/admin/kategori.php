<?php
require_once __DIR__ . '/../config/config.php';
require_petugas();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('admin/kategori.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id_kategori'] ?? 0);
        $nama = trim((string) ($_POST['nama_kategori'] ?? ''));

        if ($nama === '') {
            set_flash('error', 'Nama kategori wajib diisi.');
            redirect('admin/kategori.php');
        }
        if (mb_strlen($nama) > 50) {
            set_flash('error', 'Nama kategori maksimal 50 karakter.');
            redirect('admin/kategori.php');
        }

        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO kategori_buku (nama_kategori) VALUES (:nama)');
                $stmt->execute([':nama' => $nama]);
                set_flash('success', "Kategori \"{$nama}\" berhasil ditambahkan.");
            } else {
                if ($id <= 0) {
                    set_flash('error', 'ID kategori tidak valid.');
                    redirect('admin/kategori.php');
                }
                $stmt = $pdo->prepare('UPDATE kategori_buku SET nama_kategori = :nama WHERE id_kategori = :id');
                $stmt->execute([':nama' => $nama, ':id' => $id]);
                set_flash('success', "Kategori berhasil diubah menjadi \"{$nama}\".");
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                set_flash('error', "Kategori \"{$nama}\" sudah ada.");
            } else {
                set_flash('error', 'Gagal menyimpan kategori. Silakan coba lagi.');
            }
        }
        redirect('admin/kategori.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'ID kategori tidak valid.');
            redirect('admin/kategori.php');
        }

        $cek = $pdo->prepare('SELECT COUNT(*) FROM buku WHERE id_kategori = :id');
        $cek->execute([':id' => $id]);
        $jmlBuku = (int) $cek->fetchColumn();
        if ($jmlBuku > 0) {
            set_flash('warning', "Kategori tidak dapat dihapus karena masih digunakan oleh {$jmlBuku} judul buku.");
            redirect('admin/kategori.php');
        }

        try {
            $stmt = $pdo->prepare('DELETE FROM kategori_buku WHERE id_kategori = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Kategori berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash('error', 'Kategori gagal dihapus karena masih dipakai data buku.');
        }
        redirect('admin/kategori.php');
    }
}

$categories = $pdo->query("
    SELECT
        k.id_kategori,
        k.nama_kategori,
        COUNT(b.id_buku) AS jumlah_judul,
        COALESCE(SUM(b.stok), 0) AS total_stok
    FROM kategori_buku k
    LEFT JOIN buku b ON b.id_kategori = k.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY k.nama_kategori ASC
")->fetchAll();

$pageTitle = 'Kategori Buku — ' . APP_NAME;
$topbarTitle = 'Kategori Buku';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-header">
  <div>
    <h1>Kategori Buku</h1>
    <p>Kelompokkan koleksi buku berdasarkan topik untuk memudahkan pencarian &amp; rekap.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-primary" data-open-modal="modalTambahKategori">
      <?= svg_icon('plus', 'icon icon-sm') ?>
      <span>Tambah Kategori</span>
    </button>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= svg_icon('tag', 'icon') ?> Daftar Kategori</h2>
    <span class="badge badge-neutral"><?= count($categories) ?> kategori</span>
  </div>
  <?php if (empty($categories)): ?>
    <div class="empty-state">
      <?= svg_icon('tag', 'icon') ?>
      <h3>Belum ada kategori buku</h3>
      <p>Tambahkan kategori pertama sebelum memasukkan koleksi buku.</p>
      <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalTambahKategori">Tambah Kategori</button>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th style="width:60px;">No</th>
            <th>Nama Kategori</th>
            <th class="text-center">Jumlah Judul</th>
            <th class="text-center">Stok Tersedia</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $i => $kat): ?>
            <tr>
              <td class="text-muted"><?= $i + 1 ?></td>
              <td class="cell-primary">
                <a href="<?= e(url('admin/buku.php?kategori=' . (int) $kat['id_kategori'])) ?>" style="color:inherit;">
                  <?= e($kat['nama_kategori']) ?>
                </a>
              </td>
              <td class="text-center"><span class="badge badge-neutral"><?= e($kat['jumlah_judul']) ?> judul</span></td>
              <td class="text-center"><?= e($kat['total_stok']) ?> eksemplar</td>
              <td class="text-right nowrap">
                <div class="table-actions">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm btn-edit-kategori"
                    data-id="<?= e($kat['id_kategori']) ?>"
                    data-nama="<?= e($kat['nama_kategori']) ?>"
                  >
                    <?= svg_icon('edit', 'icon icon-sm') ?>
                    <span>Ubah</span>
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm btn-icon"
                    data-confirm-delete
                    data-id="<?= e($kat['id_kategori']) ?>"
                    data-label="<?= e($kat['nama_kategori']) ?>"
                    title="Hapus kategori"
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

<!-- Modal Tambah Kategori -->
<div class="modal-backdrop" id="modalTambahKategori" role="dialog" aria-modal="true" aria-labelledby="titleTambahKat">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="titleTambahKat">Tambah Kategori Buku</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/kategori.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group" style="margin-bottom:0;">
          <label for="add_nama_kategori">Nama Kategori <span class="required">*</span></label>
          <input type="text" id="add_nama_kategori" name="nama_kategori" maxlength="50" placeholder="Contoh: Rekayasa Perangkat Lunak" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Kategori -->
<div class="modal-backdrop" id="modalEditKategori" role="dialog" aria-modal="true" aria-labelledby="titleEditKat">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="titleEditKat">Ubah Kategori Buku</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/kategori.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id_kategori" id="edit_id_kategori">
      <div class="modal-body">
        <div class="form-group" style="margin-bottom:0;">
          <label for="edit_nama_kategori">Nama Kategori <span class="required">*</span></label>
          <input type="text" id="edit_nama_kategori" name="nama_kategori" maxlength="50" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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
    <form method="post" action="<?= e(url('admin/kategori.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteTargetId">
      <div class="modal-body">
        <p style="margin:0;">Anda yakin ingin menghapus kategori <strong id="deleteTargetLabel"></strong>?</p>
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
  document.querySelectorAll('.btn-edit-kategori').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('edit_id_kategori').value = btn.getAttribute('data-id');
      document.getElementById('edit_nama_kategori').value = btn.getAttribute('data-nama');
      window.librivaOpenModal('modalEditKategori');
    });
  });
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
