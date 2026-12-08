<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
require_once __DIR__ . '/../includes/midtrans.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $_SESSION['user_id']]);
$o = $stmt->fetch();

if (!$o) {
    flash_set('Pesanan tidak ditemukan.', 'error');
    redirect('pesanan/riwayat.php');
}
// Hanya pesanan "Bayar Online" yang masih menunggu yang perlu dibayar
if ($o['metode_pembayaran'] !== 'Bayar Online' || $o['status'] !== 'menunggu') {
    redirect('pesanan/detail.php?id=' . $id);
}

$stmt = $pdo->prepare(
    'SELECT oi.product_id, oi.jumlah, oi.harga, p.nama
     FROM order_items oi JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ? ORDER BY oi.id'
);
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT nama, email FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$akun = $stmt->fetch();

$token = null;
$galat = '';
try {
    $token = midtrans_buat_token($pdo, $o, $items, $akun);
} catch (RuntimeException $ex) {
    $galat = $ex->getMessage();
}

$judul   = 'Bayar pesanan';
$halaman = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Bayar pesanan</h1>

    <div class="dua-kolom">
        <section class="form-kartu">
            <h2>Selesaikan pembayaran <?= e(kode_pesanan($o['id'])) ?></h2>
            <p>Pilih metode yang tersedia di jendela pembayaran, lalu ikuti petunjuknya. Status pesananmu diperbarui otomatis setelah pembayaran diterima.</p>

            <?php if ($galat !== ''): ?>
                <div class="pesan error" role="alert"><?= e($galat) ?></div>
            <?php endif; ?>

            <?php if (!MIDTRANS_PRODUKSI): ?>
                <p class="tabel-sub">Mode uji coba (sandbox): tidak ada uang sungguhan yang dipakai.</p>
            <?php endif; ?>

            <?php if ($token): ?>
                <button class="tombol" id="tombol-bayar" type="button">Bayar sekarang</button>
            <?php endif; ?>
            <a class="tombol tombol-putih" href="<?= url('pesanan/cek_bayar.php?id=' . $id) ?>">Cek status pembayaran</a>
            <a class="kembali" href="<?= url('pesanan/detail.php?id=' . $id) ?>">Lihat detail pesanan</a>
        </section>

        <aside class="ringkasan">
            <h2>Pesananmu</h2>
            <dl>
                <?php foreach ($items as $it): ?>
                    <div class="baris">
                        <dt><?= e($it['nama']) ?> &times; <?= (int) $it['jumlah'] ?></dt>
                        <dd><?= rupiah($it['jumlah'] * $it['harga']) ?></dd>
                    </div>
                <?php endforeach; ?>
                <div class="baris total"><dt>Total</dt><dd><?= rupiah($o['total']) ?></dd></div>
            </dl>
        </aside>
    </div>
</main>

<?php if ($token): ?>
<script src="<?= e(MIDTRANS_SNAP_JS) ?>" data-client-key="<?= e(MIDTRANS_CLIENT_KEY) ?>"></script>
<script>
(function () {
    var token = <?= json_encode($token) ?>;
    var cek   = <?= json_encode(url('pesanan/cek_bayar.php?id=' . $id)) ?>;

    function bayar() {
        window.snap.pay(token, {
            onSuccess: function () { window.location = cek; },
            onPending: function () { window.location = cek; },
            onError:   function () { window.location = cek; },
            onClose:   function () {}
        });
    }

    document.getElementById('tombol-bayar').addEventListener('click', bayar);
    bayar(); // jendela pembayaran langsung terbuka
})();
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>