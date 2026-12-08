<?php
require_once __DIR__ . '/../../includes/auth_check.php';
wajib_admin();

$errors = [];
$editId = (int) ($_GET['edit'] ?? 0);
$nama   = '';

// Mode edit: isi formulir dengan nama kategori yang dipilih
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT nama_kategori FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $nama = (string) $stmt->fetchColumn();
    if ($nama === '') {
        flash_set('Kategori tidak ditemukan.', 'error');
        redirect('admin/kategori/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';

    } elseif ($aksi === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare(
            'SELECT c.nama_kategori, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS jumlah
             FROM categories c WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        $k = $stmt->fetch();

        if ($k) {
            if ((int) $k['jumlah'] > 0) {
                flash_set('Kategori ' . $k['nama_kategori'] . ' masih dipakai ' . (int) $k['jumlah'] . ' produk. Pindahkan atau hapus produknya dulu.', 'error');
            } else {
                $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                flash_set('Kategori ' . $k['nama_kategori'] . ' dihapus.', 'info');
            }
        }
        redirect('admin/kategori/index.php');

    } elseif ($aksi === 'simpan') {
        $editId = (int) ($_POST['id'] ?? 0);
        $nama   = trim((string) ($_POST['nama'] ?? ''));

        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors[] = 'Isi nama kategori, maksimal 100 huruf.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM categories WHERE LOWER(nama_kategori) = LOWER(?) AND id <> ? LIMIT 1');
            $stmt->execute([$nama, $editId]);
            if ($stmt->fetch()) {
                $errors[] = 'Nama kategori itu sudah ada.';
            }
        }

        if (!$errors) {
            try {
                if ($editId > 0) {
                    $pdo->prepare('UPDATE categories SET nama_kategori = ? WHERE id = ?')->execute([$nama, $editId]);
                    flash_set('Kategori diperbarui.', 'sukses');
                } else {
                    $pdo->prepare('INSERT INTO categories (nama_kategori) VALUES (?)')->execute([$nama]);
                    flash_set('Kategori ditambahkan.', 'sukses');
                }
                redirect('admin/kategori/index.php');
            } catch (PDOException $ex) {
                $errors[] = 'Kategori belum bisa disimpan. Coba lagi sebentar lagi.';
            }
        }
    }
}

$daftar = $pdo->query(
    'SELECT c.id, c.nama_kategori, COUNT(p.id) AS jumlah
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.nama_kategori
     ORDER BY c.nama_kategori'
)->fetchAll();

$judul = 'Kelola kategori';
include __DIR__ . '/../../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Kelola kategori</h1>
    <?php $menu_admin = 'kategori'; include __DIR__ . '/../../includes/admin_nav.php'; ?>

    <div class="dua-kolom">
        <div class="tabel-bungkus">
            <table class="tabel sempit">
                <thead>
                    <tr>
                        <th scope="col">Kategori</th>
                        <th scope="col">Produk</th>
                        <th scope="col" class="kanan">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $k): ?>
                    <tr>
                        <td><p class="tabel-nama"><?= e($k['nama_kategori']) ?></p></td>
                        <td><?= (int) $k['jumlah'] ?></td>
                        <td>
                            <div class="aksi-baris">
                                <a class="tombol tombol-kecil tombol-putih" href="<?= url('admin/kategori/index.php?edit=' . (int) $k['id']) ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus kategori ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                                    <button class="tautan-hapus" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form class="form-kartu form-samping" method="post" novalidate>
            <h2><?= $editId > 0 ? 'Edit kategori' : 'Tambah kategori' ?></h2>

            <?php if ($errors): ?>
                <div class="pesan error" role="alert">
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" value="<?= $editId ?>">

            <div class="kolom">
                <label for="nama">Nama kategori</label>
                <input class="input" id="nama" name="nama" type="text" value="<?= e($nama) ?>" placeholder="Contoh: Makanan Ikan" required>
            </div>

            <button class="tombol" type="submit"><?= $editId > 0 ? 'Simpan perubahan' : 'Tambah kategori' ?></button>
            <?php if ($editId > 0): ?>
                <a class="tombol tombol-putih" href="<?= url('admin/kategori/index.php') ?>">Batal</a>
            <?php endif; ?>
        </form>
    </div>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>