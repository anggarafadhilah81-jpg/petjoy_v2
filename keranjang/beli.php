<?php
require_once __DIR__ . '/../includes/auth_check.php';

// Alamat halaman asal (dari Referer), hanya jalur di website ini
function halaman_asal(): string
{
    $ref   = $_SERVER['HTTP_REFERER'] ?? '';
    $jalur = (string) parse_url($ref, PHP_URL_PATH);
    $query = parse_url($ref, PHP_URL_QUERY);
    if ($query) {
        $jalur .= '?' . $query;
    }
    return (preg_match('~^/(?!/)~', $jalur) && strpos($jalur, '\\') === false) ? $jalur : '';
}

// Pengunjung diarahkan login dulu, lalu dikembalikan ke halaman produk
if (!sudah_login()) {
    flash_set('Masuk dulu untuk membeli.', 'info');
    header('Location: ' . url('auth/login.php') . '?balik=' . urlencode(halaman_asal()));
    exit;
}

$asal = halaman_asal();
$kembali = function (string $pesan, string $tipe) use ($asal) {
    flash_set($pesan, $tipe);
    if ($asal !== '') {
        header('Location: ' . $asal);
        exit;
    }
    redirect('produk/katalog.php');
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('produk/katalog.php');
}
if (!csrf_valid()) {
    $kembali('Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'error');
}

$id     = (int) ($_POST['id'] ?? 0);
$jumlah = max(1, (int) ($_POST['jumlah'] ?? 1));

$stmt = $pdo->prepare('SELECT id, nama, stok FROM products WHERE id = ?');
$stmt->execute([$id]);
$p = $stmt->fetch();

if (!$p) {
    $kembali('Produk tidak ditemukan.', 'error');
}

$stok = (int) $p['stok'];
if ($stok < 1) {
    $kembali($p['nama'] . ' sedang habis.', 'error');
}

if ($jumlah > $stok) {
    $jumlah = $stok;
    flash_set('Jumlah disesuaikan dengan stok yang ada (' . $stok . ').', 'info');
}

// Disimpan terpisah dari keranjang, jadi isi keranjang tidak ikut
$_SESSION['beli_langsung'] = ['id' => $id, 'jumlah' => $jumlah];
redirect('keranjang/checkout.php?langsung=1');