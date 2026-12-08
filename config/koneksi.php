<?php
/**
 * Koneksi database PetJoy.
 * Dipanggil otomatis oleh includes/auth_check.php.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$DB_HOST = 'localhost';
$DB_NAME = 'petjoy_v2';
$DB_USER = 'root';
$DB_PASS = ''; // bawaan Laragon: kosong

// BASE_URL dihitung otomatis dari lokasi folder proyek,
// jadi nama folder boleh diganti tanpa mengubah kode.
$docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$proyek  = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
$jalur   = ($docRoot !== '' && stripos($proyek, $docRoot) === 0) ? substr($proyek, strlen($docRoot)) : '';
define('BASE_URL', implode('/', array_map('rawurlencode', explode('/', $jalur))));
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL di Laragon sudah menyala dan database petjoy_v2 sudah di-import.');
}