<?php
/** Kartu produk. Butuh: $p (data produk + nama_kategori) dan $i (urutan, untuk jeda animasi). */
?>
<article class="tag reveal" style="--i:<?= (int) ($i % 4) ?>">
    <a class="tag-foto" href="<?= url('produk/detail.php?id=' . (int) $p['id']) ?>" aria-label="Lihat <?= e($p['nama']) ?>">
        <span class="tag-gambar">
            <img src="<?= e(gambar_produk($p)) ?>" alt="" loading="lazy" onerror="this.remove()">
        </span>
    </a>
    <div class="tag-isi">
        <p class="tag-kat"><?= e($p['nama_kategori']) ?></p>
        <h3 class="tag-nama"><a href="<?= url('produk/detail.php?id=' . (int) $p['id']) ?>"><?= e($p['nama']) ?></a></h3>
        <div class="tag-bawah">
            <div>
                <span class="harga"><?= rupiah($p['harga']) ?></span>
                <?php if ((int) $p['stok'] > 0 && (int) $p['stok'] <= 5): ?>
                    <span class="sisa">Sisa <?= (int) $p['stok'] ?></span>
                <?php endif; ?>
            </div>
            <?php if ((int) $p['stok'] > 0): ?>
            <form method="post" action="<?= url('keranjang/tambah.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="tombol tombol-kecil" type="submit">Tambah</button>
            </form>
            <?php else: ?>
                <span class="habis">Stok habis</span>
            <?php endif; ?>
        </div>
    </div>
</article>