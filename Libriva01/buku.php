<?php
require 'config/koneksi.php';
wajib_login();

$is_petugas = ($_SESSION['role'] === 'petugas');
$judul_halaman = 'Katalog Buku';
$subjudul_halaman = $is_petugas ? 'Kelola koleksi buku dan ketersediaan stok' : 'Lihat koleksi dan ketersediaan buku kelas';

// Proses CRUD buku (khusus petugas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_petugas) {
    $aksi        = $_POST['aksi'] ?? '';
    $kode_buku   = trim($_POST['kode_buku'] ?? '');
    $judul       = trim($_POST['judul'] ?? '');
    $penulis     = trim($_POST['penulis'] ?? '');
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $tahun       = (int)($_POST['tahun'] ?? 0);
    $stok        = (int)($_POST['stok'] ?? 0);

    if ($kode_buku === '' || $judul === '' || $penulis === '' || $id_kategori <= 0 || $tahun <= 0) {
        set_pesan('danger', 'Semua field wajib diisi dengan benar.');
    } elseif ($stok < 0) {
        set_pesan('danger', 'Jumlah stok tidak boleh negatif.');
    } elseif ($aksi === 'tambah') {
        $stmt = mysqli_prepare($koneksi, "
            INSERT INTO buku (id_kategori, kode_buku, judul, penulis, tahun, stok)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param($stmt, 'isssii', $id_kategori, $kode_buku, $judul, $penulis, $tahun, $stok);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Data buku berhasil ditambahkan.');
        } else {
            set_pesan('danger', 'Gagal menambah buku. Kode buku mungkin sudah terdaftar.');
        }
    } elseif ($aksi === 'ubah') {
        $id_buku = (int)($_POST['id_buku'] ?? 0);
        $stmt = mysqli_prepare($koneksi, "
            UPDATE buku
            SET id_kategori = ?, kode_buku = ?, judul = ?, penulis = ?, tahun = ?, stok = ?
            WHERE id_buku = ?
        ");
        mysqli_stmt_bind_param($stmt, 'isssiii', $id_kategori, $kode_buku, $judul, $penulis, $tahun, $stok, $id_buku);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Data buku berhasil diubah.');
        } else {
            set_pesan('danger', 'Gagal mengubah buku. Kode buku mungkin sudah dipakai buku lain.');
        }
    }
    header('Location: buku.php');
    exit;
}

// Hapus buku (tolak jika masih dipakai transaksi peminjaman)
if (isset($_GET['hapus']) && $is_petugas) {
    $id_buku = (int)$_GET['hapus'];
    $cek_q = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE id_buku = $id_buku");
    $cek = $cek_q ? (int)mysqli_fetch_assoc($cek_q)['total'] : 0;

    if ($cek > 0) {
        set_pesan('danger', 'Buku tidak bisa dihapus karena masih tercatat pada transaksi peminjaman.');
    } else {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM buku WHERE id_buku = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id_buku);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Data buku berhasil dihapus.');
        } else {
            set_pesan('danger', 'Gagal menghapus data buku.');
        }
    }
    header('Location: buku.php');
    exit;
}

// Daftar kategori untuk dropdown
$daftar_kategori = [];
$q_kat = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori_buku ORDER BY nama_kategori ASC");
if ($q_kat) {
    while ($k = mysqli_fetch_assoc($q_kat)) {
        $daftar_kategori[] = $k;
    }
}

// Filter dan pencarian buku (judul, penulis, kode, atau kategori)
$cari = trim($_GET['cari'] ?? '');
$filter_kategori = (int)($_GET['kategori'] ?? 0);

$where = [];
$params = [];
$types = '';

if ($cari !== '') {
    $where[] = "(b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ? OR k.nama_kategori LIKE ?)";
    $like = '%' . $cari . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'ssss';
}

if ($filter_kategori > 0) {
    $where[] = "b.id_kategori = ?";
    $params[] = $filter_kategori;
    $types .= 'i';
}

$sql = "
    SELECT b.id_buku, b.id_kategori, b.kode_buku, b.judul, b.penulis, b.tahun, b.stok, k.nama_kategori
    FROM buku b
    JOIN kategori_buku k ON b.id_kategori = k.id_kategori
";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY b.kode_buku ASC";

$data_buku = [];
$stmt = mysqli_prepare($koneksi, $sql);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    if ($hasil) {
        while ($r = mysqli_fetch_assoc($hasil)) {
            $data_buku[] = $r;
        }
    }
}

// Rekap koleksi buku
$rekap_q = mysqli_query($koneksi, "SELECT COUNT(*) AS total_judul, COALESCE(SUM(stok), 0) AS total_stok FROM buku");
$rekap = $rekap_q ? mysqli_fetch_assoc($rekap_q) : ['total_judul' => 0, 'total_stok' => 0];

include 'layout/header.php';
?>

