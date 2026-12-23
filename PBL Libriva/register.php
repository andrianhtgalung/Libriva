<?php
require_once __DIR__ . '/config/config.php';

// Pendaftaran anggota secara mandiri dinonaktifkan.
// Hanya Admin / Petugas yang dapat menambahkan anggota melalui Panel Admin.
if (is_admin()) {
    set_flash('info', 'Tambahkan anggota baru melalui menu Data Anggota di Panel Admin.');
    redirect('admin/anggota.php?tambah=1');
}
if (is_pengguna()) {
    redirect('user/index.php');
}

set_flash('warning', 'Pendaftaran anggota secara mandiri tidak tersedia. Silakan hubungi Admin / Petugas Perpustakaan Kelas.');
redirect('login.php?role=pengguna');
