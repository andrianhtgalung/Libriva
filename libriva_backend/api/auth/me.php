<?php
require_once __DIR__ . '/../../config/helpers.php';
init_api();
require_once __DIR__ . '/../../config/auth.php';
require_login();

json_response(true, 'Sesi pengguna aktif.', [
    'role'  => $_SESSION['user_role'],
    'id'    => (int)$_SESSION['user_id'],
    'nama'  => $_SESSION['user_name'],
    'nim'   => $_SESSION['user_nim'] ?? null,
    'kelas' => $_SESSION['user_kelas'] ?? null,
]);
