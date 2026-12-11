<?php
/**
 * Middleware Autentikasi & Otorisasi Berbasis Session
 */

function require_login(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user_role']) || empty($_SESSION['user_id'])) {
        json_response(false, 'Unauthorized: Silakan login terlebih dahulu.', null, 401);
    }
}

function require_admin(): void {
    require_login();
    if ($_SESSION['user_role'] !== 'admin') {
        json_response(false, 'Forbidden: Akses ini khusus Petugas Perpustakaan (Admin).', null, 403);
    }
}

function verify_user_password(string $input, string $stored): bool {
    if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
        return password_verify($input, $stored);
    }
    return hash_equals($stored, $input);
}
