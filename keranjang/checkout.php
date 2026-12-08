<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
wajib_login();

// Mode "Beli sekarang": hanya satu barang, isi keranjang tidak ikut
$langsung = ($_GET['langsung'] ?? '') === '1';

if ($langsung) {
    $bl     = $_SESSION['beli_langsung'] ?? null;
    $sumber = $bl ? [(int) $bl['id'] => (int) $bl['jumlah']] : [];
    [$items, $total] = muat_item($pdo, $sumber);
    $kembaliUrl  = url('produk/detail.php?id=' . (int) ($bl['id'] ?? 0));
    $kembaliTeks = 'Kembali ke produk';
    $kosongKe    = 'produk/katalog.php';
    $kosongPesan = 'Pilih produk yang ingin dibeli dulu.';
} else {
    [$items, $total] = muat_keranjang($pdo);
    $kembaliUrl  = url('keranjang/keranjang.php');
    $kembaliTeks = 'Ubah isi keranjang';
    $kosongKe    = 'keranjang/keranjang.php';
    $kosongPesan = 'Keranjangmu masih kosong.';
}

if (!$items) {
    flash_set($kosongPesan, 'info');
    redirect($kosongKe);
}

$metodeBayar = ['QRIS', 'COD'];

// Isi awal formulir dari data akun
$stmt = $pdo->prepare('SELECT nama, no_hp, alamat FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$akun = $stmt->fetch() ?: [];

$nama   = $akun['nama'] ?? '';
$no_hp  = $akun['no_hp'] ?? '';
$alamat = $akun['alamat'] ?? '';
$metode = $metodeBayar[0];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim((string) ($_POST['nama'] ?? ''));
    $no_hp  = trim((string) ($_POST['no_hp'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    $metode = (string) ($_POST['metode'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    }
    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Isi nama penerima, maksimal 100 huruf.';
    }
    if (!preg_match('/^[0-9+\s-]{9,20}$/', $no_hp)) {
        $errors[] = 'Isi nomor HP yang benar, hanya angka dan minimal 9 digit.';
    }
    if (mb_strlen($alamat) < 10) {
        $errors[] = 'Isi alamat pengiriman selengkapnya, minimal 10 huruf.';
    }
    if (!in_array($metode, $metodeBayar, true)) {
        $errors[] = 'Pilih metode pembayaran.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Kunci baris produk supaya stok tidak dipakai dua pesanan sekaligus
            $ids  = array_column($items, 'id');
            $in   = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, nama, harga, stok FROM products WHERE id IN ($in) FOR UPDATE");
            $stmt->execute($ids);
            $terkunci = [];
            foreach ($stmt->fetchAll() as $r) {
                $terkunci[(int) $r['id']] = $r;
            }

            // Cek stok dan hitung total dari harga di database
            $totalAsli = 0;
            foreach ($items as $it) {
                $r = $terkunci[(int) $it['id']] ?? null;
                if (!$r || (int) $r['stok'] < $it['jumlah']) {
                    throw new RuntimeException('Stok ' . ($r['nama'] ?? 'salah satu produk') . ' tidak cukup. Periksa lagi pesananmu.');
                }
                $totalAsli += $it['jumlah'] * $r['harga'];
            }

            $stmt = $pdo->prepare(
                'INSERT INTO orders (user_id, nama_penerima, no_hp, alamat_pengiriman, metode_pembayaran, total, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$_SESSION['user_id'], $nama, $no_hp, $alamat, $metode, $totalAsli, 'menunggu']);
            $orderId = (int) $pdo->lastInsertId();

            $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, jumlah, harga) VALUES (?, ?, ?, ?)');
            $kurangi = $pdo->prepare('UPDATE products SET stok = stok - ? WHERE id = ?');
            foreach ($items as $it) {
                $r = $terkunci[(int) $it['id']];
                $insItem->execute([$orderId, $it['id'], $it['jumlah'], $r['harga']]);
                $kurangi->execute([$it['jumlah'], $it['id']]);
            }

            $pdo->commit();

            // Bersihkan hanya sumber yang dipakai; keranjang tidak disentuh saat "Beli sekarang"
            if ($langsung) {
                unset($_SESSION['beli_langsung']);
            } else {
                $_SESSION['keranjang'] = [];
            }

            flash_set('Pesanan ' . kode_pesanan($orderId) . ' berhasil dibuat.', 'sukses');
            redirect(($metode === 'Bayar Online' ? 'pesanan/bayar.php' : 'pesanan/detail.php') . '?id=' . $orderId);

        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $ex->getMessage();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Pesanan belum bisa dibuat. Coba lagi sebentar lagi.';
        }
    }
}

$judul = 'Checkout';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Checkout</h1>

    <div class="dua-kolom">
        <form class="form-kartu" method="post" novalidate>
            <?php if ($errors): ?>
                <div class="pesan error" role="alert">
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?= csrf_field() ?>

            <div class="kolom">
                <label for="nama">Nama penerima</label>
                <input class="input" id="nama" name="nama" type="text" value="<?= e($nama) ?>" autocomplete="name" required>
            </div>

            <div class="kolom">
                <label for="no_hp">Nomor HP</label>
                <input class="input" id="no_hp" name="no_hp" type="tel" value="<?= e($no_hp) ?>" autocomplete="tel" required>
            </div>

            <div class="kolom">
                <label for="alamat">Alamat pengiriman</label>
                <textarea class="input" id="alamat" name="alamat" rows="4" autocomplete="street-address" required><?= e($alamat) ?></textarea>
            </div>

            <fieldset class="opsi-bayar">
                <legend>Metode pembayaran</legend>
                <?php foreach ($metodeBayar as $m): ?>
                    <label class="opsi">
                        <input type="radio" name="metode" value="<?= e($m) ?>" <?= $m === $metode ? 'checked' : '' ?>>
                        <?= e($m) ?>
                    </label>
                <?php endforeach; ?>
                <small>QRIS: scan kode QRIS toko lalu unggah bukti pembayaran di halaman pesanan, admin yang memeriksa. COD: bayar saat barang tiba.</small>
            </fieldset>

            <button class="tombol" type="submit">Buat pesanan</button>
        </form>

        <aside class="ringkasan">
            <h2>Pesananmu</h2>
            <?php if ($langsung): ?>
                <small>Hanya barang ini yang dibeli. Isi keranjangmu tidak ikut.</small>
            <?php endif; ?>
            <dl>
                <?php foreach ($items as $it): ?>
                    <div class="baris">
                        <dt><?= e($it['nama']) ?> &times; <?= (int) $it['jumlah'] ?></dt>
                        <dd><?= rupiah($it['subtotal']) ?></dd>
                    </div>
                <?php endforeach; ?>
                <div class="baris total"><dt>Total</dt><dd><?= rupiah($total) ?></dd></div>
            </dl>
            <a class="tombol tombol-putih tombol-kecil" href="<?= e($kembaliUrl) ?>"><?= e($kembaliTeks) ?></a>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>