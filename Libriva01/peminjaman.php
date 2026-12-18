<?php
require 'config/koneksi.php';
wajib_login();

$is_petugas = ($_SESSION['role'] === 'petugas');
$judul_halaman = $is_petugas ? 'Peminjaman' : 'Pinjaman Saya';
$subjudul_halaman = $is_petugas ? 'Catat transaksi peminjaman dan pengembalian buku' : 'Daftar buku yang kamu pinjam di perpustakaan kelas';

// 1. Tambah transaksi peminjaman (khusus petugas)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_petugas) {
    $id_anggota      = (int)($_POST['id_anggota'] ?? 0);
    $id_buku         = (int)($_POST['id_buku'] ?? 0);
    $tgl_pinjam      = trim($_POST['tgl_pinjam'] ?? '');
    $tgl_jatuh_tempo = trim($_POST['tgl_jatuh_tempo'] ?? '');

    if ($id_anggota <= 0 || $id_buku <= 0 || $tgl_pinjam === '' || $tgl_jatuh_tempo === '') {
        set_pesan('danger', 'Semua field wajib diisi.');
    } elseif ($tgl_jatuh_tempo < $tgl_pinjam) {
        set_pesan('danger', 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.');
    } else {
        // Cek stok buku harus lebih dari 0
        $q_buku = mysqli_query($koneksi, "SELECT judul, stok FROM buku WHERE id_buku = $id_buku");
        $buku = $q_buku ? mysqli_fetch_assoc($q_buku) : null;

        if (!$buku) {
            set_pesan('danger', 'Data buku tidak ditemukan.');
        } elseif ((int)$buku['stok'] <= 0) {
            set_pesan('danger', 'Stok buku "' . $buku['judul'] . '" sedang habis.');
        } else {
            $stmt = mysqli_prepare($koneksi, "
                INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status)
                VALUES (?, ?, ?, ?, 'Dipinjam')
            ");
            mysqli_stmt_bind_param($stmt, 'iiss', $id_anggota, $id_buku, $tgl_pinjam, $tgl_jatuh_tempo);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_query($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id_buku = $id_buku");
                set_pesan('success', 'Peminjaman berhasil dicatat dan stok buku berkurang 1.');
            } else {
                set_pesan('danger', 'Gagal mencatat transaksi peminjaman.');
            }
        }
    }
    header('Location: peminjaman.php');
    exit;
}

