<?php
require_once __DIR__ . '/../config/config.php';
require_petugas();

$pdo = db();
$maxYear = (int) date('Y') + 1;

// Proses aksi POST (Create / Update / Delete) — FR-02
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('admin/buku.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id_buku'] ?? 0);
        $kodeBuku = strtoupper(trim((string) ($_POST['kode_buku'] ?? '')));
        $judul = trim((string) ($_POST['judul'] ?? ''));
        $penulis = trim((string) ($_POST['penulis'] ?? ''));
        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $tahunRaw = trim((string) ($_POST['tahun'] ?? ''));
        $stokRaw = trim((string) ($_POST['stok'] ?? ''));

        if ($kodeBuku === '' || $judul === '' || $penulis === '' || $idKategori <= 0 || $tahunRaw === '' || $stokRaw === '') {
            set_flash('error', 'Semua kolom buku wajib diisi dengan benar.');
            redirect('admin/buku.php');
        }
        if (mb_strlen($kodeBuku) > 20 || mb_strlen($judul) > 150 || mb_strlen($penulis) > 100) {
            set_flash('error', 'Panjang karakter melebihi batas kolom basis data.');
            redirect('admin/buku.php');
        }
        if (!ctype_digit($tahunRaw) || (int) $tahunRaw < 1901 || (int) $tahunRaw > $maxYear) {
            set_flash('error', "Tahun terbit harus berupa angka antara 1901 hingga {$maxYear}.");
            redirect('admin/buku.php');
        }
        if (!ctype_digit($stokRaw) || (int) $stokRaw < 0) {
            set_flash('error', 'Jumlah stok harus berupa bilangan bulat minimal 0.');
            redirect('admin/buku.php');
        }

        $tahun = (int) $tahunRaw;
        $stok = (int) $stokRaw;

        // Pastikan kategori valid
        $cekKat = $pdo->prepare('SELECT COUNT(*) FROM kategori_buku WHERE id_kategori = :id');
        $cekKat->execute([':id' => $idKategori]);
        if ((int) $cekKat->fetchColumn() === 0) {
            set_flash('error', 'Kategori yang dipilih tidak valid.');
            redirect('admin/buku.php');
        }

        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare('
                    INSERT INTO buku (id_kategori, kode_buku, judul, penulis, tahun, stok)
                    VALUES (:id_kategori, :kode_buku, :judul, :penulis, :tahun, :stok)
                ');
                $stmt->execute([
                    ':id_kategori' => $idKategori,
                    ':kode_buku' => $kodeBuku,
                    ':judul' => $judul,
                    ':penulis' => $penulis,
                    ':tahun' => $tahun,
                    ':stok' => $stok,
                ]);
                set_flash('success', "Buku \"{$judul}\" ({$kodeBuku}) berhasil ditambahkan.");
            } else {
                if ($id <= 0) {
                    set_flash('error', 'ID buku tidak valid.');
                    redirect('admin/buku.php');
                }
                $stmt = $pdo->prepare('
                    UPDATE buku
                    SET id_kategori = :id_kategori, kode_buku = :kode_buku, judul = :judul,
                        penulis = :penulis, tahun = :tahun, stok = :stok
                    WHERE id_buku = :id
                ');
                $stmt->execute([
                    ':id_kategori' => $idKategori,
                    ':kode_buku' => $kodeBuku,
                    ':judul' => $judul,
                    ':penulis' => $penulis,
                    ':tahun' => $tahun,
                    ':stok' => $stok,
                    ':id' => $id,
                ]);
                set_flash('success', "Data buku \"{$judul}\" berhasil diperbarui.");
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                set_flash('error', "Kode buku \"{$kodeBuku}\" sudah digunakan oleh buku lain.");
            } else {
                set_flash('error', 'Gagal menyimpan data buku. Silakan coba lagi.');
            }
        }
        redirect('admin/buku.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            set_flash('error', 'ID buku tidak valid.');
            redirect('admin/buku.php');
        }

        $cekAktif = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_buku = :id AND status = 'Dipinjam'");
        $cekAktif->execute([':id' => $id]);
        if ((int) $cekAktif->fetchColumn() > 0) {
            set_flash('warning', 'Buku tidak dapat dihapus karena masih ada eksemplar yang sedang dipinjam.');
            redirect('admin/buku.php');
        }

        $cekRiwayat = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE id_buku = :id');
        $cekRiwayat->execute([':id' => $id]);
        if ((int) $cekRiwayat->fetchColumn() > 0) {
            set_flash('warning', 'Buku tidak dapat dihapus karena sudah tercatat dalam riwayat peminjaman.');
            redirect('admin/buku.php');
        }

        try {
            $stmt = $pdo->prepare('DELETE FROM buku WHERE id_buku = :id');
            $stmt->execute([':id' => $id]);
            set_flash('success', 'Data buku berhasil dihapus.');
        } catch (PDOException $e) {
            set_flash('error', 'Buku gagal dihapus karena masih terkait dengan transaksi.');
        }
        redirect('admin/buku.php');
    }
}

