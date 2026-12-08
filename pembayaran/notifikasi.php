<?php
/**
 * Penerima notifikasi otomatis dari Midtrans.
 * Baru berfungsi kalau website bisa dijangkau dari internet (hosting atau tunnel).
 */
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/midtrans.php';

header('Content-Type: application/json');

$notif = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($notif)) {
    http_response_code(400);
    exit(json_encode(['pesan' => 'Data tidak valid']));
}

// Cek tanda tangan: SHA512(order_id + status_code + gross_amount + server key)
$kodeBayar = (string) ($notif['order_id'] ?? '');
$tanda = hash('sha512', $kodeBayar . ($notif['status_code'] ?? '') . ($notif['gross_amount'] ?? '') . MIDTRANS_SERVER_KEY);
if (!hash_equals($tanda, (string) ($notif['signature_key'] ?? ''))) {
    http_response_code(403);
    exit(json_encode(['pesan' => 'Tanda tangan tidak cocok']));
}

// Konfirmasi ulang ke Midtrans supaya status yang dipakai pasti asli
$r = midtrans_cek_status($kodeBayar);
if ($r['galat'] !== '' || empty($r['data']['transaction_status'])) {
    http_response_code(502);
    exit(json_encode(['pesan' => 'Gagal memastikan status ke Midtrans']));
}

try {
    $hasil = midtrans_terapkan_status($pdo, $kodeBayar, $r['data']);
    echo json_encode(['pesan' => 'OK', 'status' => $hasil]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['pesan' => 'Gagal memproses']);
}