<?php
require_once __DIR__ . '/../../includes/auth_check.php';
wajib_admin();

// Ada ?id= berarti edit, tidak ada berarti tambah produk baru
$id = (int) ($_GET['id'] ?? 0);
$produk = null;
if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $produk = $stmt->fetch();
    if (!$produk) {
        flash_set('Produk tidak ditemukan.', 'error');
        redirect('admin/produk/index.php');
    }
}

$kategori   = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori')->fetchAll();
$idKategori = array_map('intval', array_column($kategori, 'id'));

$gambarLama = (string) ($produk['gambar'] ?? '');
$adaLink    = (bool) preg_match('~^https?://~i', $gambarLama);

$nama      = $produk['nama'] ?? '';
$kat       = (int) ($produk['category_id'] ?? 0);
$harga     = isset($produk['harga']) ? (string) (int) $produk['harga'] : '';
$stok      = isset($produk['stok']) ? (string) (int) $produk['stok'] : '';
$deskripsi = $produk['deskripsi'] ?? '';
$link      = $adaLink ? $gambarLama : '';
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim((string) ($_POST['nama'] ?? ''));
    $kat       = (int) ($_POST['category_id'] ?? 0);
    $harga     = trim((string) ($_POST['harga'] ?? ''));
    $stok      = trim((string) ($_POST['stok'] ?? ''));
    $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
    $link      = trim((string) ($_POST['gambar_link'] ?? ''));

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    }
    if ($nama === '' || mb_strlen($nama) > 150) {
        $errors[] = 'Isi nama produk, maksimal 150 huruf.';
    }
    if (!in_array($kat, $idKategori, true)) {
        $errors[] = 'Pilih kategori.';
    }
    if ($harga === '' || !ctype_digit($harga) || (int) $harga > 999999999) {
        $errors[] = 'Harga harus berupa angka tanpa titik atau koma, contoh: 65000.';
    }
    if ($stok === '' || !ctype_digit($stok) || (int) $stok > 1000000) {
        $errors[] = 'Stok harus berupa angka bulat, contoh: 25.';
    }
    if (mb_strlen($deskripsi) > 2000) {
        $errors[] = 'Deskripsi maksimal 2000 huruf.';
    }
    if ($link !== '' && (!preg_match('~^https?://~i', $link) || !filter_var($link, FILTER_VALIDATE_URL) || strlen($link) > 500)) {
        $errors[] = 'Link gambar harus diawali http:// atau https:// dan maksimal 500 karakter.';
    }

    // Foto yang diunggah (opsional)
    $unggah = null;
    $f = $_FILES['foto'] ?? null;
    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Foto gagal diunggah. Coba pilih file lain.';
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 2 MB.';
        } else {
            $info = @getimagesize($f['tmp_name']);
            $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!$info || !isset($ekstensi[$info['mime']])) {
                $errors[] = 'Foto harus berformat JPG, PNG, atau WebP.';
            } else {
                $unggah = [$f['tmp_name'], $ekstensi[$info['mime']]];
            }
        }
    }

    if (!$errors) {
        // Prioritas gambar: foto unggahan, lalu link, lalu gambar lama (kecuali dicentang hapus)
        $gambarBaru = $gambarLama !== '' ? $gambarLama : null;
        if (!empty($_POST['hapus_gambar'])) {
            $gambarBaru = null;
        }
        if ($link !== '') {
            $gambarBaru = $link;
        }
        if ($unggah) {
            $folder     = ROOT_PATH . '/assets/img/produk/';
            $namaBerkas = bin2hex(random_bytes(8)) . '.' . $unggah[1];
            if (!is_dir($folder) || !move_uploaded_file($unggah[0], $folder . $namaBerkas)) {
                $errors[] = 'Foto belum bisa disimpan. Pastikan folder assets/img/produk ada.';
            } else {
                $gambarBaru = $namaBerkas;
            }
        }
    }

    if (!$errors) {
        try {
            if ($produk) {
                $stmt = $pdo->prepare(
                    'UPDATE products SET category_id = ?, nama = ?, deskripsi = ?, harga = ?, stok = ?, gambar = ? WHERE id = ?'
                );
                $stmt->execute([$kat, $nama, $deskripsi !== '' ? $deskripsi : null, (int) $harga, (int) $stok, $gambarBaru, $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (category_id, nama, deskripsi, harga, stok, gambar) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$kat, $nama, $deskripsi !== '' ? $deskripsi : null, (int) $harga, (int) $stok, $gambarBaru]);
            }

            // Hapus file foto lama di server kalau sudah diganti
            if ($gambarLama !== '' && !$adaLink && $gambarLama !== $gambarBaru) {
                $berkas = ROOT_PATH . '/assets/img/produk/' . basename($gambarLama);
                if (is_file($berkas)) {
                    @unlink($berkas);
                }
            }

            flash_set($produk ? 'Produk diperbarui.' : 'Produk ditambahkan.', 'sukses');
            redirect('admin/produk/index.php');
        } catch (PDOException $ex) {
            $errors[] = 'Produk belum bisa disimpan. Coba lagi sebentar lagi.';
        }
    }
}

