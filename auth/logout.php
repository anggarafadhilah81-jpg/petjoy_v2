<?php
require_once __DIR__ . '/../includes/auth_check.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $c = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
}
session_destroy();

// Mulai session baru hanya untuk menampilkan pesan
session_start();
flash_set('Kamu sudah keluar.', 'info');
redirect('index.php');