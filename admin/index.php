<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
require_once __DIR__ . '/../includes/booking.php';
wajib_admin();

$hitung = function (string $sql) use ($pdo): int {
    return (int) $pdo->query($sql)->fetchColumn();
};

// [label, angka, tautan, teks tautan]
$statistik = [
    ['Produk',           $hitung('SELECT COUNT(*) FROM products'),                                  'admin/produk/index.php',                'Kelola produk'],
    ['Stok menipis',     $hitung('SELECT COUNT(*) FROM products WHERE stok <= 5'),                  'admin/produk/index.php?stok=tipis',     'Lihat produknya'],
    ['Pesanan menunggu', $hitung("SELECT COUNT(*) FROM orders WHERE status = 'menunggu'"),          'admin/pesanan/index.php?status=menunggu', 'Proses pesanan'],
    ['Booking menunggu', $hitung("SELECT COUNT(*) FROM bookings WHERE status = 'menunggu'"),        'admin/booking/index.php?status=menunggu', 'Konfirmasi booking'],
    ['Pelanggan',        $hitung("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'"),            null,                                    ''],
];

$pendapatan = (float) $pdo->query(
    "SELECT COALESCE(SUM(total), 0) FROM orders WHERE status IN ('dibayar', 'dikirim', 'selesai')"
)->fetchColumn();

$pesananBaru = $pdo->query(
    'SELECT o.id, o.total, o.status, o.tanggal, u.nama
     FROM orders o JOIN users u ON u.id = o.user_id
     ORDER BY o.id DESC LIMIT 5'
)->fetchAll();

$stmt = $pdo->prepare(
    "SELECT b.nama_hewan, b.jenis_hewan, b.layanan, b.tanggal, b.jam, b.status, u.nama AS pemilik
     FROM bookings b JOIN users u ON u.id = b.user_id
     WHERE b.status IN ('menunggu', 'dikonfirmasi') AND b.tanggal >= ?
     ORDER BY b.tanggal, b.jam LIMIT 5"
);
$stmt->execute([date('Y-m-d')]);
$bookingDekat = $stmt->fetchAll();

$judul = 'Dashboard admin';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Dashboard admin</h1>
    <?php $menu_admin = 'ringkasan'; include __DIR__ . '/../includes/admin_nav.php'; ?>

    <div class="stat-grid">
        <?php foreach ($statistik as $i => $s): ?>
            <div class="stat <?= $i === 0 ? 'kuning' : '' ?>">
                <p class="stat-label"><?= e($s[0]) ?></p>
                <p class="stat-angka"><?= (int) $s[1] ?></p>
                <?php if ($s[2] !== null): ?>
                    <a href="<?= url($s[2]) ?>"><?= e($s[3]) ?></a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="stat gelap">
            <p class="stat-label">Pendapatan</p>
            <p class="stat-angka kecil"><?= rupiah($pendapatan) ?></p>
            <p class="stat-ket">Dari pesanan yang sudah dibayar, dikirim, dan selesai.</p>
        </div>
    </div>

    <div class="dua-panel">
        <section class="panel">
            <div class="panel-kepala">
                <h2>Pesanan terbaru</h2>
                <a class="link-tebal" href="<?= url('admin/pesanan/index.php') ?>">Semua pesanan</a>
            </div>
            <?php if (!$pesananBaru): ?>
                <p class="panel-kosong">Belum ada pesanan.</p>
            <?php else: ?>
            <ul class="daftar-ringkas">
                <?php foreach ($pesananBaru as $o): ?>
                <li>
                    <a href="<?= url('pesanan/detail.php?id=' . (int) $o['id']) ?>">
                        <span>
                            <strong><?= e(kode_pesanan($o['id'])) ?></strong>
                            <small><?= e($o['nama']) ?>, <?= e(tanggal_indo($o['tanggal'])) ?></small>
                        </span>
                        <span class="kanan-ringkas">
                            <span class="status status-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
                            <small><?= rupiah($o['total']) ?></small>
                        </span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel-kepala">
                <h2>Booking terdekat</h2>
                <a class="link-tebal" href="<?= url('admin/booking/index.php') ?>">Semua booking</a>
            </div>
            <?php if (!$bookingDekat): ?>
                <p class="panel-kosong">Belum ada booking yang akan datang.</p>
            <?php else: ?>
            <ul class="daftar-ringkas">
                <?php foreach ($bookingDekat as $b): ?>
                <li>
                    <a href="<?= url('admin/booking/index.php') ?>">
                        <span>
                            <strong><?= e($b['nama_hewan']) ?> (<?= e($b['jenis_hewan']) ?>)</strong>
                            <small><?= e($b['layanan']) ?>, <?= e($b['pemilik']) ?></small>
                            <small><?= e(tanggal_pendek($b['tanggal'])) ?>, pukul <?= e(substr($b['jam'], 0, 5)) ?></small>
                        </span>
                        <span class="status status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>