<?php
require_once __DIR__ . '/../config/config.php';
require_petugas();

$pdo = db();
$today = date('Y-m-d');
$defaultDue = date('Y-m-d', strtotime('+' . DEFAULT_LOAN_DAYS . ' days'));

// Proses transaksi POST (Pinjam / Kembali / Perpanjang / Hapus) — FR-03, FR-05, FR-06
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('admin/peminjaman.php');
    $action = (string) ($_POST['action'] ?? '');

    // 1. Catat Peminjaman Baru (Validasi stok atomik — FR-05)
    if ($action === 'borrow') {
        $idAnggota = (int) ($_POST['id_anggota'] ?? 0);
        $idBuku = (int) ($_POST['id_buku'] ?? 0);
        $tglPinjam = trim((string) ($_POST['tgl_pinjam'] ?? ''));
        $tglJatuhTempo = trim((string) ($_POST['tgl_jatuh_tempo'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if ($idAnggota <= 0 || $idBuku <= 0) {
            set_flash('error', 'Silakan pilih anggota dan buku yang akan dipinjam.');
            redirect('admin/peminjaman.php?baru=1');
        }
        if (!is_valid_date($tglPinjam) || !is_valid_date($tglJatuhTempo)) {
            set_flash('error', 'Format tanggal pinjam atau tanggal jatuh tempo tidak valid.');
            redirect('admin/peminjaman.php?baru=1');
        }
        if ($tglJatuhTempo < $tglPinjam) {
            set_flash('error', 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.');
            redirect('admin/peminjaman.php?baru=1');
        }
        if (mb_strlen($catatan) > 255) {
            $catatan = mb_substr($catatan, 0, 255);
        }

        try {
            $pdo->beginTransaction();

            // Pastikan anggota ada
            $stmtAnggota = $pdo->prepare('SELECT nama FROM anggota WHERE id_anggota = :id');
            $stmtAnggota->execute([':id' => $idAnggota]);
            $anggota = $stmtAnggota->fetch();
            if (!$anggota) {
                $pdo->rollBack();
                set_flash('error', 'Data anggota tidak ditemukan.');
                redirect('admin/peminjaman.php');
            }

            // Kunci baris buku untuk mencegah kondisi balap (race condition) stok
            $stmtBuku = $pdo->prepare('SELECT kode_buku, judul, stok FROM buku WHERE id_buku = :id FOR UPDATE');
            $stmtBuku->execute([':id' => $idBuku]);
            $buku = $stmtBuku->fetch();
            if (!$buku) {
                $pdo->rollBack();
                set_flash('error', 'Data buku tidak ditemukan.');
                redirect('admin/peminjaman.php');
            }

            // FR-05: Peminjaman hanya diizinkan jika stok > 0
            if ((int) $buku['stok'] <= 0) {
                $pdo->rollBack();
                set_flash(
                    'error',
                    "Peminjaman ditolak: stok buku \"{$buku['judul']}\" ({$buku['kode_buku']}) sedang habis (0 tersedia)."
                );
                redirect('admin/peminjaman.php?baru=1&id_buku=' . $idBuku);
            }

            // Simpan transaksi peminjaman
            $ins = $pdo->prepare("
                INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, tgl_kembali, status, catatan)
                VALUES (:id_anggota, :id_buku, :tgl_pinjam, :tgl_jatuh_tempo, NULL, 'Dipinjam', :catatan)
            ");
            $ins->execute([
                ':id_anggota' => $idAnggota,
                ':id_buku' => $idBuku,
                ':tgl_pinjam' => $tglPinjam,
                ':tgl_jatuh_tempo' => $tglJatuhTempo,
                ':catatan' => $catatan !== '' ? $catatan : null,
            ]);

            // Kurangi stok buku secara logis & atomik
            $updStok = $pdo->prepare('UPDATE buku SET stok = stok - 1 WHERE id_buku = :id');
            $updStok->execute([':id' => $idBuku]);

            $pdo->commit();
            set_flash(
                'success',
                "Peminjaman dicatat: \"{$buku['judul']}\" dipinjam oleh {$anggota['nama']}. Stok tersisa: " . ((int) $buku['stok'] - 1) . '.'
            );
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Gagal mencatat peminjaman. Silakan coba lagi.');
        }
        redirect('admin/peminjaman.php?filter=Dipinjam');
    }

    // 2. Proses Pengembalian Buku (Ubah status & pulihkan stok — FR-06)
    if ($action === 'return') {
        $idPinjam = (int) ($_POST['id_pinjam'] ?? 0);
        $tglKembali = trim((string) ($_POST['tgl_kembali'] ?? $today));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if ($idPinjam <= 0 || !is_valid_date($tglKembali)) {
            set_flash('error', 'Data pengembalian tidak valid.');
            redirect('admin/peminjaman.php');
        }
        if (mb_strlen($catatan) > 255) {
            $catatan = mb_substr($catatan, 0, 255);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('
                SELECT p.id_pinjam, p.id_buku, p.tgl_pinjam, p.status, b.judul, a.nama AS nama_anggota
                FROM peminjaman p
                INNER JOIN buku b ON b.id_buku = p.id_buku
                INNER JOIN anggota a ON a.id_anggota = p.id_anggota
                WHERE p.id_pinjam = :id
                FOR UPDATE
            ');
            $stmt->execute([':id' => $idPinjam]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $pdo->rollBack();
                set_flash('error', 'Transaksi peminjaman tidak ditemukan.');
                redirect('admin/peminjaman.php');
            }
            if ($loan['status'] !== 'Dipinjam') {
                $pdo->rollBack();
                set_flash('warning', 'Buku pada transaksi ini sudah dikembalikan sebelumnya.');
                redirect('admin/peminjaman.php');
            }
            if ($tglKembali < $loan['tgl_pinjam']) {
                $pdo->rollBack();
                set_flash('error', 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.');
                redirect('admin/peminjaman.php?kembali=' . $idPinjam);
            }

            // Update status menjadi 'Kembali' & catat tgl_kembali
            if ($catatan !== '') {
                $upd = $pdo->prepare("
                    UPDATE peminjaman
                    SET status = 'Kembali', tgl_kembali = :tgl_kembali, catatan = :catatan
                    WHERE id_pinjam = :id
                ");
                $upd->execute([
                    ':tgl_kembali' => $tglKembali,
                    ':catatan' => $catatan,
                    ':id' => $idPinjam,
                ]);
            } else {
                $upd = $pdo->prepare("
                    UPDATE peminjaman
                    SET status = 'Kembali', tgl_kembali = :tgl_kembali
                    WHERE id_pinjam = :id
                ");
                $upd->execute([
                    ':tgl_kembali' => $tglKembali,
                    ':id' => $idPinjam,
                ]);
            }

            // Kembalikan stok buku
            $updStok = $pdo->prepare('UPDATE buku SET stok = stok + 1 WHERE id_buku = :id_buku');
            $updStok->execute([':id_buku' => (int) $loan['id_buku']]);

            $pdo->commit();
            set_flash(
                'success',
                "Buku \"{$loan['judul']}\" dari {$loan['nama_anggota']} telah ditandai Kembali. Stok buku otomatis bertambah 1."
            );
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Gagal memproses pengembalian buku.');
        }
        redirect('admin/peminjaman.php');
    }

    // 3. Perpanjang tanggal jatuh tempo
    if ($action === 'extend') {
        $idPinjam = (int) ($_POST['id_pinjam'] ?? 0);
        $tglBaru = trim((string) ($_POST['tgl_jatuh_tempo'] ?? ''));

        if ($idPinjam <= 0 || !is_valid_date($tglBaru)) {
            set_flash('error', 'Tanggal jatuh tempo baru tidak valid.');
            redirect('admin/peminjaman.php');
        }

        $cek = $pdo->prepare('SELECT tgl_pinjam, status FROM peminjaman WHERE id_pinjam = :id');
        $cek->execute([':id' => $idPinjam]);
        $loan = $cek->fetch();

        if (!$loan || $loan['status'] !== 'Dipinjam') {
            set_flash('warning', 'Hanya transaksi berstatus Dipinjam yang dapat diperpanjang.');
            redirect('admin/peminjaman.php');
        }
        if ($tglBaru < $loan['tgl_pinjam']) {
            set_flash('error', 'Tanggal jatuh tempo baru tidak boleh lebih awal dari tanggal pinjam.');
            redirect('admin/peminjaman.php');
        }

        $upd = $pdo->prepare('UPDATE peminjaman SET tgl_jatuh_tempo = :tgl WHERE id_pinjam = :id');
        $upd->execute([':tgl' => $tglBaru, ':id' => $idPinjam]);
        set_flash('success', 'Tanggal jatuh tempo berhasil diperbarui ke ' . format_tanggal($tglBaru) . '.');
        redirect('admin/peminjaman.php?filter=Dipinjam');
    }

    // 4. Hapus transaksi (jika salah input; bila masih Dipinjam, stok dikembalikan)
    if ($action === 'delete') {
        $idPinjam = (int) ($_POST['id'] ?? 0);
        if ($idPinjam <= 0) {
            set_flash('error', 'ID transaksi tidak valid.');
            redirect('admin/peminjaman.php');
        }

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT id_buku, status FROM peminjaman WHERE id_pinjam = :id FOR UPDATE');
            $stmt->execute([':id' => $idPinjam]);
            $loan = $stmt->fetch();

            if (!$loan) {
                $pdo->rollBack();
                set_flash('error', 'Transaksi tidak ditemukan.');
                redirect('admin/peminjaman.php');
            }

            if ($loan['status'] === 'Dipinjam') {
                $restore = $pdo->prepare('UPDATE buku SET stok = stok + 1 WHERE id_buku = :id_buku');
                $restore->execute([':id_buku' => (int) $loan['id_buku']]);
            }

            $del = $pdo->prepare('DELETE FROM peminjaman WHERE id_pinjam = :id');
            $del->execute([':id' => $idPinjam]);

            $pdo->commit();
            $msg = $loan['status'] === 'Dipinjam'
                ? 'Transaksi aktif dibatalkan/dihapus dan stok buku dikembalikan 1.'
                : 'Riwayat transaksi berhasil dihapus.';
            set_flash('success', $msg);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Gagal menghapus transaksi.');
        }
        redirect('admin/peminjaman.php');
    }
}

// Data dropdown untuk form peminjaman baru
$anggotaOptions = $pdo->query(
    'SELECT id_anggota, nim, nama, kelas FROM anggota ORDER BY nama ASC'
)->fetchAll();

$bukuOptions = $pdo->query(
    'SELECT id_buku, kode_buku, judul, penulis, stok FROM buku ORDER BY (stok > 0) DESC, judul ASC'
)->fetchAll();

// Filter daftar transaksi
$filter = (string) ($_GET['filter'] ?? 'Semua');
$q = trim((string) ($_GET['q'] ?? ''));

$counts = $pdo->query("
    SELECT
        COUNT(*) AS semua,
        SUM(CASE WHEN status = 'Dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
        SUM(CASE WHEN status = 'Dipinjam' AND tgl_jatuh_tempo < CURDATE() THEN 1 ELSE 0 END) AS terlambat,
        SUM(CASE WHEN status = 'Kembali' THEN 1 ELSE 0 END) AS kembali
    FROM peminjaman
")->fetch();

$sql = "
    SELECT
        p.*,
        a.nim,
        a.nama AS nama_anggota,
        a.kelas,
        b.kode_buku,
        b.judul AS judul_buku,
        b.penulis,
        k.nama_kategori
    FROM peminjaman p
    INNER JOIN anggota a ON a.id_anggota = p.id_anggota
    INNER JOIN buku b ON b.id_buku = p.id_buku
    INNER JOIN kategori_buku k ON k.id_kategori = b.id_kategori
    WHERE 1=1
";
$params = [];

if ($filter === 'Dipinjam') {
    $sql .= " AND p.status = 'Dipinjam'";
} elseif ($filter === 'Terlambat') {
    $sql .= " AND p.status = 'Dipinjam' AND p.tgl_jatuh_tempo < CURDATE()";
} elseif ($filter === 'Kembali') {
    $sql .= " AND p.status = 'Kembali'";
}

if ($q !== '') {
    $sql .= ' AND (a.nama LIKE :q1 OR a.nim LIKE :q2 OR a.kelas LIKE :q3 OR b.judul LIKE :q4 OR b.kode_buku LIKE :q5)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
}

$sql .= " ORDER BY (p.status = 'Dipinjam') DESC, p.tgl_jatuh_tempo ASC, p.id_pinjam DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$loans = $stmt->fetchAll();

// Pre-open modal helpers
$openNewModal = isset($_GET['baru']);
$preselectedBuku = (int) ($_GET['id_buku'] ?? 0);
$openReturnId = (int) ($_GET['kembali'] ?? 0);
$returnTarget = null;
if ($openReturnId > 0) {
    foreach ($loans as $l) {
        if ((int) $l['id_pinjam'] === $openReturnId && $l['status'] === 'Dipinjam') {
            $returnTarget = $l;
            break;
        }
    }
}

$pageTitle = 'Peminjaman & Pengembalian — ' . APP_NAME;
$topbarTitle = 'Peminjaman & Pengembalian';
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="page-header">
  <div>
    <h1>Transaksi Peminjaman &amp; Pengembalian</h1>
    <p>Catat peminjaman (validasi stok otomatis) dan proses pengembalian buku (FR-03, FR-05, FR-06).</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-primary" data-open-modal="modalPinjamBaru" <?= (empty($anggotaOptions) || empty($bukuOptions)) ? 'disabled' : '' ?>>
      <?= svg_icon('plus', 'icon icon-sm') ?>
      <span>Catat Peminjaman Baru</span>
    </button>
  </div>
</div>

<!-- Tab Filter Status Cepat -->
<div class="tabs">
  <a class="tab-link<?= $filter === 'Semua' ? ' active' : '' ?>" href="<?= e(build_query_url('admin/peminjaman.php', ['filter' => 'Semua', 'q' => $q])) ?>">
    Semua <span class="badge badge-neutral"><?= e((int) $counts['semua']) ?></span>
  </a>
  <a class="tab-link<?= $filter === 'Dipinjam' ? ' active' : '' ?>" href="<?= e(build_query_url('admin/peminjaman.php', ['filter' => 'Dipinjam', 'q' => $q])) ?>">
    Sedang Dipinjam <span class="badge badge-warning"><?= e((int) $counts['dipinjam']) ?></span>
  </a>
  <a class="tab-link<?= $filter === 'Terlambat' ? ' active' : '' ?>" href="<?= e(build_query_url('admin/peminjaman.php', ['filter' => 'Terlambat', 'q' => $q])) ?>">
    Terlambat <span class="badge <?= (int) $counts['terlambat'] > 0 ? 'badge-danger' : 'badge-neutral' ?>"><?= e((int) $counts['terlambat']) ?></span>
  </a>
  <a class="tab-link<?= $filter === 'Kembali' ? ' active' : '' ?>" href="<?= e(build_query_url('admin/peminjaman.php', ['filter' => 'Kembali', 'q' => $q])) ?>">
    Sudah Kembali <span class="badge badge-success"><?= e((int) $counts['kembali']) ?></span>
  </a>
</div>

<div class="card">
  <div class="card-body tight">
    <form class="filter-bar" method="get" action="<?= e(url('admin/peminjaman.php')) ?>">
      <input type="hidden" name="filter" value="<?= e($filter) ?>">
      <div class="filter-field wide">
        <label for="q">Cari Transaksi</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nama anggota, NIM, kelas, judul buku, atau kode buku...">
      </div>
      <div class="filter-actions">
        <button type="submit" class="btn btn-primary">
          <?= svg_icon('search', 'icon icon-sm') ?> Cari
        </button>
        <?php if ($q !== ''): ?>
          <a class="btn btn-secondary" href="<?= e(url('admin/peminjaman.php?filter=' . urlencode($filter))) ?>">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= svg_icon('swap', 'icon') ?> Daftar Transaksi</h2>
    <span class="badge badge-neutral"><?= count($loans) ?> transaksi</span>
  </div>
  <?php if (empty($loans)): ?>
    <div class="empty-state">
      <?= svg_icon('swap', 'icon') ?>
      <h3>Tidak ada transaksi pada filter ini</h3>
      <p>Mulai catat peminjaman baru atau ubah tab status / kata kunci pencarian.</p>
      <?php if (!empty($anggotaOptions) && !empty($bukuOptions)): ?>
        <button type="button" class="btn btn-primary btn-sm" data-open-modal="modalPinjamBaru">Catat Peminjaman</button>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Buku</th>
            <th>Peminjam</th>
            <th>Tgl Pinjam</th>
            <th>Jatuh Tempo</th>
            <th>Tgl Kembali</th>
            <th class="text-center">Status</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($loans as $l): ?>
            <?php $late = is_terlambat($l['status'], $l['tgl_jatuh_tempo']); ?>
            <tr>
              <td class="text-muted nowrap">#<?= e($l['id_pinjam']) ?></td>
              <td>
                <div class="cell-primary"><?= e($l['judul_buku']) ?></div>
                <div class="cell-sub">
                  <span class="code-chip"><?= e($l['kode_buku']) ?></span>
                  <?php if (!empty($l['catatan'])): ?>
                    <span title="<?= e($l['catatan']) ?>"> • <?= e(mb_strimwidth($l['catatan'], 0, 32, '…')) ?></span>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <div class="cell-primary"><?= e($l['nama_anggota']) ?></div>
                <div class="cell-sub"><?= e($l['nim']) ?> • <?= e($l['kelas']) ?></div>
              </td>
              <td class="nowrap"><?= e(format_tanggal($l['tgl_pinjam'])) ?></td>
              <td class="nowrap">
                <?= e(format_tanggal($l['tgl_jatuh_tempo'])) ?>
                <?php if ($late): ?>
                  <div class="cell-sub text-danger" style="font-weight:600;">
                    Lewat <?= e(hari_terlambat($l['tgl_jatuh_tempo'])) ?> hari
                  </div>
                <?php endif; ?>
              </td>
              <td class="nowrap"><?= e(format_tanggal($l['tgl_kembali'])) ?></td>
              <td class="text-center nowrap">
                <?php if ($l['status'] === 'Kembali'): ?>
                  <span class="badge badge-success">Kembali</span>
                <?php elseif ($late): ?>
                  <span class="badge badge-danger">Dipinjam (Terlambat)</span>
                <?php else: ?>
                  <span class="badge badge-warning">Dipinjam</span>
                <?php endif; ?>
              </td>
              <td class="text-right nowrap">
                <div class="table-actions">
                  <?php if ($l['status'] === 'Dipinjam'): ?>
                    <button
                      type="button"
                      class="btn btn-success btn-sm btn-proses-kembali"
                      data-id="<?= e($l['id_pinjam']) ?>"
                      data-buku="<?= e($l['kode_buku'] . ' — ' . $l['judul_buku']) ?>"
                      data-anggota="<?= e($l['nama_anggota'] . ' (' . $l['nim'] . ')') ?>"
                      data-tglpinjam="<?= e($l['tgl_pinjam']) ?>"
                      data-catatan="<?= e($l['catatan'] ?? '') ?>"
                    >
                      <?= svg_icon('return', 'icon icon-sm') ?>
                      <span>Kembalikan</span>
                    </button>
                    <button
                      type="button"
                      class="btn btn-secondary btn-sm btn-icon btn-perpanjang"
                      data-id="<?= e($l['id_pinjam']) ?>"
                      data-buku="<?= e($l['judul_buku']) ?>"
                      data-tglpinjam="<?= e($l['tgl_pinjam']) ?>"
                      data-jatuh="<?= e($l['tgl_jatuh_tempo']) ?>"
                      title="Perpanjang jatuh tempo"
                    >
                      <?= svg_icon('calendar', 'icon icon-sm') ?>
                    </button>
                  <?php endif; ?>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm btn-icon"
                    data-confirm-delete
                    data-id="<?= e($l['id_pinjam']) ?>"
                    data-label="<?= e('#' . $l['id_pinjam'] . ' — ' . $l['judul_buku'] . ' (' . $l['nama_anggota'] . ')') ?>"
                    title="<?= $l['status'] === 'Dipinjam' ? 'Batalkan & hapus (stok kembali +1)' : 'Hapus riwayat' ?>"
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

<!-- Modal Peminjaman Baru -->
<div class="modal-backdrop" id="modalPinjamBaru" role="dialog" aria-modal="true" aria-labelledby="titlePinjamBaru">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="titlePinjamBaru">Catat Peminjaman Baru</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/peminjaman.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="borrow">
      <div class="modal-body">
        <div class="form-group">
          <label for="pinjam_anggota">Anggota / Peminjam <span class="required">*</span></label>
          <select id="pinjam_anggota" name="id_anggota" required>
            <option value="">— Pilih Anggota —</option>
            <?php foreach ($anggotaOptions as $a): ?>
              <option value="<?= e($a['id_anggota']) ?>">
                <?= e($a['nama']) ?> — <?= e($a['nim']) ?> (<?= e($a['kelas']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="pinjam_buku">Pilih Buku <span class="required">*</span></label>
          <select id="pinjam_buku" name="id_buku" required>
            <option value="">— Pilih Buku —</option>
            <?php foreach ($bukuOptions as $b): ?>
              <?php $habis = (int) $b['stok'] <= 0; ?>
              <option
                value="<?= e($b['id_buku']) ?>"
                <?= $habis ? 'disabled' : '' ?>
                <?= ($preselectedBuku === (int) $b['id_buku'] && !$habis) ? 'selected' : '' ?>
              >
                [<?= e($b['kode_buku']) ?>] <?= e($b['judul']) ?> — <?= $habis ? 'HABIS (Stok 0)' : 'Stok: ' . (int) $b['stok'] ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-hint">Buku dengan stok 0 otomatis tidak dapat dipilih (validasi FR-05 juga dijalankan di server).</div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="tgl_pinjam_baru">Tanggal Pinjam <span class="required">*</span></label>
            <input type="date" id="tgl_pinjam_baru" name="tgl_pinjam" value="<?= e($today) ?>" required>
          </div>
          <div class="form-group">
            <label for="tgl_jatuh_tempo_baru">Jatuh Tempo <span class="required">*</span></label>
            <input type="date" id="tgl_jatuh_tempo_baru" name="tgl_jatuh_tempo" value="<?= e($defaultDue) ?>" min="<?= e($today) ?>" required>
          </div>
        </div>

        <div class="form-group" style="margin-bottom:0;">
          <label for="pinjam_catatan">Catatan (Opsional)</label>
          <input type="text" id="pinjam_catatan" name="catatan" maxlength="255" placeholder="Contoh: Untuk referensi tugas praktikum">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">
          <?= svg_icon('check', 'icon icon-sm') ?>
          <span>Simpan Peminjaman</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Proses Pengembalian -->
<div class="modal-backdrop" id="modalKembalikan" role="dialog" aria-modal="true" aria-labelledby="titleKembalikan">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="titleKembalikan">Konfirmasi Pengembalian Buku</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/peminjaman.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="return">
      <input type="hidden" name="id_pinjam" id="kembali_id_pinjam">
      <div class="modal-body">
        <div class="alert alert-info" style="margin-bottom:16px;">
          <?= svg_icon('book', 'icon') ?>
          <div class="alert-body">
            <div><strong id="kembali_buku">—</strong></div>
            <div style="font-size:0.84rem;">Peminjam: <span id="kembali_anggota">—</span></div>
          </div>
        </div>
        <div class="form-group">
          <label for="kembali_tgl">Tanggal Pengembalian <span class="required">*</span></label>
          <input type="date" id="kembali_tgl" name="tgl_kembali" value="<?= e($today) ?>" required>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label for="kembali_catatan">Catatan Kondisi Buku (Opsional)</label>
          <input type="text" id="kembali_catatan" name="catatan" maxlength="255" placeholder="Contoh: Kondisi lengkap & rapi">
          <div class="form-hint">Saat dikonfirmasi, status berubah menjadi <strong>Kembali</strong> dan stok buku bertambah +1 otomatis.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-success">
          <?= svg_icon('check', 'icon icon-sm') ?>
          <span>Konfirmasi Pengembalian</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Perpanjang Jatuh Tempo -->
<div class="modal-backdrop" id="modalPerpanjang" role="dialog" aria-modal="true" aria-labelledby="titlePerpanjang">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="titlePerpanjang">Perpanjang Jatuh Tempo</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/peminjaman.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="extend">
      <input type="hidden" name="id_pinjam" id="perpanjang_id_pinjam">
      <div class="modal-body">
        <p style="margin:0 0 12px; font-size:0.9rem;">Buku: <strong id="perpanjang_buku"></strong></p>
        <div class="form-group" style="margin-bottom:0;">
          <label for="perpanjang_tgl">Tanggal Jatuh Tempo Baru <span class="required">*</span></label>
          <input type="date" id="perpanjang_tgl" name="tgl_jatuh_tempo" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-close-modal>Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal-backdrop" id="modalHapus" role="dialog" aria-modal="true" aria-labelledby="titleHapus">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="titleHapus">Konfirmasi Hapus Transaksi</h3>
      <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="<?= e(url('admin/peminjaman.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="delete">
      <input type="hidden" name="id" id="deleteTargetId">
      <div class="modal-body">
        <p style="margin:0;">Hapus transaksi <strong id="deleteTargetLabel"></strong>? Jika transaksi masih berstatus <em>Dipinjam</em>, stok buku akan dikembalikan +1 secara otomatis.</p>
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
  function showReturnModal(id, buku, anggota, tglPinjam, catatan) {
    document.getElementById('kembali_id_pinjam').value = id;
    document.getElementById('kembali_buku').textContent = buku;
    document.getElementById('kembali_anggota').textContent = anggota;
    const tglInput = document.getElementById('kembali_tgl');
    tglInput.min = tglPinjam;
    document.getElementById('kembali_catatan').value = catatan || '';
    window.librivaOpenModal('modalKembalikan');
  }

  document.querySelectorAll('.btn-proses-kembali').forEach(function (btn) {
    btn.addEventListener('click', function () {
      showReturnModal(
        btn.getAttribute('data-id'),
        btn.getAttribute('data-buku'),
        btn.getAttribute('data-anggota'),
        btn.getAttribute('data-tglpinjam'),
        btn.getAttribute('data-catatan')
      );
    });
  });

  document.querySelectorAll('.btn-perpanjang').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.getElementById('perpanjang_id_pinjam').value = btn.getAttribute('data-id');
      document.getElementById('perpanjang_buku').textContent = btn.getAttribute('data-buku');
      const tgl = document.getElementById('perpanjang_tgl');
      tgl.min = btn.getAttribute('data-tglpinjam');
      tgl.value = btn.getAttribute('data-jatuh');
      window.librivaOpenModal('modalPerpanjang');
    });
  });

  <?php if ($openNewModal && !empty($anggotaOptions) && !empty($bukuOptions)): ?>
  window.librivaOpenModal('modalPinjamBaru');
  <?php elseif ($returnTarget): ?>
  showReturnModal(
    <?= json_encode((string) $returnTarget['id_pinjam']) ?>,
    <?= json_encode($returnTarget['kode_buku'] . ' — ' . $returnTarget['judul_buku']) ?>,
    <?= json_encode($returnTarget['nama_anggota'] . ' (' . $returnTarget['nim'] . ')') ?>,
    <?= json_encode($returnTarget['tgl_pinjam']) ?>,
    <?= json_encode($returnTarget['catatan'] ?? '') ?>
  );
  <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
