<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/booking.php';
wajib_login();

// Pembatalan: hanya booking milik sendiri yang masih "menunggu" dan belum lunas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid() && ($_POST['aksi'] ?? '') === 'batal') {
    $stmt = $pdo->prepare(
        "UPDATE bookings SET status = 'dibatalkan'
         WHERE id = ? AND user_id = ? AND status = 'menunggu' AND status_bayar <> 'lunas'"
    );
    $stmt->execute([(int) ($_POST['id'] ?? 0), $_SESSION['user_id']]);

    if ($stmt->rowCount() > 0) {
        flash_set('Booking dibatalkan.', 'info');
    } else {
        flash_set('Booking itu tidak bisa dibatalkan lagi.', 'error');
    }
    redirect('booking/riwayat_booking.php');
}

$stmt = $pdo->prepare('SELECT * FROM bookings WHERE user_id = ? ORDER BY tanggal DESC, jam DESC, id DESC');
$stmt->execute([$_SESSION['user_id']]);
$booking = $stmt->fetchAll();

$judul   = 'Riwayat saya';
$halaman = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Riwayat saya</h1>
    <?php $tab_aktif = 'booking'; include __DIR__ . '/../includes/tab_riwayat.php'; ?>

    <?php if (!$booking): ?>
        <div class="kosong">
            Kamu belum punya booking.
            <a class="link-tebal" href="<?= url('booking/form_booking.php') ?>">Buat booking grooming</a>.
        </div>
    <?php else: ?>
        <p class="hasil-info">
            <a class="link-tebal" href="<?= url('booking/form_booking.php') ?>">Buat booking baru</a>
        </p>

        <div class="booking-daftar">
            <?php foreach ($booking as $b): ?>
            <?php [$teksBayar, $kelasBayar] = label_bayar($b); ?>
            <article class="booking-kartu">
                <div>
                    <h2 class="booking-hewan"><?= e($b['nama_hewan']) ?></h2>
                    <p class="booking-meta"><?= e($b['jenis_hewan']) ?>, <?= e($b['layanan']) ?></p>
                    <p class="booking-waktu"><?= e(tanggal_pendek($b['tanggal'])) ?>, pukul <?= e(substr($b['jam'], 0, 5)) ?></p>
                    <?php if ((float) $b['harga'] > 0): ?>
                        <p class="booking-meta">Biaya <?= rupiah($b['harga']) ?>, <?= e($b['metode_pembayaran']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($b['catatan'])): ?>
                        <p class="booking-catatan"><?= nl2br(e($b['catatan'])) ?></p>
                    <?php endif; ?>
                </div>

                <div class="booking-aksi">
                    <span class="status status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span>
                    <?php if ((float) $b['harga'] > 0): ?>
                        <span class="status <?= e($kelasBayar) ?>"><?= e($teksBayar) ?></span>
                        <a class="tombol tombol-kecil tombol-putih" href="<?= url('booking/detail.php?id=' . (int) $b['id']) ?>">
                            <?= ($b['metode_pembayaran'] === 'QRIS' && $b['status_bayar'] !== 'lunas' && !in_array($b['status'], ['dibatalkan', 'selesai'], true)) ? 'Bayar' : 'Lihat' ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($b['status'] === 'menunggu' && $b['status_bayar'] !== 'lunas'): ?>
                    <form method="post" onsubmit="return confirm('Batalkan booking ini?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="batal">
                        <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                        <button class="tautan-hapus" type="submit">Batalkan</button>
                    </form>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>