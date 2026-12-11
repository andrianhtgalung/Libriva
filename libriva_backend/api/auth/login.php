<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(false, 'Gunakan method POST untuk login.', null, 405);
}

$body     = get_request_body();
$role     = strtolower(trim((string)($body['role'] ?? 'admin')));
$identity = trim((string)($body['identity'] ?? ''));
$password = trim((string)($body['password'] ?? ''));

if ($identity === '' || $password === '') {
    json_response(false, 'Username/NIM dan kata sandi wajib diisi.', null, 422);
}

if ($role === 'admin') {
    $stmt = $conn->prepare("SELECT id_admin, username, nama_lengkap, password FROM admin WHERE username = ? LIMIT 1");
    $stmt->bind_param('s', $identity);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && verify_user_password($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_role'] = 'admin';
        $_SESSION['user_id']   = (int)$user['id_admin'];
        $_SESSION['user_name'] = $user['nama_lengkap'];
        unset($_SESSION['user_nim'], $_SESSION['user_kelas']);

        json_response(true, 'Login Petugas/Admin berhasil.', [
            'role'     => 'admin',
            'id'       => (int)$user['id_admin'],
            'username' => $user['username'],
            'nama'     => $user['nama_lengkap'],
        ]);
    }
    json_response(false, 'Username atau kata sandi Admin salah.', null, 401);
}

if ($role === 'anggota') {
    $stmt = $conn->prepare("SELECT id_anggota, nim, nama, kelas, no_hp, password, status FROM anggota WHERE nim = ? LIMIT 1");
    $stmt->bind_param('s', $identity);
    $stmt->execute();
    $m = $stmt->get_result()->fetch_assoc();

    if (!$m || !verify_user_password($password, $m['password'])) {
        json_response(false, 'NIM atau kata sandi Anggota salah.', null, 401);
    }
    if ($m['status'] !== 'Aktif') {
        json_response(false, 'Akun anggota berstatus Nonaktif. Hubungi Petugas Perpustakaan.', null, 403);
    }

    session_regenerate_id(true);
    $_SESSION['user_role']  = 'anggota';
    $_SESSION['user_id']    = (int)$m['id_anggota'];
    $_SESSION['user_nim']   = $m['nim'];
    $_SESSION['user_name']  = $m['nama'];
    $_SESSION['user_kelas'] = $m['kelas'];

    json_response(true, 'Login Anggota berhasil.', [
        'role'  => 'anggota',
        'id'    => (int)$m['id_anggota'],
        'nim'   => $m['nim'],
        'nama'  => $m['nama'],
        'kelas' => $m['kelas'],
        'no_hp' => $m['no_hp'],
    ]);
}

json_response(false, 'Peran tidak valid. Pilih "admin" atau "anggota".', null, 422);
