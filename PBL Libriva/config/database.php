<?php
/**
 * Konfigurasi koneksi basis data MySQL (PDO) untuk PBL Libriva.
 * Sesuaikan kredensial di bawah jika konfigurasi MySQL Laragon Anda berbeda.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'pbl_libriva');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan instance PDO singleton.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(503);
        render_db_error($e->getMessage());
        exit;
    }

    return $pdo;
}

/**
 * Menampilkan halaman panduan singkat jika koneksi database belum siap.
 */
function render_db_error(string $detail): void
{
    $safeDetail = htmlspecialchars($detail, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Database Belum Siap — Libriva</title>
  <style>
    body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; background: #FDF5F8; color: #2D1E25; margin: 0; padding: 40px 20px; }
    .card { max-width: 620px; margin: 40px auto; background: #fff; border: 1px solid #EDD8E1; border-radius: 14px; padding: 32px; box-shadow: 0 8px 24px rgba(176,48,96,0.08); }
    h1 { font-family: Georgia, serif; font-size: 1.6rem; color: #B03060; margin: 0 0 8px; }
    p { line-height: 1.6; color: #684D59; }
    ol { padding-left: 20px; line-height: 1.8; color: #2D1E25; }
    code { background: #F8EBF0; padding: 2px 6px; border-radius: 5px; font-size: 0.92em; color: #B03060; }
    .detail { margin-top: 20px; padding: 12px 14px; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 8px; font-size: 0.85rem; color: #991B1B; word-break: break-word; }
    .btn { display: inline-block; margin-top: 18px; padding: 10px 18px; background: #B03060; color: #fff; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.92rem; }
  </style>
</head>
<body>
  <div class="card">
    <h1>Basis Data Belum Terhubung</h1>
    <p>Aplikasi <strong>Libriva</strong> tidak dapat terhubung ke database <code>pbl_libriva</code>. Pastikan langkah berikut sudah dilakukan:</p>
    <ol>
      <li>Jalankan <strong>MySQL</strong> dan <strong>Apache</strong> di aplikasi <strong>Laragon</strong>.</li>
      <li>Buka <strong>phpMyAdmin</strong> (atau HeidiSQL) lalu impor file <code>database/libriva.sql</code>.</li>
      <li>Periksa konfigurasi koneksi pada <code>config/database.php</code> jika password root MySQL Anda tidak kosong.</li>
    </ol>
    <a class="btn" href="">Coba Muat Ulang</a>
    <div class="detail"><strong>Detail teknis:</strong> {$safeDetail}</div>
  </div>
</body>
</html>
HTML;
}
