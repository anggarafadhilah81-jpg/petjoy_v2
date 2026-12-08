<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$o = $stmt->fetch();

$admin     = role_sekarang() === 'admin';
$punyaSaya = $o && (int) $o['user_id'] === (int) $_SESSION['user_id'];

// Pelanggan hanya boleh melihat pesanannya sendiri; admin boleh semua
if (!$o || (!$punyaSaya && !$admin)) {
    http_response_code(404);
    $judul = 'Pesanan tidak ditemukan';
    include __DIR__ . '/../includes/header.php';
    ?>
    <main class="wadah halaman-isi">
        <div class="kosong">
            Pesanan tidak ditemukan.
            <a class="link-tebal" href="<?= url('pesanan/riwayat.php') ?>">Kembali ke riwayat saya</a>.
        </div>
    </main>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$manual     = $o['metode_pembayaran'] !== 'COD';   // transfer manual
$bisaUnggah = $punyaSaya && $manual && $o['status'] === 'menunggu';
$errors     = [];

// Unggah bukti pembayaran
$batasByte = batas_unggah_byte();
$batasTeks = format_ukuran($batasByte);

// Kalau file lebih besar dari post_max_size, PHP membuang seluruh kiriman formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $errors[] = 'Ukuran foto melebihi batas server (' . $batasTeks . ').';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'unggah_bukti') {
    $f        = $_FILES['bukti'] ?? null;
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info     = null;

    if (!$bisaUnggah) {
        $errors[] = 'Bukti pembayaran tidak bisa diunggah untuk pesanan ini.';
    } elseif (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    } elseif (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Pilih foto bukti pembayaran dulu.';
    } elseif (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        $errors[] = 'Ukuran foto melebihi batas server (' . $batasTeks . ').';
    } elseif ($f['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Foto gagal diunggah (kode ' . (int) $f['error'] . '). Coba pilih file lain.';
    } elseif ($f['size'] > $batasByte) {
        $errors[] = 'Ukuran foto maksimal ' . $batasTeks . '.';
    } else {
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !isset($ekstensi[$info['mime']])) {
            $errors[] = 'Foto harus berformat JPG, PNG, atau WebP.';
        }
    }

    if (!$errors) {
        $folder = ROOT_PATH . '/assets/img/bukti/';
        if (!is_dir($folder)) {
            @mkdir($folder, 0775, true);
        }
        $nama = bin2hex(random_bytes(10)) . '.' . $ekstensi[$info['mime']];

        if (!is_dir($folder)) {
            $errors[] = 'Folder assets/img/bukti tidak bisa dibuat. Buat folder bernama "bukti" di dalam assets/img secara manual.';
        } elseif (!move_uploaded_file($f['tmp_name'], $folder . $nama)) {
            $errors[] = 'Foto belum bisa disimpan ke folder assets/img/bukti.';
        } else {
            try {
                $pdo->prepare('UPDATE orders SET bukti_bayar = ?, bukti_diunggah_pada = NOW() WHERE id = ?')
                    ->execute([$nama, $id]);

                // Hapus bukti lama yang diganti
                $lama = (string) ($o['bukti_bayar'] ?? '');
                if ($lama !== '' && is_file($folder . basename($lama))) {
                    @unlink($folder . basename($lama));
                }

                flash_set('Bukti pembayaran terkirim. Admin akan memeriksanya.', 'sukses');
                redirect('pesanan/detail.php?id=' . $id);
            } catch (PDOException $ex) {
                @unlink($folder . $nama);
                $errors[] = 'Data bukti belum bisa disimpan ke database. Pastikan kolom bukti_bayar dan bukti_diunggah_pada sudah ada di tabel orders.';
            }
        }
    }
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

$punyaBukti = !empty($o['bukti_bayar']);

$judul   = 'Pesanan ' . kode_pesanan($o['id']);
$halaman = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <a class="kembali" href="<?= url('pesanan/riwayat.php') ?>">Kembali ke riwayat saya</a>
    <h1 class="judul-pesanan">
        <?= e(kode_pesanan($o['id'])) ?>
        <span class="status status-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
    </h1>

    <div class="dua-kolom">
        <div class="daftar-item">

            <?php if ($manual): ?>
            <section class="form-kartu">
                <?php if ($o['status'] === 'menunggu'): ?>
                    <h2>Pembayaran</h2>
                    <?php if ($punyaSaya): ?>
                        <p>Scan kode QRIS di bawah dan bayar <strong><?= rupiah($o['total']) ?></strong> sesuai total pesanan, lalu unggah foto bukti pembayarannya.</p>
                        <?php $berkasQris = ROOT_PATH . '/assets/img/qris.jpg'; ?>
                        <?php if (is_file($berkasQris)): ?>
                            <div class="qris">
                                <img src="<?= url('assets/img/qris.jpg') ?>?v=<?= filemtime($berkasQris) ?>" alt="Kode QRIS untuk membayar pesanan">
                                <p class="tabel-sub">Nominal yang harus dibayar: <strong><?= rupiah($o['total']) ?></strong></p>
                            </div>
                        <?php else: ?>
                            <div class="pesan error">QRIS belum tersedia saat ini. Silakan hubungi toko.</div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>Pesanan ini dibayar dengan transfer. Periksa bukti pembayarannya, lalu ubah statusnya di halaman Kelola pesanan.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <h2>Bukti pembayaran</h2>
                <?php endif; ?>

                <?php if ($punyaBukti): ?>
                    <a class="bukti" href="<?= url('assets/img/bukti/' . rawurlencode($o['bukti_bayar'])) ?>" target="_blank" rel="noopener">
                        <img src="<?= url('assets/img/bukti/' . rawurlencode($o['bukti_bayar'])) ?>" alt="Bukti pembayaran <?= e(kode_pesanan($o['id'])) ?>">
                    </a>
                    <p class="tabel-sub">
                        Diunggah <?= e(tanggal_indo($o['bukti_diunggah_pada'])) ?><?= $o['status'] === 'menunggu' ? '. Menunggu diperiksa admin.' : '.' ?>
                    </p>
                <?php elseif (!$bisaUnggah): ?>
                    <p class="tabel-sub">Belum ada bukti pembayaran yang diunggah.</p>
                <?php endif; ?>

                <?php if ($bisaUnggah): ?>
                    <?php if ($errors): ?>
                        <div class="pesan error" role="alert">
                            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="unggah_bukti">
                        <div class="kolom">
                            <label for="bukti"><?= $punyaBukti ? 'Ganti bukti transfer' : 'Foto bukti transfer' ?></label>
                            <input class="input" id="bukti" name="bukti" type="file" accept="image/jpeg,image/png,image/webp" required>
                            <small>JPG, PNG, atau WebP, maksimal <?= e($batasTeks) ?>.</small>
                        </div>
                        <button class="tombol" type="submit"><?= $punyaBukti ? 'Kirim ulang bukti' : 'Kirim bukti' ?></button>
                    </form>
                <?php endif; ?>
            </section>
            <?php endif; ?>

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

            <?php if ($admin): ?>
                <a class="tombol tombol-putih tombol-kecil" href="<?= url('admin/pesanan/index.php') ?>">Ubah status di Kelola pesanan</a>
            <?php endif; ?>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>