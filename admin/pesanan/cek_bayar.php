<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
require_once __DIR__ . '/../includes/midtrans.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$o = $stmt->fetch();

// Pemilik pesanan atau admin
if (!$o || ((int) $o['user_id'] !== (int) $_SESSION['user_id'] && role_sekarang() !== 'admin')) {
    flash_set('Pesanan tidak ditemukan.', 'error');
    redirect('pesanan/riwayat.php');
}
if (empty($o['kode_bayar'])) {
    flash_set('Pembayaran online untuk pesanan ini belum dimulai.', 'info');
    redirect('pesanan/detail.php?id=' . $id);
}

$r    = midtrans_cek_status($o['kode_bayar']);
$data = $r['data'];

if ($r['galat'] !== '') {
    flash_set('Tidak bisa menghubungi Midtrans. Coba lagi sebentar lagi.', 'error');
} elseif (($data['status_code'] ?? '') === '404' || empty($data['transaction_status'])) {
    flash_set('Belum ada pembayaran yang masuk. Selesaikan lewat tombol Bayar sekarang.', 'info');
} else {
    try {
        $hasil = midtrans_terapkan_status($pdo, $o['kode_bayar'], $data);

        if (in_array($hasil, ['dibayar', 'dikirim', 'selesai'], true)) {
            flash_set('Pembayaran diterima. Terima kasih!', 'sukses');
        } elseif ($hasil === 'dibatalkan') {
            flash_set('Pembayaran gagal atau kedaluwarsa. Pesanan dibatalkan dan stok dikembalikan.', 'error');
        } elseif ($hasil === 'menunggu') {
            flash_set('Menunggu pembayaran. Status akan diperbarui setelah pembayaran terkonfirmasi.', 'info');
        } else {
            flash_set('Status pembayaran belum bisa diterapkan ke pesanan ini.', 'error');
        }
    } catch (Throwable $ex) {
        flash_set('Status pembayaran belum bisa diperbarui. Coba lagi sebentar lagi.', 'error');
    }
}

redirect('pesanan/detail.php?id=' . $id);