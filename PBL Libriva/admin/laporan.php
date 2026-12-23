<?php
require_once __DIR__ . '/../config/config.php';
require_petugas();

$pdo = db();

$tab = (string) ($_GET['tab'] ?? 'aktif');
if (!in_array($tab, ['aktif', 'riwayat', 'populer'], true)) {
    $tab = 'aktif';
}

// Data referensi filter
$categories = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori_buku ORDER BY nama_kategori ASC')->fetchAll();
$members = $pdo->query('SELECT id_anggota, nim, nama, kelas FROM anggota ORDER BY nama ASC')->fetchAll();

// Filter umum
$idKategori = (int) ($_GET['kategori'] ?? 0);
$kondisi = (string) ($_GET['kondisi'] ?? '');
$idAnggota = (int) ($_GET['id_anggota'] ?? 0);
$statusFilter = (string) ($_GET['status'] ?? '');
$tglDari = trim((string) ($_GET['tgl_dari'] ?? ''));
$tglSampai = trim((string) ($_GET['tgl_sampai'] ?? ''));

if ($tglDari !== '' && !is_valid_date($tglDari)) {
    $tglDari = '';
}
if ($tglSampai !== '' && !is_valid_date($tglSampai)) {
    $tglSampai = '';
}

$exportUrl = build_query_url('admin/laporan_export.php', [
    'tab' => $tab,
    'kategori' => $idKategori > 0 ? $idKategori : '',
    'kondisi' => $kondisi,
    'id_anggota' => $idAnggota > 0 ? $idAnggota : '',
    'status' => $statusFilter,
    'tgl_dari' => $tglDari,
    'tgl_sampai' => $tglSampai,
]);

$pageTitle = 'Rekap & Laporan — ' . APP_NAME;
$topbarTitle = 'Rekap & Pelaporan Sederhana';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-header no-print">
  <div>
    <h1>Rekap &amp; Pelaporan Sederhana</h1>
    <p>Laporan peminjaman aktif, riwayat per anggota/periode, dan rekap buku paling sering dipinjam (FR-07).</p>
  </div>
  <div class="page-actions">
    <a class="btn btn-success" href="<?= e($exportUrl) ?>">
      <?= svg_icon('download', 'icon icon-sm') ?>
      <span>Cetak Laporan (Excel)</span>
    </a>
  </div>
</div>

<!-- Header khusus saat dicetak -->
<div class="print-only">
  <h2 style="font-family:Georgia,serif; color:#B03060; margin:0 0 4px;">
    <?= e(APP_NAME) ?> — <?= e(APP_SUBTITLE) ?>
  </h2>
  <div style="font-size:0.9rem; color:#4A5560;">
    <?php if ($tab === 'aktif'): ?>
      Laporan Daftar Buku Sedang Dipinjam
    <?php elseif ($tab === 'riwayat'): ?>
      Laporan Riwayat Peminjaman
    <?php else: ?>
      Rekap Jumlah Peminjaman per Buku
    <?php endif; ?>
    • Dicetak pada <?= e(format_tanggal(date('Y-m-d'), false)) ?>
  </div>
</div>

<!-- Navigasi Tab Laporan -->
<div class="tabs no-print">
  <a class="tab-link<?= $tab === 'aktif' ? ' active' : '' ?>" href="<?= e(url('admin/laporan.php?tab=aktif')) ?>">
    <?= svg_icon('clock', 'icon icon-sm') ?>
    <span>Buku Sedang Dipinjam</span>
  </a>
  <a class="tab-link<?= $tab === 'riwayat' ? ' active' : '' ?>" href="<?= e(url('admin/laporan.php?tab=riwayat')) ?>">
    <?= svg_icon('calendar', 'icon icon-sm') ?>
    <span>Riwayat Peminjaman</span>
  </a>
  <a class="tab-link<?= $tab === 'populer' ? ' active' : '' ?>" href="<?= e(url('admin/laporan.php?tab=populer')) ?>">
    <?= svg_icon('chart', 'icon icon-sm') ?>
    <span>Rekap per Buku</span>
  </a>
</div>

