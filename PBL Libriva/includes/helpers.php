<?php
/**
 * Kumpulan fungsi bantu untuk keamanan, validasi, format, dan sesi.
 */

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return BASE_URL . '/' . $path;
}

/**
 * URL aset lokal dengan query versi filemtime agar perubahan CSS/JS
 * langsung termuat di browser tanpa terjebak cache lama.
 */
function asset_url(string $path): string
{
    $clean = ltrim($path, '/');
    $fullPath = __DIR__ . '/../' . $clean;
    $ver = is_file($fullPath) ? (string) filemtime($fullPath) : '1';
    return url($clean) . '?v=' . rawurlencode($ver);
}

function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type, // success | error | warning | info
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function require_csrf(string $fallbackUrl): void
{
    if (!verify_csrf()) {
        set_flash('error', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
        redirect($fallbackUrl);
    }
}

function current_user(): ?array
{
    if (!empty($_SESSION['auth']['role'])) {
        return $_SESSION['auth'];
    }
    // Kompatibilitas mundur jika masih ada sesi lama sebelum pembaruan 2 aktor
    if (!empty($_SESSION['petugas']['id_petugas'])) {
        return [
            'role' => 'admin',
            'id' => (int) $_SESSION['petugas']['id_petugas'],
            'username' => $_SESSION['petugas']['username'],
            'nama_lengkap' => $_SESSION['petugas']['nama_lengkap'],
        ];
    }
    return null;
}

function current_role(): ?string
{
    $user = current_user();
    return $user['role'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return current_role() === 'admin';
}

function is_pengguna(): bool
{
    return current_role() === 'pengguna';
}

function current_petugas(): ?array
{
    $user = current_user();
    if ($user && $user['role'] === 'admin') {
        $user['id_petugas'] = $user['id'] ?? ($user['id_petugas'] ?? 0);
        return $user;
    }
    return null;
}

function current_pengguna(): ?array
{
    $user = current_user();
    if ($user && $user['role'] === 'pengguna') {
        return $user;
    }
    return null;
}

function require_petugas(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu sebagai Admin / Petugas.');
        redirect('login.php?role=admin');
    }
    if (!is_admin()) {
        set_flash('warning', 'Akses ditolak: halaman tersebut khusus Admin / Petugas Perpustakaan Kelas.');
        redirect('user/index.php');
    }
}

function require_pengguna(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu sebagai Pengguna / Anggota.');
        redirect('login.php?role=pengguna');
    }
    if (!is_pengguna()) {
        set_flash('info', 'Anda sedang masuk sebagai Admin / Petugas.');
        redirect('admin/index.php');
    }
}

/**
 * Memastikan tabel akun_pengguna tersedia (otomatis migrasi ringan bagi
 * instalasi lama yang sebelumnya hanya punya tabel petugas).
 */
function ensure_akun_pengguna_table(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `akun_pengguna` (
          `id_akun` INT NOT NULL AUTO_INCREMENT,
          `id_anggota` INT NOT NULL,
          `username` VARCHAR(50) NOT NULL,
          `password_hash` VARCHAR(255) NOT NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id_akun`),
          UNIQUE KEY `uq_akun_username` (`username`),
          UNIQUE KEY `uq_akun_anggota` (`id_anggota`),
          CONSTRAINT `fk_akun_anggota`
            FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`)
            ON UPDATE CASCADE
            ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

/**
 * Memastikan akun demo Admin dan Pengguna tersedia ketika tabel masing-masing
 * masih kosong (memudahkan pengujian langsung di Laragon).
 */
function ensure_default_petugas(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM petugas')->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO petugas (username, nama_lengkap, password_hash) VALUES (:username, :nama, :hash)'
        );
        $stmt->execute([
            ':username' => 'admin',
            ':nama' => 'Petugas Perpustakaan Kelas',
            ':hash' => password_hash('admin123', PASSWORD_DEFAULT),
        ]);
    }
}

