<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
wajib_login();

[$items, $total] = muat_keranjang($pdo);
$jumlahBarang = array_sum(array_column($items, 'jumlah'));

$judul = 'Keranjang';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Keranjang</h1>

    <?php if (!$items): ?>
        <div class="kosong">
            Keranjangmu masih kosong.
            <a class="link-tebal" href="<?= url('produk/katalog.php') ?>">Lihat produk</a>.
        </div>
    <?php else: ?>
    <div class="dua-kolom">
        <div class="daftar-item">
            <?php foreach ($items as $it): ?>
            <article class="item">
                <a class="item-foto" href="<?= url('produk/detail.php?id=' . (int) $it['id']) ?>" aria-label="Lihat <?= e($it['nama']) ?>">
                    <img src="<?= e(gambar_produk($it, 200)) ?>" alt="" onerror="this.remove()">
                </a>

                <div>
                    <h2 class="item-nama"><a href="<?= url('produk/detail.php?id=' . (int) $it['id']) ?>"><?= e($it['nama']) ?></a></h2>
                    <p class="item-harga"><?= rupiah($it['harga']) ?> per barang</p>

                    <form class="item-ubah" method="post" action="<?= url('keranjang/ubah.php') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="ubah">
                        <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                        <label class="sr" for="jml-<?= (int) $it['id'] ?>">Jumlah <?= e($it['nama']) ?></label>
                        <input class="input" id="jml-<?= (int) $it['id'] ?>" name="jumlah" type="number" min="1" max="<?= (int) $it['stok'] ?>" value="<?= (int) $it['jumlah'] ?>">
                        <button class="tombol tombol-kecil tombol-putih" type="submit">Ubah</button>
                    </form>
                </div>

                <div class="item-kanan">
                    <p class="item-subtotal"><?= rupiah($it['subtotal']) ?></p>
                    <form method="post" action="<?= url('keranjang/ubah.php') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
                        <button class="tautan-hapus" type="submit">Hapus</button>
                    </form>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <aside class="ringkasan">
            <h2>Ringkasan</h2>
            <dl>
                <div class="baris"><dt>Jumlah barang</dt><dd><?= (int) $jumlahBarang ?></dd></div>
                <div class="baris total"><dt>Total</dt><dd><?= rupiah($total) ?></dd></div>
            </dl>
            <a class="tombol tombol-tinta" href="<?= url('keranjang/checkout.php') ?>">Lanjut ke checkout</a>
            <form method="post" action="<?= url('keranjang/ubah.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="kosongkan">
                <button class="tautan-hapus" type="submit">Kosongkan keranjang</button>
            </form>
        </aside>
    </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>