$judul = $produk ? 'Edit produk' : 'Tambah produk';
include __DIR__ . '/../../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1><?= e($judul) ?></h1>
    <?php $menu_admin = 'produk'; include __DIR__ . '/../../includes/admin_nav.php'; ?>

    <form class="form-kartu form-lebar" method="post" enctype="multipart/form-data" novalidate>
        <?php if ($errors): ?>
            <div class="pesan error" role="alert">
                <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <?= csrf_field() ?>

        <div class="kolom">
            <label for="nama">Nama produk</label>
            <input class="input" id="nama" name="nama" type="text" value="<?= e($nama) ?>" required>
        </div>

        <div class="kolom">
            <label for="category_id">Kategori</label>
            <select class="input" id="category_id" name="category_id" required>
                <option value="">Pilih kategori</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id'] ?>" <?= $kat === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="dua-input">
            <div class="kolom">
                <label for="harga">Harga (Rp)</label>
                <input class="input" id="harga" name="harga" type="text" inputmode="numeric" value="<?= e($harga) ?>" placeholder="65000" required>
            </div>
            <div class="kolom">
                <label for="stok">Stok</label>
                <input class="input" id="stok" name="stok" type="text" inputmode="numeric" value="<?= e($stok) ?>" placeholder="25" required>
            </div>
        </div>

        <div class="kolom">
            <label for="deskripsi">Deskripsi (boleh dikosongkan)</label>
            <textarea class="input" id="deskripsi" name="deskripsi" rows="4"><?= e($deskripsi) ?></textarea>
        </div>

        <fieldset class="opsi-bayar">
            <legend>Foto produk</legend>

            <?php if ($produk): ?>
                <div class="pratinjau">
                    <span class="tabel-foto"><img src="<?= e(gambar_produk($produk, 200)) ?>" alt="Foto produk saat ini" onerror="this.remove()"></span>
                    <small>Foto saat ini<?= $gambarLama === '' ? ' (belum ada, memakai ilustrasi cakar)' : '' ?></small>
                </div>
            <?php endif; ?>

            <div class="kolom">
                <label for="gambar_link">Link foto</label>
                <input class="input" id="gambar_link" name="gambar_link" type="url" value="<?= e($link) ?>" placeholder="https://contoh.com/foto.jpg">
                <small>Tempel link gambar langsung, tanpa perlu mengunggah file.</small>
            </div>

            <div class="kolom">
                <label for="foto">Atau unggah file</label>
                <input class="input" id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG, atau WebP, maksimal 2 MB. Kalau keduanya diisi, file unggahan yang dipakai.</small>
            </div>

            <?php if ($produk && $gambarLama !== ''): ?>
                <label class="centang">
                    <input type="checkbox" name="hapus_gambar" value="1">
                    Hapus foto (kembali memakai ilustrasi cakar)
                </label>
            <?php endif; ?>
        </fieldset>

        <div class="aksi-form">
            <button class="tombol" type="submit"><?= $produk ? 'Simpan perubahan' : 'Tambah produk' ?></button>
            <a class="tombol tombol-putih" href="<?= url('admin/produk/index.php') ?>">Batal</a>
        </div>
    </form>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>