<div class="surface-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" class="d-flex flex-wrap gap-2">
      <input type="text" name="cari" class="form-control form-control-sm" style="width: 230px;" placeholder="Cari judul, penulis, kode..." value="<?= e($cari) ?>">
      <select name="kategori" class="form-select form-select-sm" style="width: 180px;">
        <option value="0">Semua Kategori</option>
        <?php foreach ($daftar_kategori as $k): ?>
          <option value="<?= $k['id_kategori'] ?>" <?= $filter_kategori === (int)$k['id_kategori'] ? 'selected' : '' ?>>
            <?= e($k['nama_kategori']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-sm btn-soft-pink"><i class="bi bi-search"></i> Filter</button>
      <?php if ($cari !== '' || $filter_kategori > 0): ?>
        <a href="buku.php" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <div class="d-flex align-items-center gap-2">
      <span class="badge badge-pink py-2 px-3">
        <?= (int)$rekap['total_judul'] ?> Judul &middot; <?= (int)$rekap['total_stok'] ?> Stok
      </span>
      <?php if ($is_petugas): ?>
        <button class="btn btn-pink btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
          <i class="bi bi-plus-lg"></i> Tambah Buku
        </button>
      <?php endif; ?>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Judul Buku</th>
          <th>Penulis</th>
          <th>Kategori</th>
          <th>Tahun</th>
          <th>Stok</th>
          <th>Status</th>
          <?php if ($is_petugas): ?>
            <th style="width: 145px;">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($data_buku)): ?>
          <tr>
            <td colspan="<?= $is_petugas ? 8 : 7 ?>" class="text-center text-muted py-4">Data tidak ditemukan</td>
          </tr>
        <?php else: ?>
          <?php foreach ($data_buku as $row): ?>
            <tr>
              <td class="fw-semibold"><?= e($row['kode_buku']) ?></td>
              <td><?= e($row['judul']) ?></td>
              <td><?= e($row['penulis']) ?></td>
              <td><span class="badge badge-pink"><?= e($row['nama_kategori']) ?></span></td>
              <td><?= e($row['tahun']) ?></td>
              <td class="fw-semibold"><?= (int)$row['stok'] ?></td>
              <td>
                <?php if ((int)$row['stok'] > 0): ?>
                  <span class="badge bg-success-subtle text-success">Tersedia</span>
                <?php else: ?>
                  <span class="badge bg-danger-subtle text-danger">Habis</span>
                <?php endif; ?>
              </td>
              <?php if ($is_petugas): ?>
                <td>
                  <button class="btn btn-sm btn-soft-pink" data-bs-toggle="modal" data-bs-target="#modalUbah<?= $row['id_buku'] ?>">Edit</button>
                  <a href="buku.php?hapus=<?= $row['id_buku'] ?>"
                     class="btn btn-sm btn-outline-danger"
                     onclick="return confirm('Yakin ingin menghapus buku <?= e($row['judul']) ?>?')">
                    Hapus
                  </a>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($is_petugas): ?>
<!-- Modal Tambah Buku -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Tambah Buku Baru</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="tambah">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Kode Buku <span class="text-danger">*</span></label>
            <input type="text" name="kode_buku" class="form-control" placeholder="Contoh: BK-008" required>
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
            <select name="id_kategori" class="form-select" required>
              <option value="">-- Pilih Kategori --</option>
              <?php foreach ($daftar_kategori as $k): ?>
                <option value="<?= $k['id_kategori'] ?>"><?= e($k['nama_kategori']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Judul Buku <span class="text-danger">*</span></label>
            <input type="text" name="judul" class="form-control" placeholder="Masukkan judul buku" required>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Penulis <span class="text-danger">*</span></label>
            <input type="text" name="penulis" class="form-control" placeholder="Masukkan nama penulis" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tahun Terbit <span class="text-danger">*</span></label>
            <input type="number" name="tahun" class="form-control" min="1950" max="2100" value="<?= date('Y') ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Jumlah Stok <span class="text-danger">*</span></label>
            <input type="number" name="stok" class="form-control" min="0" value="1" required>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-pink">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Ubah Buku -->
<?php foreach ($data_buku as $row): ?>
<div class="modal fade" id="modalUbah<?= $row['id_buku'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Ubah Data Buku</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="ubah">
        <input type="hidden" name="id_buku" value="<?= $row['id_buku'] ?>">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Kode Buku <span class="text-danger">*</span></label>
            <input type="text" name="kode_buku" class="form-control" value="<?= e($row['kode_buku']) ?>" required>
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
            <select name="id_kategori" class="form-select" required>
              <?php foreach ($daftar_kategori as $k): ?>
                <option value="<?= $k['id_kategori'] ?>" <?= (int)$row['id_kategori'] === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                  <?= e($k['nama_kategori']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Judul Buku <span class="text-danger">*</span></label>
            <input type="text" name="judul" class="form-control" value="<?= e($row['judul']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Penulis <span class="text-danger">*</span></label>
            <input type="text" name="penulis" class="form-control" value="<?= e($row['penulis']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tahun Terbit <span class="text-danger">*</span></label>
            <input type="number" name="tahun" class="form-control" min="1950" max="2100" value="<?= e($row['tahun']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Jumlah Stok <span class="text-danger">*</span></label>
            <input type="number" name="stok" class="form-control" min="0" value="<?= (int)$row['stok'] ?>" required>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-pink">Simpan</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php include 'layout/footer.php'; ?>
