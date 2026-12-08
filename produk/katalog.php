<?php
require_once __DIR__ . '/../includes/auth_check.php';

$q      = trim((string) ($_GET['q'] ?? ''));
$kat    = (int) ($_GET['kategori'] ?? 0);
$urut   = (string) ($_GET['urut'] ?? 'terbaru');
$hal    = max(1, (int) ($_GET['hal'] ?? 1));
$perHal = 12;

// kode => [label di menu, urutan SQL]
$urutan = [
    'terbaru'  => ['Terbaru', 'p.id DESC'],
    'termurah' => ['Harga termurah', 'p.harga ASC'],
    'termahal' => ['Harga termahal', 'p.harga DESC'],
    'nama'     => ['Nama A-Z', 'p.nama ASC'],
];
if (!isset($urutan[$urut])) {
    $urut = 'terbaru';
}

// Menyusun link yang mempertahankan pencarian/filter yang sedang aktif
function link_katalog(array $ubah): string
{
    $param = array_merge($_GET, $ubah);
    foreach ($param as $k => $v) {
        if ($v === '' || $v === null || $v === 0 || $v === '0') {
            unset($param[$k]);
        }
    }
    $qs = http_build_query($param);
    return url('produk/katalog.php') . ($qs !== '' ? '?' . $qs : '');
}

$where = [];
$param = [];
if ($q !== '') {
    $where[] = '(p.nama LIKE ? OR p.deskripsi LIKE ?)';
    $param[] = '%' . $q . '%';
    $param[] = '%' . $q . '%';
}
if ($kat > 0) {
    $where[] = 'p.category_id = ?';
    $param[] = $kat;
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $sqlWhere");
$stmt->execute($param);
$total     = (int) $stmt->fetchColumn();
$jumlahHal = max(1, (int) ceil($total / $perHal));
$hal       = min($hal, $jumlahHal);
$offset    = ($hal - 1) * $perHal;

$stmt = $pdo->prepare(
    "SELECT p.id, p.nama, p.harga, p.stok, p.gambar, c.nama_kategori
     FROM products p
     JOIN categories c ON c.id = p.category_id
     $sqlWhere
     ORDER BY {$urutan[$urut][1]}
     LIMIT $perHal OFFSET $offset"
);
$stmt->execute($param);
$produk = $stmt->fetchAll();

$kategori = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY id')->fetchAll();

$judul   = 'Produk';
$halaman = 'produk';
include __DIR__ . '/../includes/header.php';
?>
<main>
    <section class="wadah judul-halaman">
        <h1>Semua produk</h1>
        <p>Cari makanan, mainan, dan perlengkapan untuk hewanmu.</p>
    </section>

    <section class="wadah katalog">
        <div class="filter">
            <form class="cari" method="get" role="search">
                <?php if ($kat > 0): ?><input type="hidden" name="kategori" value="<?= $kat ?>"><?php endif; ?>
                <label class="sr" for="q">Cari produk</label>
                <input class="input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama produk">
                <select class="input" name="urut" aria-label="Urutkan produk">
                    <?php foreach ($urutan as $kode => $opsi): ?>
                        <option value="<?= e($kode) ?>" <?= $kode === $urut ? 'selected' : '' ?>><?= e($opsi[0]) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="tombol" type="submit">Cari</button>
            </form>

            <nav class="chip-daftar" aria-label="Kategori">
                <a class="chip <?= $kat === 0 ? 'aktif' : '' ?>" href="<?= e(link_katalog(['kategori' => null, 'hal' => null])) ?>">Semua</a>
                <?php foreach ($kategori as $k): ?>
                    <a class="chip <?= $kat === (int) $k['id'] ? 'aktif' : '' ?>"
                       href="<?= e(link_katalog(['kategori' => (int) $k['id'], 'hal' => null])) ?>"><?= e($k['nama_kategori']) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <?php if (!$produk): ?>
            <div class="kosong">
                Tidak ada produk yang cocok. Coba kata kunci lain, atau
                <a class="link-tebal" href="<?= url('produk/katalog.php') ?>">tampilkan semua produk</a>.
            </div>
        <?php else: ?>
            <p class="hasil-info"><?= $total ?> produk ditemukan<?= $q !== '' ? ' untuk "' . e($q) . '"' : '' ?></p>

            <div class="grid-tag">
                <?php foreach ($produk as $i => $p): ?>
                    <?php include __DIR__ . '/../includes/kartu_produk.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($jumlahHal > 1): ?>
            <nav class="halaman-daftar" aria-label="Halaman">
                <a class="hal <?= $hal <= 1 ? 'mati' : '' ?>" href="<?= e(link_katalog(['hal' => $hal - 1])) ?>">Sebelumnya</a>
                <?php for ($n = 1; $n <= $jumlahHal; $n++): ?>
                    <a class="hal <?= $n === $hal ? 'aktif' : '' ?>" href="<?= e(link_katalog(['hal' => $n])) ?>"><?= $n ?></a>
                <?php endfor; ?>
                <a class="hal <?= $hal >= $jumlahHal ? 'mati' : '' ?>" href="<?= e(link_katalog(['hal' => $hal + 1])) ?>">Berikutnya</a>
            </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>