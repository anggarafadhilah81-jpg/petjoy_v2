<?php
require_once __DIR__ . '/../../includes/auth_check.php';
wajib_admin();

// Hapus produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid() && ($_POST['aksi'] ?? '') === 'hapus') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT nama, gambar FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $p = $stmt->fetch();

    if ($p) {
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);

            // Hapus juga file fotonya kalau berupa file di server (bukan link)
            $g = (string) $p['gambar'];
            if ($g !== '' && !preg_match('~^https?://~i', $g)) {
                $berkas = ROOT_PATH . '/assets/img/produk/' . basename($g);
                if (is_file($berkas)) {
                    @unlink($berkas);
                }
            }
            flash_set($p['nama'] . ' dihapus.', 'info');
        } catch (PDOException $ex) {
            flash_set($p['nama'] . ' sudah pernah dipesan, jadi tidak bisa dihapus. Ubah stoknya menjadi 0 saja.', 'error');
        }
    }
    redirect('admin/produk/index.php');
}

$q     = trim((string) ($_GET['q'] ?? ''));
$kat   = (int) ($_GET['kategori'] ?? 0);
$tipis = ($_GET['stok'] ?? '') === 'tipis';

$where = [];
$param = [];
if ($q !== '') {
    $where[] = 'p.nama LIKE ?';
    $param[] = '%' . $q . '%';
}
if ($kat > 0) {
    $where[] = 'p.category_id = ?';
    $param[] = $kat;
}
if ($tipis) {
    $where[] = 'p.stok <= 5';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT p.id, p.nama, p.harga, p.stok, p.gambar, c.nama_kategori
     FROM products p
     JOIN categories c ON c.id = p.category_id
     $sqlWhere
     ORDER BY p.id DESC"
);
$stmt->execute($param);
$produk = $stmt->fetchAll();

$kategori = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori')->fetchAll();

$judul = 'Kelola produk';
include __DIR__ . '/../../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Kelola produk</h1>
    <?php $menu_admin = 'produk'; include __DIR__ . '/../../includes/admin_nav.php'; ?>

    <div class="bar-alat">
        <form class="cari" method="get" role="search">
            <?php if ($tipis): ?><input type="hidden" name="stok" value="tipis"><?php endif; ?>
            <label class="sr" for="q">Cari produk</label>
            <input class="input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama produk">
            <select class="input" name="kategori" aria-label="Filter kategori">
                <option value="0">Semua kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= $kat === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="tombol tombol-putih" type="submit">Cari</button>
        </form>
        <a class="tombol" href="<?= url('admin/produk/form.php') ?>">Tambah produk</a>
    </div>

    <?php if ($tipis): ?>
        <p class="hasil-info">Menampilkan produk dengan stok 5 atau kurang. <a class="link-tebal" href="<?= url('admin/produk/index.php') ?>">Tampilkan semua</a></p>
    <?php endif; ?>

    <?php if (!$produk): ?>
        <div class="kosong">Tidak ada produk yang cocok.</div>
    <?php else: ?>
    <div class="tabel-bungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th scope="col">Foto</th>
                    <th scope="col">Produk</th>
                    <th scope="col">Harga</th>
                    <th scope="col">Stok</th>
                    <th scope="col" class="kanan">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produk as $p): ?>
                <tr>
                    <td>
                        <span class="tabel-foto"><img src="<?= e(gambar_produk($p, 120)) ?>" alt="" loading="lazy" onerror="this.remove()"></span>
                    </td>
                    <td>
                        <p class="tabel-nama"><?= e($p['nama']) ?></p>
                        <p class="tabel-sub"><?= e($p['nama_kategori']) ?></p>
                    </td>
                    <td><?= rupiah($p['harga']) ?></td>
                    <td>
                        <?php if ((int) $p['stok'] === 0): ?>
                            <span class="status status-dibatalkan">Habis</span>
                        <?php elseif ((int) $p['stok'] <= 5): ?>
                            <span class="status status-dikirim">Sisa <?= (int) $p['stok'] ?></span>
                        <?php else: ?>
                            <?= (int) $p['stok'] ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="aksi-baris">
                            <a class="tombol tombol-kecil tombol-putih" href="<?= url('admin/produk/form.php?id=' . (int) $p['id']) ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Hapus produk ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button class="tautan-hapus" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>