$categories = $pdo->query(
    'SELECT id_kategori, nama_kategori FROM kategori_buku ORDER BY nama_kategori ASC'
)->fetchAll();

// Pencarian & Filter (FR-04)
$q = trim((string) ($_GET['q'] ?? ''));
$kategoriId = (int) ($_GET['kategori'] ?? 0);
$ketersediaan = (string) ($_GET['status'] ?? '');

$sql = "
    SELECT
        b.*,
        k.nama_kategori,
        COALESCE(p.aktif, 0) AS sedang_dipinjam,
        COALESCE(p.total, 0) AS total_pinjam
    FROM buku b
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    LEFT JOIN (
        SELECT
            id_buku,
            SUM(CASE WHEN status = 'Dipinjam' THEN 1 ELSE 0 END) AS aktif,
            COUNT(*) AS total
        FROM peminjaman
        GROUP BY id_buku
    ) p ON p.id_buku = b.id_buku
    WHERE 1=1
";
$params = [];

if ($q !== '') {
    $sql .= ' AND (b.judul LIKE :q1 OR b.penulis LIKE :q2 OR b.kode_buku LIKE :q3 OR k.nama_kategori LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($kategoriId > 0) {
    $sql .= ' AND b.id_kategori = :kategori';
    $params[':kategori'] = $kategoriId;
}
if ($ketersediaan === 'tersedia') {
    $sql .= ' AND b.stok > 0';
} elseif ($ketersediaan === 'habis') {
    $sql .= ' AND b.stok <= 0';
}
$sql .= ' ORDER BY b.kode_buku ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

$totalStokFiltered = 0;
foreach ($books as $b) {
    $totalStokFiltered += (int) $b['stok'];
}

$openCreateModal = isset($_GET['tambah']);
$pageTitle = 'Koleksi Buku — ' . APP_NAME;
$topbarTitle = 'Manajemen Koleksi Buku';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-header">
  <div>
    <h1>Koleksi Buku</h1>
    <p>Kelola data buku, stok tersedia, dan pencarian koleksi kelas (FR-02 &amp; FR-04).</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-secondary" href="<?= e(url('admin/kategori.php')) ?>">
      <?= svg_icon('tag', 'icon icon-sm') ?>
      <span>Kelola Kategori</span>
    </a>
    <button type="button" class="btn btn-primary" data-open-modal="modalTambahBuku" <?= empty($categories) ? 'disabled title="Tambahkan kategori terlebih dahulu"' : '' ?>>
      <?= svg_icon('plus', 'icon icon-sm') ?>
      <span>Tambah Buku</span>
    </button>
  </div>
</div>

