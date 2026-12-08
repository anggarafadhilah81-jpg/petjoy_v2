<?php
require_once __DIR__ . '/../includes/auth_check.php';
wajib_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $aksi = (string) ($_POST['aksi'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'hapus') {
        unset($_SESSION['keranjang'][$id]);
        flash_set('Barang dihapus dari keranjang.', 'info');

    } elseif ($aksi === 'ubah' && isset($_SESSION['keranjang'][$id])) {
        $jumlah = (int) ($_POST['jumlah'] ?? 0);

        $stmt = $pdo->prepare('SELECT stok FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $stok = (int) $stmt->fetchColumn();

        if ($jumlah > $stok) {
            $jumlah = $stok;
            flash_set('Jumlah disesuaikan dengan stok yang ada.', 'info');
        }
        if ($jumlah < 1) {
            unset($_SESSION['keranjang'][$id]);
        } else {
            $_SESSION['keranjang'][$id] = $jumlah;
        }

    } elseif ($aksi === 'kosongkan') {
        $_SESSION['keranjang'] = [];
        flash_set('Keranjang dikosongkan.', 'info');
    }
}

redirect('keranjang/keranjang.php');