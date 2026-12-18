<?php
require 'config/koneksi.php';
wajib_petugas();

$judul_halaman = 'Data Anggota';
$subjudul_halaman = 'Daftar mahasiswa anggota perpustakaan kelas';

// Tambah atau ubah anggota
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi  = $_POST['aksi'] ?? '';
    $nim   = trim($_POST['nim'] ?? '');
    $nama  = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');

    if ($nim === '' || $nama === '' || $kelas === '' || $no_hp === '') {
        set_pesan('danger', 'Semua field wajib diisi.');
    } elseif ($aksi === 'tambah') {
        $stmt = mysqli_prepare($koneksi, "
            INSERT INTO anggota (nim, nama, kelas, no_hp)
            VALUES (?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param($stmt, 'ssss', $nim, $nama, $kelas, $no_hp);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Data anggota berhasil ditambahkan.');
        } else {
            set_pesan('danger', 'Gagal menambah anggota. NIM mungkin sudah terdaftar.');
        }
    } elseif ($aksi === 'ubah') {
        $id_anggota = (int)($_POST['id_anggota'] ?? 0);
        $stmt = mysqli_prepare($koneksi, "
            UPDATE anggota
            SET nim = ?, nama = ?, kelas = ?, no_hp = ?
            WHERE id_anggota = ?
        ");
        mysqli_stmt_bind_param($stmt, 'ssssi', $nim, $nama, $kelas, $no_hp, $id_anggota);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Data anggota berhasil diubah.');
        } else {
            set_pesan('danger', 'Gagal mengubah anggota. NIM mungkin sudah dipakai anggota lain.');
        }
    }
    header('Location: anggota.php');
    exit;
}

// Hapus anggota (tolak jika masih dipakai di tabel peminjaman)
if (isset($_GET['hapus'])) {
    $id_anggota = (int)$_GET['hapus'];
    $cek_q = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE id_anggota = $id_anggota");
    $cek = $cek_q ? (int)mysqli_fetch_assoc($cek_q)['total'] : 0;

    if ($cek > 0) {
        set_pesan('danger', 'Anggota tidak bisa dihapus karena masih memiliki data transaksi peminjaman.');
    } else {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM anggota WHERE id_anggota = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id_anggota);
        if (mysqli_stmt_execute($stmt)) {
            set_pesan('success', 'Data anggota berhasil dihapus.');
        } else {
            set_pesan('danger', 'Gagal menghapus data anggota.');
        }
    }
    header('Location: anggota.php');
    exit;
}

// Pencarian anggota
$cari = trim($_GET['cari'] ?? '');
$data_anggota = [];

if ($cari !== '') {
    $like = '%' . $cari . '%';
    $stmt = mysqli_prepare($koneksi, "
        SELECT id_anggota, nim, nama, kelas, no_hp
        FROM anggota
        WHERE nim LIKE ? OR nama LIKE ? OR kelas LIKE ?
        ORDER BY nama ASC
    ");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);
        if ($hasil) {
            while ($r = mysqli_fetch_assoc($hasil)) {
                $data_anggota[] = $r;
            }
        }
    }
} else {
    $hasil = mysqli_query($koneksi, "SELECT id_anggota, nim, nama, kelas, no_hp FROM anggota ORDER BY nama ASC");
    if ($hasil) {
        while ($r = mysqli_fetch_assoc($hasil)) {
            $data_anggota[] = $r;
        }
    }
}

include 'layout/header.php';
?>

<div class="surface-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" class="d-flex flex-wrap gap-2">
      <input type="text" name="cari" class="form-control form-control-sm" style="width: 240px;" placeholder="Cari NIM, nama, atau kelas..." value="<?= e($cari) ?>">
      <button type="submit" class="btn btn-sm btn-soft-pink"><i class="bi bi-search"></i> Cari</button>
      <?php if ($cari !== ''): ?>
        <a href="anggota.php" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <button class="btn btn-pink btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambah">
      <i class="bi bi-plus-lg"></i> Tambah Anggota
    </button>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width: 55px;">No</th>
          <th>NIM</th>
          <th>Nama Lengkap</th>
          <th>Kelas</th>
          <th>No. HP</th>
          <th style="width: 145px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($data_anggota)): ?>
          <tr>
            <td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan</td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($data_anggota as $row): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td class="fw-semibold"><?= e($row['nim']) ?></td>
              <td><?= e($row['nama']) ?></td>
              <td><span class="badge badge-pink"><?= e($row['kelas']) ?></span></td>
              <td><?= e($row['no_hp']) ?></td>
              <td>
                <button class="btn btn-sm btn-soft-pink" data-bs-toggle="modal" data-bs-target="#modalUbah<?= $row['id_anggota'] ?>">Edit</button>
                <a href="anggota.php?hapus=<?= $row['id_anggota'] ?>"
                   class="btn btn-sm btn-outline-danger"
                   onclick="return confirm('Yakin ingin menghapus anggota <?= e($row['nama']) ?>?')">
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

<!-- Modal Tambah Anggota -->
<div class="modal fade" id="modalTambah" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Tambah Anggota Baru</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="tambah">
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIM <span class="text-danger">*</span></label>
          <input type="text" name="nim" class="form-control" placeholder="Contoh: 3312601050" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="nama" class="form-control" placeholder="Masukkan nama mahasiswa" required>
        </div>
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Kelas <span class="text-danger">*</span></label>
            <input type="text" name="kelas" class="form-control" value="IF1B" required>
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">No. HP <span class="text-danger">*</span></label>
            <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required>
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

<!-- Modal Ubah Anggota -->
<?php foreach ($data_anggota as $row): ?>
<div class="modal fade" id="modalUbah<?= $row['id_anggota'] ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Ubah Data Anggota</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="aksi" value="ubah">
        <input type="hidden" name="id_anggota" value="<?= $row['id_anggota'] ?>">
        <div class="mb-3">
          <label class="form-label small fw-semibold">NIM <span class="text-danger">*</span></label>
          <input type="text" name="nim" class="form-control" value="<?= e($row['nim']) ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
          <input type="text" name="nama" class="form-control" value="<?= e($row['nama']) ?>" required>
        </div>
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label small fw-semibold">Kelas <span class="text-danger">*</span></label>
            <input type="text" name="kelas" class="form-control" value="<?= e($row['kelas']) ?>" required>
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-semibold">No. HP <span class="text-danger">*</span></label>
            <input type="text" name="no_hp" class="form-control" value="<?= e($row['no_hp']) ?>" required>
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

<?php include 'layout/footer.php'; ?>
