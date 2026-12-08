<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
wajib_login();

$stmt = $pdo->prepare(
    'SELECT o.id, o.total, o.status, o.tanggal,
            (SELECT COALESCE(SUM(oi.jumlah), 0) FROM order_items oi WHERE oi.order_id = o.id) AS jumlah_barang
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.id DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$pesanan = $stmt->fetchAll();

$judul   = 'Riwayat saya';
$halaman = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Riwayat saya</h1>
    <?php $tab_aktif = 'pesanan'; include __DIR__ . '/../includes/tab_riwayat.php'; ?>

    <?php if (!$pesanan): ?>
        <div class="kosong">
            Kamu belum punya pesanan.
            <a class="link-tebal" href="<?= url('produk/katalog.php') ?>">Mulai belanja</a>.
        </div>
    <?php else: ?>
    <div class="pesanan-daftar">
        <?php foreach ($pesanan as $o): ?>
        <a class="pesanan-kartu" href="<?= url('pesanan/detail.php?id=' . (int) $o['id']) ?>">
            <div>
                <p class="pesanan-kode"><?= e(kode_pesanan($o['id'])) ?></p>
                <p class="pesanan-meta"><?= e(tanggal_indo($o['tanggal'])) ?>, <?= (int) $o['jumlah_barang'] ?> barang</p>
            </div>
            <span class="status status-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
            <p class="pesanan-total"><?= rupiah($o['total']) ?></p>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>