<?php if ($tab === 'aktif'): ?>
  <?php
    $sql = "
        SELECT
            p.id_pinjam,
            p.tgl_pinjam,
            p.tgl_jatuh_tempo,
            p.status,
            b.id_buku,
            b.kode_buku,
            b.judul,
            k.nama_kategori,
            a.nim,
            a.nama AS nama_anggota,
            a.kelas
        FROM peminjaman p
        INNER JOIN buku b ON b.id_buku = p.id_buku
        INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
        INNER JOIN anggota a ON a.id_anggota = p.id_anggota
        WHERE p.status = 'Dipinjam'
    ";
    $params = [];
    if ($idKategori > 0) {
        $sql .= ' AND b.id_kategori = :kategori';
        $params[':kategori'] = $idKategori;
    }
    if ($kondisi === 'terlambat') {
        $sql .= ' AND p.tgl_jatuh_tempo < CURDATE()';
    } elseif ($kondisi === 'tepat') {
        $sql .= ' AND p.tgl_jatuh_tempo >= CURDATE()';
    }
    $sql .= ' ORDER BY p.tgl_jatuh_tempo ASC, p.id_pinjam ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $jmlTerlambat = 0;
    $uniqueBooks = [];
    foreach ($rows as $r) {
        if (is_terlambat($r['status'], $r['tgl_jatuh_tempo'])) {
            $jmlTerlambat++;
        }
        $uniqueBooks[(int) $r['id_buku']] = true;
    }
    $jmlTepat = count($rows) - $jmlTerlambat;
  ?>

  <div class="card no-print">
    <div class="card-body tight">
      <form class="filter-bar" method="get" action="<?= e(url('admin/laporan.php')) ?>">
        <input type="hidden" name="tab" value="aktif">
        <div class="filter-field">
          <label for="kategori">Kategori Buku</label>
          <select id="kategori" name="kategori">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $kat): ?>
              <option value="<?= e($kat['id_kategori']) ?>" <?= $idKategori === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
                <?= e($kat['nama_kategori']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-field">
          <label for="kondisi">Kondisi Jatuh Tempo</label>
          <select id="kondisi" name="kondisi">
            <option value="">Semua</option>
            <option value="terlambat" <?= $kondisi === 'terlambat' ? 'selected' : '' ?>>Terlambat</option>
            <option value="tepat" <?= $kondisi === 'tepat' ? 'selected' : '' ?>>Masih Dalam Batas</option>
          </select>
        </div>
        <div class="filter-actions">
          <button type="submit" class="btn btn-primary"><?= svg_icon('filter', 'icon icon-sm') ?> Terapkan</button>
          <?php if ($idKategori > 0 || $kondisi !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/laporan.php?tab=aktif')) ?>">Reset</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="summary-strip">
    <div class="summary-pill">
      <div class="sp-label">Total Buku Sedang Dipinjam</div>
      <div class="sp-value"><?= count($rows) ?> transaksi</div>
    </div>
    <div class="summary-pill">
      <div class="sp-label">Jumlah Judul Berbeda</div>
      <div class="sp-value"><?= count($uniqueBooks) ?> judul</div>
    </div>
    <div class="summary-pill warn">
      <div class="sp-label">Masih Dalam Batas Waktu</div>
      <div class="sp-value"><?= e($jmlTepat) ?> transaksi</div>
    </div>
    <div class="summary-pill danger">
      <div class="sp-label">Melewati Jatuh Tempo</div>
      <div class="sp-value"><?= e($jmlTerlambat) ?> transaksi</div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Buku Sedang Dipinjam</h2>
      <span class="badge badge-neutral">Total: <?= count($rows) ?></span>
    </div>
    <?php if (empty($rows)): ?>
      <div class="empty-state">
        <?= svg_icon('check-circle', 'icon') ?>
        <h3>Tidak ada buku yang sedang dipinjam</h3>
        <p>Tidak ditemukan transaksi aktif yang cocok dengan filter yang dipilih.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:50px;">No</th>
              <th>Kode</th>
              <th>Judul Buku</th>
              <th>Kategori</th>
              <th>NIM</th>
              <th>Nama Peminjam</th>
              <th>Kelas</th>
              <th>Tgl Pinjam</th>
              <th>Jatuh Tempo</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <?php $late = is_terlambat($r['status'], $r['tgl_jatuh_tempo']); ?>
              <tr>
                <td class="text-muted"><?= $i + 1 ?></td>
                <td class="nowrap"><span class="code-chip"><?= e($r['kode_buku']) ?></span></td>
                <td class="cell-primary"><?= e($r['judul']) ?></td>
                <td><?= e($r['nama_kategori']) ?></td>
                <td class="nowrap"><?= e($r['nim']) ?></td>
                <td><?= e($r['nama_anggota']) ?></td>
                <td class="nowrap"><?= e($r['kelas']) ?></td>
                <td class="nowrap"><?= e(format_tanggal($r['tgl_pinjam'])) ?></td>
                <td class="nowrap"><?= e(format_tanggal($r['tgl_jatuh_tempo'])) ?></td>
                <td class="nowrap">
                  <?php if ($late): ?>
                    <span class="badge badge-danger">Terlambat <?= e(hari_terlambat($r['tgl_jatuh_tempo'])) ?> hari</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Dalam batas waktu</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

<?php elseif ($tab === 'riwayat'): ?>
  <?php
    $sql = "
        SELECT
            p.id_pinjam,
            p.tgl_pinjam,
            p.tgl_jatuh_tempo,
            p.tgl_kembali,
            p.status,
            b.kode_buku,
            b.judul,
            a.nim,
            a.nama AS nama_anggota,
            a.kelas
        FROM peminjaman p
        INNER JOIN buku b ON b.id_buku = p.id_buku
        INNER JOIN anggota a ON a.id_anggota = p.id_anggota
        WHERE 1=1
    ";
    $params = [];
    if ($idAnggota > 0) {
        $sql .= ' AND p.id_anggota = :id_anggota';
        $params[':id_anggota'] = $idAnggota;
    }
    if ($statusFilter === 'Dipinjam' || $statusFilter === 'Kembali') {
        $sql .= ' AND p.status = :status';
        $params[':status'] = $statusFilter;
    }
    if ($tglDari !== '') {
        $sql .= ' AND p.tgl_pinjam >= :dari';
        $params[':dari'] = $tglDari;
    }
    if ($tglSampai !== '') {
        $sql .= ' AND p.tgl_pinjam <= :sampai';
        $params[':sampai'] = $tglSampai;
    }
    $sql .= ' ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $jmlDipinjam = 0;
    $jmlKembali = 0;
    foreach ($rows as $r) {
        if ($r['status'] === 'Dipinjam') {
            $jmlDipinjam++;
        } else {
            $jmlKembali++;
        }
    }
  ?>

  <div class="card no-print">
    <div class="card-body tight">
      <form class="filter-bar" method="get" action="<?= e(url('admin/laporan.php')) ?>">
        <input type="hidden" name="tab" value="riwayat">
        <div class="filter-field wide">
          <label for="id_anggota">Anggota</label>
          <select id="id_anggota" name="id_anggota">
            <option value="">Semua Anggota</option>
            <?php foreach ($members as $m): ?>
              <option value="<?= e($m['id_anggota']) ?>" <?= $idAnggota === (int) $m['id_anggota'] ? 'selected' : '' ?>>
                <?= e($m['nama']) ?> — <?= e($m['nim']) ?> (<?= e($m['kelas']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="">Semua Status</option>
            <option value="Dipinjam" <?= $statusFilter === 'Dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
            <option value="Kembali" <?= $statusFilter === 'Kembali' ? 'selected' : '' ?>>Kembali</option>
          </select>
        </div>
        <div class="filter-field">
          <label for="tgl_dari">Dari Tgl Pinjam</label>
          <input type="date" id="tgl_dari" name="tgl_dari" value="<?= e($tglDari) ?>">
        </div>
        <div class="filter-field">
          <label for="tgl_sampai">Sampai Tgl Pinjam</label>
          <input type="date" id="tgl_sampai" name="tgl_sampai" value="<?= e($tglSampai) ?>">
        </div>
        <div class="filter-actions">
          <button type="submit" class="btn btn-primary"><?= svg_icon('filter', 'icon icon-sm') ?> Terapkan</button>
          <?php if ($idAnggota > 0 || $statusFilter !== '' || $tglDari !== '' || $tglSampai !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/laporan.php?tab=riwayat')) ?>">Reset</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="summary-strip">
    <div class="summary-pill">
      <div class="sp-label">Total Transaksi pada Periode/Filter</div>
      <div class="sp-value"><?= count($rows) ?> transaksi</div>
    </div>
    <div class="summary-pill warn">
      <div class="sp-label">Masih Dipinjam</div>
      <div class="sp-value"><?= e($jmlDipinjam) ?> transaksi</div>
    </div>
    <div class="summary-pill">
      <div class="sp-label">Sudah Dikembalikan</div>
      <div class="sp-value"><?= e($jmlKembali) ?> transaksi</div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Riwayat Peminjaman per Anggota / Periode</h2>
      <span class="badge badge-neutral">Total: <?= count($rows) ?></span>
    </div>
    <?php if (empty($rows)): ?>
      <div class="empty-state">
        <?= svg_icon('calendar', 'icon') ?>
        <h3>Belum ada riwayat pada filter ini</h3>
        <p>Coba perluas rentang tanggal atau pilih semua anggota.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:50px;">No</th>
              <th>Tgl Pinjam</th>
              <th>Jatuh Tempo</th>
              <th>Tgl Kembali</th>
              <th>Kode &amp; Judul Buku</th>
              <th>Anggota</th>
              <th>Kelas</th>
              <th class="text-center">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <tr>
                <td class="text-muted"><?= $i + 1 ?></td>
                <td class="nowrap"><?= e(format_tanggal($r['tgl_pinjam'])) ?></td>
                <td class="nowrap"><?= e(format_tanggal($r['tgl_jatuh_tempo'])) ?></td>
                <td class="nowrap"><?= e(format_tanggal($r['tgl_kembali'])) ?></td>
                <td>
                  <div class="cell-primary"><?= e($r['judul']) ?></div>
                  <div class="cell-sub"><span class="code-chip"><?= e($r['kode_buku']) ?></span></div>
                </td>
                <td>
                  <div class="cell-primary"><?= e($r['nama_anggota']) ?></div>
                  <div class="cell-sub"><?= e($r['nim']) ?></div>
                </td>
                <td class="nowrap"><?= e($r['kelas']) ?></td>
                <td class="text-center nowrap">
                  <?php if ($r['status'] === 'Kembali'): ?>
                    <span class="badge badge-success">Kembali</span>
                  <?php elseif (is_terlambat($r['status'], $r['tgl_jatuh_tempo'])): ?>
                    <span class="badge badge-danger">Dipinjam (Terlambat)</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Dipinjam</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

<?php else: ?>
  <?php
    $joinCond = 'p.id_buku = b.id_buku';
    $params = [];
    if ($tglDari !== '') {
        $joinCond .= ' AND p.tgl_pinjam >= :dari';
        $params[':dari'] = $tglDari;
    }
    if ($tglSampai !== '') {
        $joinCond .= ' AND p.tgl_pinjam <= :sampai';
        $params[':sampai'] = $tglSampai;
    }

    $sql = "
        SELECT
            b.id_buku,
            b.kode_buku,
            b.judul,
            b.penulis,
            b.stok,
            k.nama_kategori,
            COUNT(p.id_pinjam) AS total_pinjam,
            SUM(CASE WHEN p.status = 'Dipinjam' THEN 1 ELSE 0 END) AS sedang_dipinjam
        FROM buku b
        INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
        LEFT JOIN peminjaman p ON {$joinCond}
        WHERE 1=1
    ";
    if ($idKategori > 0) {
        $sql .= ' AND b.id_kategori = :kategori';
        $params[':kategori'] = $idKategori;
    }
    $sql .= '
        GROUP BY b.id_buku, b.kode_buku, b.judul, b.penulis, b.stok, k.nama_kategori
        ORDER BY total_pinjam DESC, b.judul ASC
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $totalSemuaPinjam = 0;
    $judulPernahDipinjam = 0;
    $maxPinjam = 1;
    $bukuTerpopuler = '—';
    foreach ($rows as $idx => $r) {
        $jml = (int) $r['total_pinjam'];
        $totalSemuaPinjam += $jml;
        if ($jml > 0) {
            $judulPernahDipinjam++;
        }
        if ($idx === 0 && $jml > 0) {
            $bukuTerpopuler = $r['judul'] . ' (' . $jml . '×)';
            $maxPinjam = $jml;
        }
    }
  ?>

  <div class="card no-print">
    <div class="card-body tight">
      <form class="filter-bar" method="get" action="<?= e(url('admin/laporan.php')) ?>">
        <input type="hidden" name="tab" value="populer">
        <div class="filter-field">
          <label for="kategori">Kategori Buku</label>
          <select id="kategori" name="kategori">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $kat): ?>
              <option value="<?= e($kat['id_kategori']) ?>" <?= $idKategori === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
                <?= e($kat['nama_kategori']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="filter-field">
          <label for="tgl_dari">Dari Tgl Pinjam</label>
          <input type="date" id="tgl_dari" name="tgl_dari" value="<?= e($tglDari) ?>">
        </div>
        <div class="filter-field">
          <label for="tgl_sampai">Sampai Tgl Pinjam</label>
          <input type="date" id="tgl_sampai" name="tgl_sampai" value="<?= e($tglSampai) ?>">
        </div>
        <div class="filter-actions">
          <button type="submit" class="btn btn-primary"><?= svg_icon('filter', 'icon icon-sm') ?> Terapkan</button>
          <?php if ($idKategori > 0 || $tglDari !== '' || $tglSampai !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url('admin/laporan.php?tab=populer')) ?>">Reset</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <div class="summary-strip">
    <div class="summary-pill">
      <div class="sp-label">Total Seluruh Peminjaman</div>
      <div class="sp-value"><?= e($totalSemuaPinjam) ?> kali</div>
    </div>
    <div class="summary-pill">
      <div class="sp-label">Judul Pernah Dipinjam</div>
      <div class="sp-value"><?= e($judulPernahDipinjam) ?> dari <?= count($rows) ?> judul</div>
    </div>
    <div class="summary-pill warn span-2">
      <div class="sp-label">Buku Paling Sering Dipinjam</div>
      <div class="sp-value" style="font-size:1.05rem;"><?= e($bukuTerpopuler) ?></div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Rekap Jumlah Peminjaman per Buku</h2>
      <span class="badge badge-neutral"><?= count($rows) ?> judul buku</span>
    </div>
    <?php if (empty($rows)): ?>
      <div class="empty-state">
        <?= svg_icon('chart', 'icon') ?>
        <h3>Belum ada data buku</h3>
        <p>Tambahkan buku dan transaksi peminjaman untuk melihat rekap.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:65px;">Peringkat</th>
              <th>Kode</th>
              <th>Judul &amp; Penulis</th>
              <th>Kategori</th>
              <th class="text-center">Stok Saat Ini</th>
              <th class="text-center">Sedang Dipinjam</th>
              <th class="text-center">Total Dipinjam</th>
              <th style="min-width:150px;">Popularitas</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <?php
                $jml = (int) $r['total_pinjam'];
                $pct = $jml > 0 ? max(8, (int) round(($jml / $maxPinjam) * 100)) : 0;
              ?>
              <tr>
                <td class="text-center">
                  <?php if ($i === 0 && $jml > 0): ?>
                    <span class="badge badge-warning">#1</span>
                  <?php else: ?>
                    <span class="text-muted"><?= $i + 1 ?></span>
                  <?php endif; ?>
                </td>
                <td class="nowrap"><span class="code-chip"><?= e($r['kode_buku']) ?></span></td>
                <td>
                  <div class="cell-primary"><?= e($r['judul']) ?></div>
                  <div class="cell-sub"><?= e($r['penulis']) ?></div>
                </td>
                <td><?= e($r['nama_kategori']) ?></td>
                <td class="text-center"><?= e($r['stok']) ?></td>
                <td class="text-center"><?= e((int) $r['sedang_dipinjam']) ?></td>
                <td class="text-center"><strong><?= e($jml) ?>×</strong></td>
                <td>
                  <div class="progress-track">
                    <div class="progress-fill" style="width:<?= $pct ?>%;"></div>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
