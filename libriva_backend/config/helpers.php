<?php
/**
 * Helper Umum Back-End REST API Libriva
 * - CORS dinamis agar session cookie (credentials: 'include') berjalan mulus
 * - Format JSON seragam
 * - Parser body (mendukung JSON & FormData) + _method override
 * - Validasi tanggal & perhitungan denda keterlambatan
 */

function init_api(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    } else {
        header('Access-Control-Allow-Origin: *');
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(200);
        exit;
    }
}

function json_response(bool $success, string $message, $data = null, int $status = 200): void {
    http_response_code($status);
    $res = [
        'success' => $success,
        'message' => $message,
    ];
    if ($data !== null) {
        $res['data'] = $data;
    }
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_request_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

/**
 * Mendukung HTTP Method asli (GET/POST/PUT/DELETE) maupun override via _method
 */
function get_http_method(array $body = []): string {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST' && !empty($body['_method'])) {
        $override = strtoupper(trim((string)$body['_method']));
        if (in_array($override, ['PUT', 'DELETE'], true)) {
            return $override;
        }
    }
    return $method;
}

function is_valid_date(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function get_pengaturan(mysqli $conn): array {
    $res = $conn->query("SELECT * FROM pengaturan WHERE id_pengaturan = 1 LIMIT 1");
    $row = $res->fetch_assoc();
    return $row ?: [
        'id_pengaturan'     => 1,
        'nama_perpustakaan' => 'Perpustakaan Kelas IF1B - Polibatam',
        'maks_pinjam'       => 3,
        'durasi_hari'       => 7,
        'denda_per_hari'    => 1000,
    ];
}

function hitung_terlambat(string $tgl_jatuh_tempo, int $denda_per_hari, ?string $tgl_kembali = null): array {
    $ref = $tgl_kembali ? strtotime($tgl_kembali) : strtotime(date('Y-m-d'));
    $due = strtotime($tgl_jatuh_tempo);
    $hari_telat = max(0, (int) floor(($ref - $due) / 86400));
    return [
        'hari_telat' => $hari_telat,
        'denda'      => $hari_telat * $denda_per_hari,
    ];
}