<?php if (empty($categories)): ?>
  <div class="alert alert-warning">
    <?= svg_icon('alert-triangle', 'icon') ?>
    <div class="alert-body">
      Belum ada kategori buku. Silakan <a href="<?= e(url('admin/kategori.php')) ?>" style="font-weight:700;">tambahkan kategori buku</a> terlebih dahulu sebelum menambah koleksi buku.
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="card-body tight">
    <form class="filter-bar" method="get" action="<?= e(url('admin/buku.php')) ?>">
      <div class="filter-field wide">
        <label for="q">Cari Buku</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Judul, penulis, kode buku, atau kategori...">
      </div>
      <div class="filter-field">
        <label for="kategori">Kategori</label>
        <select id="kategori" name="kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $kat): ?>
            <option value="<?= e($kat['id_kategori']) ?>" <?= $kategoriId === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
              <?= e($kat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="filter-field">
        <label for="status">Ketersediaan</label>
        <select id="status" name="status">
          <option value="">Semua Status</option>
          <option value="tersedia" <?= $ketersediaan === 'tersedia' ? 'selected' : '' ?>>Tersedia (&gt; 0)</option>
          <option value="habis" <?= $ketersediaan === 'habis' ? 'selected' : '' ?>>Habis (0)</option>
        </select>
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon('search', 'icon icon-sm') ?> Cari
        </button>
        <?php if ($q !== '' || $kategoriId > 0 || $ketersediaan !== ''): ?>
          <a class="btn btn-secondary" href="<?= e(url('admin/buku.php')) ?>">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= svg_icon('books', 'icon') ?> Daftar Koleksi</h2>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <span class="badge badge-neutral"><?= count($books) ?> judul</span>
      <span class="badge badge-success"><?= e($totalStokFiltered) ?> stok tersedia</span>
    </div>
  </div>
  <?php if (empty($books)): ?>
    <div class="empty-state">
      <?= svg_icon('books', 'icon') ?>
      <h3>Tidak ada buku ditemukan</h3>
      <p>Tambahkan buku baru atau ubah kata kunci pencarian dan filter kategori.</p>
      <?php if (!empty($categories)): ?>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalTambahBuku">Tambah Buku</button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Judul &amp; Penulis</th>
            <th>Kategori</th>
            <th class="text-center">Tahun</th>
            <th class="text-center">Stok Tersedia</th>
            <th class="text-center">Dipinjam</th>
            <th class="text-center">Status</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($books as $b): ?>
            <?php $stok = (int) $b['stok']; ?>
            <tr>
              <td class="nowrap"><span class="code-chip"><?= e($b['kode_buku']) ?></span></td>
              <td>
                <div class="cell-primary"><?= e($b['judul']) ?></div>
                <div class="cell-sub"><?= e($b['penulis']) ?></div>
              </td>
              <td><span class="badge badge-neutral"><?= e($b['nama_kategori']) ?></span></td>
              <td class="text-center nowrap"><?= e($b['tahun']) ?></td>
              <td class="text-center"><strong><?= e($stok) ?></strong></td>
              <td class="text-center">
                <?php if ((int) $b['sedang_dipinjam'] > 0): ?>
                  <span class="badge badge-warning"><?= e($b['sedang_dipinjam']) ?></span>
                <?php else: ?>
                  <span class="text-muted">0</span>
                <?php endif; ?>
              </td>
              <td class="text-center nowrap">
                <?php if ($stok > 0): ?>
                  <span class="badge badge-success">Tersedia</span>
                <?php else: ?>
                  <span class="badge badge-danger">Habis</span>
                <?php endif; ?>
              </td>
              <td class="text-right nowrap">
                <div class="table-actions">
                  <?php if ($stok > 0): ?>
                    <a class="btn btn-soft btn-sm" href="<?= e(url('admin/peminjaman.php?baru=1&id_buku=' . (int) $b['id_buku'])) ?>" title="Pinjamkan buku ini">
                      <?= svg_icon('swap', 'icon icon-sm') ?>
                    </a>
                  <?php endif; ?>
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm btn-edit-buku"
                    data-id="<?= e($b['id_buku']) ?>"
                    data-kode="<?= e($b['kode_buku']) ?>"
                    data-judul="<?= e($b['judul']) ?>"
                    data-penulis="<?= e($b['penulis']) ?>"
                    data-kategori="<?= e($b['id_kategori']) ?>"
                    data-tahun="<?= e($b['tahun']) ?>"
                    data-stok="<?= e($b['stok']) ?>"
                  >
                    <?= svg_icon('edit', 'icon icon-sm') ?>
                    <span>Ubah</span>
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm btn-icon"
                    data-confirm-delete
                    data-id="<?= e($b['id_buku']) ?>"
                    data-label="<?= e($b['judul'] . ' (' . $b['kode_buku'] . ')') ?>"
                    title="Hapus buku"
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

<!-- Modal Tambah Buku -->
<div class="modal-backdrop" id="modalTambahBuku" role="dialog" aria-modal="true" aria-labelledby="titleTambahBuku">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="titleTambahBuku">Tambah Buku Baru</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/buku.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="add_kode">Kode Buku <span class="required">*</span></label>
            <input type="text" id="add_kode" name="kode_buku" maxlength="20" placeholder="Contoh: BK-011" required>
          </div>
          <div class="form-group">
            <label for="add_kategori">Kategori <span class="required">*</span></label>
            <select id="add_kategori" name="id_kategori" required>
              <option value="">— Pilih Kategori —</option>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= e($kat['id_kategori']) ?>"><?= e($kat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="add_judul">Judul Buku <span class="required">*</span></label>
          <input type="text" id="add_judul" name="judul" maxlength="150" placeholder="Masukkan judul lengkap buku" required>
        </div>
        <div class="form-group">
          <label for="add_penulis">Penulis <span class="required">*</span></label>
          <input type="text" id="add_penulis" name="penulis" maxlength="100" placeholder="Nama penulis" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="add_tahun">Tahun Terbit <span class="required">*</span></label>
            <input type="number" id="add_tahun" name="tahun" min="1901" max="<?= e($maxYear) ?>" value="<?= e(date('Y')) ?>" required>
          </div>
          <div class="form-group">
            <label for="add_stok">Jumlah Stok Tersedia <span class="required">*</span></label>
            <input type="number" id="add_stok" name="stok" min="0" value="1" required>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Buku</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Buku -->
<div class="modal-backdrop" id="modalEditBuku" role="dialog" aria-modal="true" aria-labelledby="titleEditBuku">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="titleEditBuku">Ubah Data Buku</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/buku.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="id_buku" id="edit_id_buku">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="edit_kode">Kode Buku <span class="required">*</span></label>
            <input type="text" id="edit_kode" name="kode_buku" maxlength="20" required>
          </div>
          <div class="form-group">
            <label for="edit_kategori">Kategori <span class="required">*</span></label>
            <select id="edit_kategori" name="id_kategori" required>
              <?php foreach ($categories as $kat): ?>
                <option value="<?= e($kat['id_kategori']) ?>"><?= e($kat['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="edit_judul">Judul Buku <span class="required">*</span></label>
          <input type="text" id="edit_judul" name="judul" maxlength="150" required>
        </div>
        <div class="form-group">
          <label for="edit_penulis">Penulis <span class="required">*</span></label>
          <input type="text" id="edit_penulis" name="penulis" maxlength="100" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="edit_tahun">Tahun Terbit <span class="required">*</span></label>
            <input type="number" id="edit_tahun" name="tahun" min="1901" max="<?= e($maxYear) ?>" required>
          </div>
          <div class="form-group">
            <label for="edit_stok">Jumlah Stok Tersedia <span class="required">*</span></label>
            <input type="number" id="edit_stok" name="stok" min="0" required>
            <div class="form-hint">Stok akan berkurang/bertambah otomatis saat transaksi pinjam/kembali.</div>
          </div>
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
    <form method="post" action="<?= e(url('admin/buku.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteTargetId">
      <div class="modal-body">
        <p style="margin:0;">Anda yakin ingin menghapus buku <strong id="deleteTargetLabel"></strong>? Tindakan ini tidak dapat dibatalkan.</p>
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
  document.querySelectorAll('.btn-edit-buku').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('edit_id_buku').value = btn.getAttribute('data-id');
      document.getElementById('edit_kode').value = btn.getAttribute('data-kode');
      document.getElementById('edit_judul').value = btn.getAttribute('data-judul');
      document.getElementById('edit_penulis').value = btn.getAttribute('data-penulis');
      document.getElementById('edit_kategori').value = btn.getAttribute('data-kategori');
      document.getElementById('edit_tahun').value = btn.getAttribute('data-tahun');
      document.getElementById('edit_stok').value = btn.getAttribute('data-stok');
      window.librivaOpenModal('modalEditBuku');
    });
  });
  <?php if ($openCreateModal && !empty($categories)): ?>
  window.librivaOpenModal('modalTambahBuku');
  <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
