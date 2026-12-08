<?php
require_once __DIR__ . '/includes/auth_check.php';

$kategori = $pdo->query('SELECT nama_kategori FROM categories ORDER BY id')->fetchAll();
$produk = $pdo->query(
    'SELECT p.id, p.nama, p.harga, p.stok, p.gambar, c.nama_kategori
     FROM products p
     JOIN categories c ON c.id = p.category_id
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT 8'
)->fetchAll();

$judul   = 'Makanan, mainan, dan grooming hewan';
$halaman = 'beranda';
$kalimat = 'Semua kebutuhan si berbulu, dari makan sampai mandi.';

include __DIR__ . '/includes/header.php';
?>
<main>
    <section class="hero">
        <div class="wadah hero-isi">
            <div>
                <h1>
                    <?php foreach (explode(' ', $kalimat) as $i => $kata): ?><span class="kata" style="--i:<?= $i ?>"><?= e($kata) ?></span> <?php endforeach; ?>
                </h1>
                <p class="hero-teks">Makanan, mainan, dan perlengkapan untuk kucing dan anjing, plus booking grooming online.</p>
                <div class="hero-aksi">
                    <a class="tombol tombol-tinta" href="<?= url('produk/katalog.php') ?>">Lihat produk</a>
                    <a class="tombol tombol-putih" href="<?= url('booking/form_booking.php') ?>">Booking grooming</a>
                </div>
            </div>

            <div class="hero-foto">
                <div class="hero-blob">
                    <img src="assets/img/dashboard.jpg" alt="" onerror="this.remove()">
                </div>
                <div class="stiker">Grooming bisa dibooking online</div>
            </div>
        </div>
    </section>

    <?php if ($kategori): ?>
    <div class="marquee" aria-hidden="true">
        <div class="marquee-track">
            <?php for ($g = 0; $g < 2; $g++): ?>
            <div class="marquee-grup">
                <?php for ($r = 0; $r < 2; $r++): foreach ($kategori as $k): ?>
                    <span><?= e($k['nama_kategori']) ?></span>
                    <svg viewBox="0 0 24 24"><use href="#ikon-cakar"/></svg>
                <?php endforeach; endfor; ?>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>

    <section class="bagian">
        <div class="wadah">
            <div class="bagian-kepala">
                <div>
                    <h2>Produk pilihan</h2>
                    <p>Makanan, mainan, dan perlengkapan yang paling sering dicari.</p>
                </div>
                <a class="link-tebal" href="<?= url('produk/katalog.php') ?>">Lihat semua produk</a>
            </div>

            <?php if (!$produk): ?>
                <div class="kosong">Belum ada produk. Admin bisa menambahkannya dari dashboard.</div>
            <?php else: ?>
            <div class="grid-tag">
                <?php foreach ($produk as $i => $p): ?>
                <article class="tag reveal" style="--i:<?= $i % 4 ?>">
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
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="bagian grooming">
        <div class="wadah grooming-isi">
            <div>
                <h2>Mandi dan rapikan bulu tanpa antre</h2>
                <p class="grooming-teks">Pilih layanan, tanggal, dan jam. Jadwalmu kami konfirmasi, dan statusnya bisa dipantau dari akunmu.</p>
                <a class="tombol" href="<?= url('booking/form_booking.php') ?>">Booking grooming</a>
            </div>
            <div class="grooming-foto">
                <img src="assets/img/grooming.jpg" alt="" loading="lazy" onerror="this.remove()">
            </div>
        </div>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>