// 2. Tandai buku kembali
if (isset($_GET['kembali']) && $is_petugas) {
    $id_pinjam = (int)$_GET['kembali'];
    $q_pinjam = mysqli_query($koneksi, "SELECT id_buku, status FROM peminjaman WHERE id_pinjam = $id_pinjam");
    $pinjam = $q_pinjam ? mysqli_fetch_assoc($q_pinjam) : null;

    if ($pinjam && $pinjam['status'] === 'Dipinjam') {
        $tgl_hari_ini = date('Y-m-d');
        $stmt = mysqli_prepare($koneksi, "
            UPDATE peminjaman
            SET status = 'Kembali', tgl_kembali = ?
            WHERE id_pinjam = ?
        ");
        mysqli_stmt_bind_param($stmt, 'si', $tgl_hari_ini, $id_pinjam);

        if (mysqli_stmt_execute($stmt)) {
            $id_buku = (int)$pinjam['id_buku'];
            mysqli_query($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id_buku = $id_buku");
            set_pesan('success', 'Buku berhasil ditandai kembali dan stok bertambah 1.');
        } else {
            set_pesan('danger', 'Gagal memperbarui status pengembalian.');
        }
    }
    header('Location: peminjaman.php');
    exit;
}

// 3. Hapus transaksi salah
if (isset($_GET['hapus']) && $is_petugas) {
    $id_pinjam = (int)$_GET['hapus'];
    $q_pinjam = mysqli_query($koneksi, "SELECT id_buku, status FROM peminjaman WHERE id_pinjam = $id_pinjam");
    $pinjam = $q_pinjam ? mysqli_fetch_assoc($q_pinjam) : null;

    if ($pinjam) {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM peminjaman WHERE id_pinjam = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id_pinjam);
        if (mysqli_stmt_execute($stmt)) {
            if ($pinjam['status'] === 'Dipinjam') {
                $id_buku = (int)$pinjam['id_buku'];
                mysqli_query($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id_buku = $id_buku");
            }
            set_pesan('success', 'Data transaksi berhasil dihapus.');
        } else {
            set_pesan('danger', 'Gagal menghapus data transaksi.');
        }
    }
    header('Location: peminjaman.php');
    exit;
}

// Data dropdown untuk modal tambah peminjaman
$daftar_anggota = mysqli_query($koneksi, "SELECT id_anggota, nim, nama, kelas FROM anggota ORDER BY nama ASC");
$daftar_buku    = mysqli_query($koneksi, "SELECT id_buku, kode_buku, judul, stok FROM buku ORDER BY judul ASC");

// Filter dan pencarian transaksi
$cari   = trim($_GET['cari'] ?? '');
$status = trim($_GET['status'] ?? '');

$where  = [];
$params = [];
$types  = '';

if (!$is_petugas) {
    $where[]  = "p.id_anggota = ?";
    $params[] = (int)$_SESSION['id_user'];
    $types   .= 'i';
}

if ($cari !== '') {
    $where[]  = "(a.nama LIKE ? OR a.nim LIKE ? OR b.judul LIKE ? OR b.kode_buku LIKE ?)";
    $like     = '%' . $cari . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ssss';
}

if ($status === 'Dipinjam' || $status === 'Kembali') {
    $where[]  = "p.status = ?";
    $params[] = $status;
    $types   .= 's';
} elseif ($status === 'Terlambat') {
    $where[] = "p.status = 'Dipinjam' AND p.tgl_jatuh_tempo < CURDATE()";
}

$sql = "
    SELECT p.id_pinjam, p.tgl_pinjam, p.tgl_jatuh_tempo, p.tgl_kembali, p.status,
           a.nim, a.nama AS nama_anggota,
           b.kode_buku, b.judul
    FROM peminjaman p
    JOIN anggota a ON p.id_anggota = a.id_anggota
    JOIN buku b ON p.id_buku = b.id_buku
";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY p.id_pinjam DESC";

$data_pinjam = [];
$stmt = mysqli_prepare($koneksi, $sql);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    if ($hasil) {
        while ($r = mysqli_fetch_assoc($hasil)) {
            $data_pinjam[] = $r;
        }
    }
}

include 'layout/header.php';
?>

<div class="surface-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="get" class="d-flex flex-wrap gap-2">
      <input type="text" name="cari" class="form-control form-control-sm" style="width: 230px;" placeholder="Cari anggota atau judul buku..." value="<?= e($cari) ?>">
      <select name="status" class="form-select form-select-sm" style="width: 160px;">
        <option value="">Semua Status</option>
        <option value="Dipinjam" <?= $status === 'Dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
        <option value="Terlambat" <?= $status === 'Terlambat' ? 'selected' : '' ?>>Terlambat</option>
        <option value="Kembali" <?= $status === 'Kembali' ? 'selected' : '' ?>>Kembali</option>
      </select>
      <button type="submit" class="btn btn-sm btn-soft-pink"><i class="bi bi-search"></i> Filter</button>
      <?php if ($cari !== '' || $status !== ''): ?>
        <a href="peminjaman.php" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </form>

    <?php if ($is_petugas): ?>
      <button class="btn btn-pink btn-sm" data-bs-toggle="modal" data-bs-target="#modalPinjam">
        <i class="bi bi-plus-lg"></i> Tambah Peminjaman
      </button>
    <?php endif; ?>
  </div>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>Anggota</th>
          <th>Buku</th>
          <th>Tgl Pinjam</th>
          <th>Jatuh Tempo</th>
          <th>Tgl Kembali</th>
          <th>Status</th>
          <?php if ($is_petugas): ?>
            <th style="width: 185px;">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($data_pinjam)): ?>
          <tr>
            <td colspan="<?= $is_petugas ? 8 : 7 ?>" class="text-center text-muted py-4">Data tidak ditemukan</td>
          </tr>
        <?php else: ?>
          <?php $no = 1; foreach ($data_pinjam as $row): ?>
            <?php $terlambat = ($row['status'] === 'Dipinjam' && $row['tgl_jatuh_tempo'] < date('Y-m-d')); ?>
            <tr>
              <td><?= $no++ ?></td>
              <td>
                <div class="fw-semibold"><?= e($row['nama_anggota']) ?></div>
                <small class="text-muted"><?= e($row['nim']) ?></small>
              </td>
              <td>
                <div><?= e($row['judul']) ?></div>
                <small class="text-muted"><?= e($row['kode_buku']) ?></small>
              </td>
              <td><?= tgl_indo($row['tgl_pinjam']) ?></td>
              <td><?= tgl_indo($row['tgl_jatuh_tempo']) ?></td>
              <td><?= tgl_indo($row['tgl_kembali']) ?></td>
              <td>
                <?php if ($row['status'] === 'Kembali'): ?>
                  <span class="badge bg-success-subtle text-success">Kembali</span>
                <?php elseif ($terlambat): ?>
                  <span class="badge bg-danger-subtle text-danger">Terlambat</span>
                <?php else: ?>
                  <span class="badge badge-pink">Dipinjam</span>
                <?php endif; ?>
              </td>
              <?php if ($is_petugas): ?>
                <td>
                  <?php if ($row['status'] === 'Dipinjam'): ?>
                    <a href="peminjaman.php?kembali=<?= $row['id_pinjam'] ?>"
                       class="btn btn-sm btn-pink"
                       onclick="return confirm('Tandai buku <?= e($row['judul']) ?> sudah dikembalikan?')">
                      Kembalikan
                    </a>
                  <?php endif; ?>
                  <a href="peminjaman.php?hapus=<?= $row['id_pinjam'] ?>"
                     class="btn btn-sm btn-outline-danger"
                     onclick="return confirm('Yakin ingin menghapus data transaksi ini?')">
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
<!-- Modal Tambah Peminjaman -->
<div class="modal fade" id="modalPinjam" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Catat Peminjaman Buku</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Pilih Anggota <span class="text-danger">*</span></label>
          <select name="id_anggota" class="form-select" required>
            <option value="">-- Pilih Anggota --</option>
            <?php if ($daftar_anggota): while ($a = mysqli_fetch_assoc($daftar_anggota)): ?>
              <option value="<?= $a['id_anggota'] ?>">
                <?= e($a['nim']) ?> - <?= e($a['nama']) ?> (<?= e($a['kelas']) ?>)
              </option>
            <?php endwhile; endif; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Pilih Buku <span class="text-danger">*</span></label>
          <select name="id_buku" class="form-select" required>
            <option value="">-- Pilih Buku --</option>
            <?php if ($daftar_buku): while ($b = mysqli_fetch_assoc($daftar_buku)): ?>
              <option value="<?= $b['id_buku'] ?>" <?= (int)$b['stok'] <= 0 ? 'disabled' : '' ?>>
                [<?= e($b['kode_buku']) ?>] <?= e($b['judul']) ?> (Stok: <?= (int)$b['stok'] ?>)
              </option>
            <?php endwhile; endif; ?>
          </select>
          <div class="form-text">Buku dengan stok 0 tidak bisa dipilih.</div>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tanggal Pinjam <span class="text-danger">*</span></label>
            <input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>
            <input type="date" name="tgl_jatuh_tempo" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-pink">Simpan Peminjaman</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php include 'layout/footer.php'; ?>
