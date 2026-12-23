<?php
/**
 * Bootstrap & konfigurasi utama aplikasi PBL Libriva.
 */

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'Libriva');
define('APP_CLASS', 'IF1B Pagi');
define('APP_TAGLINE', 'Perpustakaan IF1B Pagi');
define('APP_SUBTITLE', 'Sistem Peminjaman Buku Perpustakaan Kelas IF1B Pagi');
define('DEFAULT_LOAN_DAYS', 7);

/**
 * Menghitung base path aplikasi secara dinamis (aman untuk nama folder berspasi
 * seperti "/PBL Libriva/").
 */
function detect_base_url(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

    // Jika diakses dari dalam folder /admin atau /user, naik satu tingkat.
    if (preg_match('#/(admin|user)$#', $dir)) {
        $dir = rtrim(str_replace('\\', '/', dirname($dir)), '/');
    }

    if ($dir === '' || $dir === '.') {
        return '';
    }

    $segments = array_map('rawurlencode', explode('/', ltrim($dir, '/')));
    return '/' . implode('/', $segments);
}

define('BASE_URL', detect_base_url());

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/icons.php';
