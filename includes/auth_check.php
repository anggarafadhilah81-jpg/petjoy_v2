<?php
/**
 * Pengecekan login dan role.
 *
 * Tiga peran di website ini:
 *  - pengunjung : belum login (tidak ada di database), hanya bisa melihat
 *  - pelanggan  : role 'pelanggan', bisa belanja dan booking
 *  - admin      : role 'admin', mengelola seluruh isi website
 *
 * Pemakaian di awal halaman:
 *   require_once __DIR__ . '/includes/auth_check.php';
 *   wajib_login();   // halaman khusus pelanggan yang sudah login
 *   wajib_admin();   // halaman di folder admin/
 */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/fungsi.php';

function sudah_login(): bool
{
    return isset($_SESSION['user_id']);
}

function role_sekarang(): string
{
    return $_SESSION['role'] ?? 'pengunjung';
}

function wajib_login(): void
{
    if (!sudah_login()) {
        flash_set('Masuk dulu untuk melanjutkan.', 'info');
        $balik = $_SERVER['REQUEST_URI'] ?? '';
        header('Location: ' . url('auth/login.php') . '?balik=' . urlencode($balik));
        exit;
    }
}

function wajib_admin(): void
{
    wajib_login();
    if (role_sekarang() !== 'admin') {
        flash_set('Halaman itu khusus admin.', 'error');
        redirect('index.php');
    }
}