function ensure_default_pengguna(PDO $pdo): void
{
    ensure_akun_pengguna_table($pdo);
    $count = (int) $pdo->query('SELECT COUNT(*) FROM akun_pengguna')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $seeds = [
        ['nim' => '202601001', 'username' => 'alya', 'password' => 'Alya#2026'],
        ['nim' => '202601002', 'username' => 'bima', 'password' => 'Bima#2026'],
    ];

    $findAnggota = $pdo->prepare('SELECT id_anggota FROM anggota WHERE nim = :nim LIMIT 1');
    $insertAkun = $pdo->prepare(
        'INSERT IGNORE INTO akun_pengguna (id_anggota, username, password_hash) VALUES (:id_anggota, :username, :hash)'
    );

    foreach ($seeds as $s) {
        $findAnggota->execute([':nim' => $s['nim']]);
        $idAnggota = (int) $findAnggota->fetchColumn();
        if ($idAnggota > 0) {
            $insertAkun->execute([
                ':id_anggota' => $idAnggota,
                ':username' => $s['username'],
                ':hash' => password_hash($s['password'], PASSWORD_DEFAULT),
            ]);
        }
    }
}

/**
 * Memformat tanggal YYYY-MM-DD ke bahasa Indonesia (contoh: 22 Des 2026).
 */
function format_tanggal(?string $date, bool $shortMonth = true): string
{
    if (!$date) {
        return '—';
    }
    $dt = DateTime::createFromFormat('Y-m-d', substr($date, 0, 10));
    if (!$dt) {
        return e($date);
    }
    $bulanFull = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $bulanShort = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    $m = (int) $dt->format('n');
    $namaBulan = $shortMonth ? $bulanShort[$m] : $bulanFull[$m];
    return $dt->format('j') . ' ' . $namaBulan . ' ' . $dt->format('Y');
}

function is_valid_date(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $parts = explode('-', $date);
    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

function is_terlambat(string $status, string $tglJatuhTempo): bool
{
    if ($status !== 'Dipinjam') {
        return false;
    }
    return $tglJatuhTempo < date('Y-m-d');
}

function hari_terlambat(string $tglJatuhTempo): int
{
    $due = DateTimeImmutable::createFromFormat('Y-m-d', $tglJatuhTempo);
    $today = new DateTimeImmutable(date('Y-m-d'));
    if (!$due || $due >= $today) {
        return 0;
    }
    return (int) $due->diff($today)->days;
}

function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) {
        return '';
    }
    $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true)
        ? $flash['type']
        : 'info';
    $iconMap = [
        'success' => 'check-circle',
        'error' => 'alert-circle',
        'warning' => 'alert-triangle',
        'info' => 'info',
    ];
    $icon = svg_icon($iconMap[$type], 'icon flash-icon');
    return '<div class="alert alert-' . e($type) . '" role="alert" data-auto-dismiss>'
        . $icon
        . '<div class="alert-body">' . e($flash['message']) . '</div>'
        . '<button type="button" class="alert-close" data-close-alert aria-label="Tutup">&times;</button>'
        . '</div>';
}

function is_nav_active(string $scriptName): string
{
    $current = basename($_SERVER['SCRIPT_NAME'] ?? '');
    return $current === $scriptName ? ' active' : '';
}

function build_query_url(string $basePath, array $params): string
{
    $filtered = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($filtered);
    return url($basePath) . ($qs !== '' ? '?' . $qs : '');
}

/**
 * Memverifikasi password (mendukung hash bcrypt/argon2 standar).
 * Jika password di database diubah manual sebagai teks biasa lewat phpMyAdmin,
 * fungsi ini memverifikasinya lalu otomatis meng-upgrade menjadi hash bcrypt aman.
 */
function verify_and_upgrade_password(PDO $pdo, string $table, int $id, string $input, string $stored): bool
{
    $allowed = [
        'petugas' => 'id_petugas',
        'akun_pengguna' => 'id_akun',
    ];
    if (!isset($allowed[$table]) || $stored === '' || $input === '') {
        return false;
    }
    $pkCol = $allowed[$table];

    if (password_verify($input, $stored)) {
        if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
            $upd = $pdo->prepare("UPDATE `{$table}` SET password_hash = :hash WHERE `{$pkCol}` = :id");
            $upd->execute([':hash' => password_hash($input, PASSWORD_DEFAULT), ':id' => $id]);
        }
        return true;
    }

    $info = password_get_info($stored);
    $looksLikeHash = preg_match('/^\$(2[ayb]|argon2)/', $stored) === 1;
    if ($info['algoName'] === 'unknown' && !$looksLikeHash && hash_equals($stored, $input)) {
        $upd = $pdo->prepare("UPDATE `{$table}` SET password_hash = :hash WHERE `{$pkCol}` = :id");
        $upd->execute([':hash' => password_hash($input, PASSWORD_DEFAULT), ':id' => $id]);
        return true;
    }

    return false;
}
