<?php
require 'config/koneksi.php';
wajib_petugas();

$judul_halaman = 'Kategori Buku';
$subjudul_halaman = 'Kelola pengelompokan kategori buku kelas';

// Tambah atau ubah kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nama = trim($_POST['nama_kategori'] ?? '');

    if ($nama === '') {
        set_pesan('danger', 'Nama kategori wajib diisi.');
    } elseif ($aksi === 'tambah') {
        $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori_buku (nama_kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, 's', $nama);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Kategori berhasil ditambahkan.');
        } else {
            set_pesan('danger', 'Gagal menambah kategori. Nama kategori mungkin sudah ada.');
        }
    } elseif ($aksi === 'ubah') {
        $id = (int)($_POST['id_kategori'] ?? 0);
        $stmt = mysqli_prepare($koneksi, "UPDATE kategori_buku SET nama_kategori = ? WHERE id_kategori = ?");
        mysqli_stmt_bind_param($stmt, 'si', $nama, $id);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Kategori berhasil diubah.');
        } else {
            set_pesan('danger', 'Gagal mengubah kategori. Nama kategori mungkin sudah dipakai.');
        }
    }
    header('Location: kategori.php');
    exit;
}

// Hapus kategori (tolak jika masih dipakai buku)
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $cek_q = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM buku WHERE id_kategori = $id");
    $cek = $cek_q ? (int)mysqli_fetch_assoc($cek_q)['total'] : 0;

    if ($cek > 0) {
        set_pesan('danger', 'Kategori tidak bisa dihapus karena masih dipakai oleh ' . $cek . ' data buku.');
    } else {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM kategori_buku WHERE id_kategori = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Kategori berhasil dihapus.');
        } else {
            set_pesan('danger', 'Gagal menghapus kategori.');
        }
    }
    header('Location: kategori.php');
    exit;
}

// Pencarian kategori (aman untuk MySQL 8 ONLY_FULL_GROUP_BY)
$cari = trim($_GET['cari'] ?? '');
if ($cari !== '') {
    $like = '%' . $cari . '%';
    $stmt = mysqli_prepare($koneksi, "
        SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_buku) AS jumlah_buku
        FROM kategori_buku k
        LEFT JOIN buku b ON k.id_kategori = b.id_kategori
        WHERE k.nama_kategori LIKE ?
        GROUP BY k.id_kategori, k.nama_kategori
        ORDER BY k.nama_kategori ASC
    ");
    mysqli_stmt_bind_param($stmt, 's', $like);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
} else {
    $hasil = mysqli_query($koneksi, "
        SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_buku) AS jumlah_buku
        FROM kategori_buku k
        LEFT JOIN buku b ON k.id_kategori = b.id_kategori
        GROUP BY k.id_kategori, k.nama_kategori
        ORDER BY k.nama_kategori ASC
    ");
}

$data_kategori = [];
if ($hasil) {
    while ($r = mysqli_fetch_assoc($hasil)) {
        $data_kategori[] = $r;
    }
}

include 'layout/header.php';
?>

<div class="surface-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" class="d-flex flex-wrap gap-2">
      <input type="text" name="cari" class="form-control form-control-sm" style="width: 240px;" placeholder="Cari nama kategori..." value="<?= e($cari) ?>">
      <button type="submit" class="btn btn-sm btn-soft-pink"><i class="bi bi-search"></i> Cari</button>
      <?php if ($cari !== ''): ?>
        <a href="kategori.php" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <button class="btn btn-pink btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="bi bi-plus-lg"></i> Tambah Kategori
    </button>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width: 60px;">No</th>
          <th>Nama Kategori</th>
          <th>Jumlah Judul Buku</th>
          <th style="width: 150px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($data_kategori)): ?>
          <tr>
            <td colspan="4" class="text-center text-muted py-4">Data tidak ditemukan</td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($data_kategori as $row): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td class="fw-semibold"><?= e($row['nama_kategori']) ?></td>
              <td><span class="badge badge-pink"><?= (int)$row['jumlah_buku'] ?> buku</span></td>
              <td>
                <button class="btn btn-sm btn-soft-pink" data-bs-toggle="modal" data-bs-target="#modalUbah<?= $row['id_kategori'] ?>">Edit</button>
                <a href="kategori.php?hapus=<?= $row['id_kategori'] ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Yakin ingin menghapus kategori <?= e($row['nama_kategori']) ?>?')">
                  Hapus
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Tambah Kategori Baru</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="tambah">
        <label class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Algoritma" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-pink">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Ubah -->
<?php foreach ($data_kategori as $row): ?>
<div class="modal fade" id="modalUbah<?= $row['id_kategori'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Ubah Kategori</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="ubah">
        <input type="hidden" name="id_kategori" value="<?= $row['id_kategori'] ?>">
        <label class="form-label small fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
        <input type="text" name="nama_kategori" class="form-control" value="<?= e($row['nama_kategori']) ?>" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-pink">Simpan</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<?php include 'layout/footer.php'; ?>
