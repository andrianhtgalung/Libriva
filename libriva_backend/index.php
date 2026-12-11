<?php
require_once __DIR__ . '/config/helpers.php';
init_api();
require_once __DIR__ . '/config/database.php';

$pengaturan = get_pengaturan($conn);

json_response(true, 'Back-End API Libriva aktif dan terhubung ke database MySQL.', [
    'aplikasi'     => 'Libriva REST API (PHP Native + MySQL)',
    'perpustakaan' => $pengaturan['nama_perpustakaan'],
    'database'     => DB_NAME,
    'waktu_server' => date('Y-m-d H:i:s'),
    'endpoints'    => [
        'auth'       => ['POST api/auth/login.php', 'GET api/auth/me.php', 'POST api/auth/logout.php'],
        'dashboard'  => ['GET api/dashboard/summary.php'],
        'kategori'   => ['GET|POST|PUT|DELETE api/kategori/index.php'],
        'buku'       => ['GET|POST|PUT|DELETE api/buku/index.php'],
        'anggota'    => ['GET|POST|PUT|DELETE api/anggota/index.php'],
        'peminjaman' => [
            'GET|POST|DELETE api/peminjaman/index.php',
            'PUT|POST api/peminjaman/kembali.php',
            'PUT|POST api/peminjaman/perpanjang.php',
        ],
        'laporan'    => ['GET api/laporan/index.php', 'GET api/laporan/export_csv.php'],
        'pengaturan' => ['GET|PUT api/pengaturan/index.php'],
    ],
]);
