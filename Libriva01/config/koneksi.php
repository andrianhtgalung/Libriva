<?php
session_start();

// Matikan exception otomatis di PHP 8.1+ supaya error query bisa ditangani rapi
mysqli_report(MYSQLI_REPORT_OFF);

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_libriva';

$koneksi = @mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die(
        '<div style="font-family:sans-serif;max-width:520px;margin:60px auto;padding:24px;border:1px solid #fbcfe8;border-radius:14px;background:#fff5f9;color:#831843;">'
        . '<h3 style="margin-top:0;">Koneksi Database Gagal</h3>'
        . '<p>Pastikan MySQL di Laragon sudah menyala dan file <b>database/db_libriva.sql</b> sudah di-import ke phpMyAdmin.</p>'
        . '<small>Detail: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</small>'
        . '</div>'
    );
}

mysqli_set_charset($koneksi, 'utf8mb4');

function e($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function set_pesan($tipe, $isi) {
    $_SESSION['pesan'] = [
        'tipe' => $tipe,
        'isi'  => $isi
    ];
}

function wajib_login() {
    if (!isset($_SESSION['role'])) {
        header('Location: login.php');
        exit;
    }
}

function wajib_petugas() {
    wajib_login();
    if ($_SESSION['role'] !== 'petugas') {
        set_pesan('danger', 'Halaman ini hanya bisa diakses oleh Petugas Perpustakaan.');
        header('Location: buku.php');
        exit;
    }
}

function tgl_indo($tanggal) {
    if (empty($tanggal)) {
        return '-';
    }
    return date('d-m-Y', strtotime($tanggal));
}

function inisial_nama($nama) {
    $kata = explode(' ', trim($nama));
    $hasil = strtoupper(substr($kata[0] ?? 'U', 0, 1));
    if (isset($kata[1]) && $kata[1] !== '') {
        $hasil .= strtoupper(substr($kata[1], 0, 1));
    }
    return $hasil;
}
