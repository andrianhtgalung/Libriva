<?php
require 'config/koneksi.php';
wajib_petugas();

$judul_halaman = 'Dashboard';
$subjudul_halaman = 'Ringkasan aktivitas perpustakaan kelas';

// 4 angka utama dashboard
$jml_buku = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM buku"))['total'];
$jml_anggota = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM anggota"))['total'];
$jml_dipinjam = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Dipinjam'"))['total'];
$jml_terlambat = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE()"))['total'];

// Transaksi terbaru (5 data)
$hasil_terbaru = mysqli_query($koneksi, "
    SELECT p.id_pinjam, p.tgl_pinjam, p.tgl_jatuh_tempo, p.status,
           a.nama AS nama_anggota, a.nim,
           b.judul, b.kode_buku
    FROM peminjaman p
    JOIN anggota a ON p.id_anggota = a.id_anggota
    JOIN buku b ON p.id_buku = b.id_buku
    ORDER BY p.id_pinjam DESC
    LIMIT 5
");

// Distribusi kategori buku (aman untuk MySQL 8 ONLY_FULL_GROUP_BY)
$hasil_kat = mysqli_query($koneksi, "
    SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_buku) AS jumlah_buku
    FROM kategori_buku k
    LEFT JOIN buku b ON k.id_kategori = b.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY jumlah_buku DESC, k.nama_kategori ASC
");

// Buku terpopuler (paling sering dipinjam)
$hasil_populer = mysqli_query($koneksi, "
    SELECT b.id_buku, b.judul, b.kode_buku, COUNT(p.id_pinjam) AS total_pinjam
    FROM buku b
    LEFT JOIN peminjaman p ON b.id_buku = p.id_buku
    GROUP BY b.id_buku, b.judul, b.kode_buku
    ORDER BY total_pinjam DESC, b.judul ASC
    LIMIT 4
");

include 'layout/header.php';
?>

<!-- Baris KPI seperti versi pertama -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="kpi-box">
      <div>
        <div class="kpi-num"><?= $jml_buku ?></div>
        <div class="kpi-label">Jumlah Buku</div>
      </div>
      <div class="kpi-icon pink"><i class="bi bi-journal-bookmark-fill"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi-box">
      <div>
        <div class="kpi-num"><?= $jml_anggota ?></div>
        <div class="kpi-label">Jumlah Anggota</div>
      </div>
      <div class="kpi-icon teal"><i class="bi bi-people-fill"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi-box">
      <div>
        <div class="kpi-num"><?= $jml_dipinjam ?></div>
        <div class="kpi-label">Buku Dipinjam</div>
      </div>
      <div class="kpi-icon amber"><i class="bi bi-arrow-left-right"></i></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi-box">
      <div>
        <div class="kpi-num text-danger"><?= $jml_terlambat ?></div>
        <div class="kpi-label">Transaksi Terlambat</div>
      </div>
      <div class="kpi-icon danger"><i class="bi bi-exclamation-triangle-fill"></i></div>
    </div>
  </div>
</div>

<!-- Konten 2 kolom seperti versi pertama -->
<div class="row g-4">
  <div class="col-lg-8">
    <div class="surface-card p-3 p-md-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fs-6 fw-bold mb-0"><i class="bi bi-clock-history me-2" style="color: var(--pink-primary);"></i>Transaksi Terbaru</h2>
        <a href="peminjaman.php" class="btn btn-soft-pink btn-sm">Lihat Semua</a>
      </div>

      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Anggota</th>
              <th>Buku</th>
              <th>Tgl Pinjam</th>
              <th>Jatuh Tempo</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$hasil_terbaru || mysqli_num_rows($hasil_terbaru) === 0): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan</td>
              </tr>
            <?php else: ?>
              <?php while ($row = mysqli_fetch_assoc($hasil_terbaru)): ?>
                <?php $terlambat = ($row['status'] === 'Dipinjam' && $row['tgl_jatuh_tempo'] < date('Y-m-d')); ?>
                <tr>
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
                  <td>
                    <?php if ($row['status'] === 'Kembali'): ?>
                      <span class="badge bg-success-subtle text-success">Kembali</span>
                    <?php elseif ($terlambat): ?>
                      <span class="badge bg-danger-subtle text-danger">Terlambat</span>
                    <?php else: ?>
                      <span class="badge badge-pink">Dipinjam</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4 d-flex flex-column gap-4">
    <div class="surface-card p-3 p-md-4">
      <h2 class="fs-6 fw-bold mb-3"><i class="bi bi-bar-chart-fill me-2" style="color: var(--pink-primary);"></i>Distribusi Kategori</h2>
      <div class="d-flex flex-column gap-3">
        <?php if ($hasil_kat && mysqli_num_rows($hasil_kat) > 0): ?>
          <?php while ($k = mysqli_fetch_assoc($hasil_kat)): ?>
            <?php $persen = $jml_buku > 0 ? round(((int)$k['jumlah_buku'] / $jml_buku) * 100) : 0; ?>
            <div>
              <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold"><?= e($k['nama_kategori']) ?></span>
                <span class="text-muted"><?= (int)$k['jumlah_buku'] ?> buku</span>
              </div>
              <div class="progress progress-pink">
                <div class="progress-bar" style="width: <?= $persen ?>%"></div>
              </div>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="text-muted small">Belum ada kategori.</div>
        <?php endif; ?>
      </div>
    </div>

    <div class="surface-card p-3 p-md-4">
      <h2 class="fs-6 fw-bold mb-3"><i class="bi bi-star-fill me-2 text-warning"></i>Buku Terpopuler</h2>
      <div class="d-flex flex-column gap-2">
        <?php if ($hasil_populer && mysqli_num_rows($hasil_populer) > 0): ?>
          <?php while ($bp = mysqli_fetch_assoc($hasil_populer)): ?>
            <div class="d-flex align-items-center justify-content-between gap-2 py-1 border-bottom">
              <div class="min-w-0">
                <div class="fw-semibold small text-truncate"><?= e($bp['judul']) ?></div>
                <div class="text-muted" style="font-size: 0.74rem;"><?= e($bp['kode_buku']) ?></div>
              </div>
              <span class="badge badge-pink flex-shrink-0"><?= (int)$bp['total_pinjam'] ?>x</span>
            </div>
          <?php endwhile; ?>
        <?php else: ?>
          <div class="text-muted small">Belum ada data peminjaman.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'layout/footer.php'; ?>
