<?php
require_once __DIR__ . '/../includes/auth_check.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT p.*, c.nama_kategori
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$p = $stmt->fetch();

$halaman = 'produk';

if (!$p) {
    http_response_code(404);
    $judul = 'Produk tidak ditemukan';
    include __DIR__ . '/../includes/header.php';
    ?>
    <main class="wadah detail-kosong">
        <div class="kosong">
            Produk yang kamu cari tidak ada atau sudah dihapus.
            <a class="link-tebal" href="<?= url('produk/katalog.php') ?>">Lihat semua produk</a>.
        </div>
    </main>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$stok = (int) $p['stok'];

$lain = $pdo->prepare(
    'SELECT p.id, p.nama, p.harga, p.stok, p.gambar, c.nama_kategori
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id <> ?
     ORDER BY p.id DESC
     LIMIT 4'
);
$lain->execute([$p['category_id'], $p['id']]);
$produkLain = $lain->fetchAll();

$judul = $p['nama'];
include __DIR__ . '/../includes/header.php';
?>
<main>
    <div class="wadah detail">
        <div class="detail-foto">
            <img src="<?= e(gambar_produk($p, 900)) ?>" alt="<?= e($p['nama']) ?>" onerror="this.remove()">
        </div>

        <div class="detail-info">
            <a class="kembali" href="<?= url('produk/katalog.php?kategori=' . (int) $p['category_id']) ?>"><?= e($p['nama_kategori']) ?></a>
            <h1><?= e($p['nama']) ?></h1>
            <p class="harga-besar"><?= rupiah($p['harga']) ?></p>

            <?php if ($stok === 0): ?>
                <p class="stok-info tipis">Stok habis</p>
            <?php elseif ($stok <= 5): ?>
                <p class="stok-info tipis">Sisa <?= $stok ?></p>
            <?php else: ?>
                <p class="stok-info">Stok tersedia</p>
            <?php endif; ?>

            <?php if (!empty($p['deskripsi'])): ?>
                <p class="deskripsi"><?= nl2br(e($p['deskripsi'])) ?></p>
            <?php endif; ?>

            <?php if ($stok > 0): ?>
            <form class="beli" method="post" action="<?= url('keranjang/tambah.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <label class="sr" for="jumlah">Jumlah</label>
                <input class="input" id="jumlah" name="jumlah" type="number" min="1" max="<?= $stok ?>" value="1">
                <button class="tombol" type="submit">Tambah ke keranjang</button>
                <button class="tombol tombol-tinta" type="submit" formaction="<?= url('keranjang/beli.php') ?>">Beli sekarang</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($produkLain): ?>
    <section class="bagian lain">
        <div class="wadah">
            <div class="bagian-kepala">
                <h2>Produk lain di kategori ini</h2>
                <a class="link-tebal" href="<?= url('produk/katalog.php?kategori=' . (int) $p['category_id']) ?>">Lihat semua</a>
            </div>
            <div class="grid-tag">
                <?php foreach ($produkLain as $i => $p): ?>
                    <?php include __DIR__ . '/../includes/kartu_produk.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>