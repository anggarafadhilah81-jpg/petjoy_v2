<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$o = $stmt->fetch();

// Pelanggan hanya boleh melihat pesanannya sendiri; admin boleh semua
if (!$o || ((int) $o['user_id'] !== (int) $_SESSION['user_id'] && role_sekarang() !== 'admin')) {
    http_response_code(404);
    $judul = 'Pesanan tidak ditemukan';
    include __DIR__ . '/../includes/header.php';
    ?>
    <main class="wadah halaman-isi">
        <div class="kosong">
            Pesanan tidak ditemukan.
            <a class="link-tebal" href="<?= url('pesanan/riwayat.php') ?>">Kembali ke pesanan saya</a>.
        </div>
    </main>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$stmt = $pdo->prepare(
    'SELECT oi.jumlah, oi.harga, p.id, p.nama, p.gambar, c.nama_kategori
     FROM order_items oi
     JOIN products p ON p.id = oi.product_id
     JOIN categories c ON c.id = p.category_id
     WHERE oi.order_id = ?
     ORDER BY oi.id'
);
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$judul   = 'Pesanan ' . kode_pesanan($o['id']);
$halaman = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <a class="kembali" href="<?= url('pesanan/riwayat.php') ?>">Kembali ke pesanan saya</a>
    <h1 class="judul-pesanan">
        <?= e(kode_pesanan($o['id'])) ?>
        <span class="status status-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
    </h1>

    <div class="dua-kolom">
        <div class="daftar-item">
            <?php foreach ($items as $it): ?>
            <article class="item item-baca">
                <a class="item-foto" href="<?= url('produk/detail.php?id=' . (int) $it['id']) ?>" aria-label="Lihat <?= e($it['nama']) ?>">
                    <img src="<?= e(gambar_produk($it, 200)) ?>" alt="" onerror="this.remove()">
                </a>
                <div>
                    <h2 class="item-nama"><a href="<?= url('produk/detail.php?id=' . (int) $it['id']) ?>"><?= e($it['nama']) ?></a></h2>
                    <p class="item-harga"><?= rupiah($it['harga']) ?> &times; <?= (int) $it['jumlah'] ?></p>
                </div>
                <div class="item-kanan">
                    <p class="item-subtotal"><?= rupiah($it['jumlah'] * $it['harga']) ?></p>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <aside class="ringkasan">
            <h2>Detail pesanan</h2>
            <dl>
                <div class="baris"><dt>Tanggal</dt><dd><?= e(tanggal_indo($o['tanggal'])) ?></dd></div>
                <div class="baris"><dt>Penerima</dt><dd><?= e($o['nama_penerima']) ?></dd></div>
                <div class="baris"><dt>Nomor HP</dt><dd><?= e($o['no_hp']) ?></dd></div>
                <div class="baris"><dt>Alamat</dt><dd><?= nl2br(e($o['alamat_pengiriman'])) ?></dd></div>
                <div class="baris"><dt>Pembayaran</dt><dd><?= e($o['metode_pembayaran']) ?></dd></div>
                <div class="baris total"><dt>Total</dt><dd><?= rupiah($o['total']) ?></dd></div>
            </dl>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>