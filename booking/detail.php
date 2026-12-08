<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
require_once __DIR__ . '/../includes/booking.php';
wajib_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT b.*, u.nama AS pemilik, u.no_hp
     FROM bookings b JOIN users u ON u.id = b.user_id
     WHERE b.id = ?'
);
$stmt->execute([$id]);
$b = $stmt->fetch();

$admin     = role_sekarang() === 'admin';
$punyaSaya = $b && (int) $b['user_id'] === (int) $_SESSION['user_id'];

// Pelanggan hanya boleh melihat booking miliknya sendiri; admin boleh semua
if (!$b || (!$punyaSaya && !$admin)) {
    http_response_code(404);
    $judul = 'Booking tidak ditemukan';
    include __DIR__ . '/../includes/header.php';
    ?>
    <main class="wadah halaman-isi">
        <div class="kosong">
            Booking tidak ditemukan.
            <a class="link-tebal" href="<?= url('booking/riwayat_booking.php') ?>">Kembali ke booking saya</a>.
        </div>
    </main>
    <?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$harga      = (float) $b['harga'];
$pakaiQris  = $b['metode_pembayaran'] === 'QRIS' && $harga > 0;
$lunas      = $b['status_bayar'] === 'lunas';
$masihAktif = !in_array($b['status'], ['dibatalkan', 'selesai'], true);
$bisaUnggah = $punyaSaya && $pakaiQris && !$lunas && $masihAktif;
$punyaBukti = !empty($b['bukti_bayar']);
$errors     = [];

$batasByte = batas_unggah_byte();
$batasTeks = format_ukuran($batasByte);

// Kalau file lebih besar dari post_max_size, PHP membuang seluruh kiriman formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $errors[] = 'Ukuran foto melebihi batas server (' . $batasTeks . ').';
}

// Unggah bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'unggah_bukti') {
    $f        = $_FILES['bukti'] ?? null;
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info     = null;

    if (!$bisaUnggah) {
        $errors[] = 'Bukti pembayaran tidak bisa diunggah untuk booking ini.';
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
                $pdo->prepare('UPDATE bookings SET bukti_bayar = ?, bukti_diunggah_pada = NOW() WHERE id = ?')
                    ->execute([$nama, $id]);

                // Hapus bukti lama yang diganti
                $lama = (string) ($b['bukti_bayar'] ?? '');
                if ($lama !== '' && is_file($folder . basename($lama))) {
                    @unlink($folder . basename($lama));
                }

                flash_set('Bukti pembayaran terkirim. Admin akan memeriksanya.', 'sukses');
                redirect('booking/detail.php?id=' . $id);
            } catch (PDOException $ex) {
                @unlink($folder . $nama);
                $errors[] = 'Data bukti belum bisa disimpan ke database. Pastikan kolom pembayaran sudah ditambahkan di tabel bookings.';
            }
        }
    }
}

[$teksBayar, $kelasBayar] = label_bayar($b);
$berkasQris = ROOT_PATH . '/assets/img/qris.jpg';

$judul   = 'Booking ' . $b['nama_hewan'];
$halaman = 'pesanan';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <a class="kembali" href="<?= url('booking/riwayat_booking.php') ?>">Kembali ke booking saya</a>
    <h1 class="judul-pesanan">
        <?= e($b['nama_hewan']) ?>
        <span class="status status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span>
    </h1>

    <div class="dua-kolom">
        <div class="daftar-item">
            <?php if ($harga > 0): ?>
            <section class="form-kartu">
                <h2>Pembayaran</h2>
                <p><span class="status <?= e($kelasBayar) ?>"><?= e($teksBayar) ?></span></p>

                <?php if ($pakaiQris): ?>
                    <?php if ($bisaUnggah): ?>
                        <p>Scan kode QRIS di bawah dan bayar <strong><?= rupiah($harga) ?></strong>, lalu unggah foto bukti pembayarannya.</p>
                        <?php if (is_file($berkasQris)): ?>
                            <div class="qris">
                                <img src="<?= url('assets/img/qris.jpg') ?>?v=<?= filemtime($berkasQris) ?>" alt="Kode QRIS untuk membayar booking">
                                <p class="tabel-sub">Nominal yang harus dibayar: <strong><?= rupiah($harga) ?></strong></p>
                            </div>
                        <?php else: ?>
                            <div class="pesan error">QRIS belum tersedia saat ini. Silakan hubungi toko.</div>
                        <?php endif; ?>
                    <?php elseif ($admin && !$lunas): ?>
                        <p>Pelanggan membayar dengan QRIS sebesar <strong><?= rupiah($harga) ?></strong>. Periksa buktinya, lalu tandai lunas di halaman Kelola booking.</p>
                    <?php endif; ?>

                    <?php if ($punyaBukti): ?>
                        <a class="bukti" href="<?= url('assets/img/bukti/' . rawurlencode($b['bukti_bbayar'] ?? $b['bukti_bayar'])) ?>" target="_blank" rel="noopener">
                            <img src="<?= url('assets/img/bukti/' . rawurlencode($b['bukti_bayar'])) ?>" alt="Bukti pembayaran booking <?= e($b['nama_hewan']) ?>">
                        </a>
                        <p class="tabel-sub">
                            Diunggah <?= e(tanggal_indo($b['bukti_diunggah_pada'])) ?><?= $lunas ? '.' : '. Menunggu diperiksa admin.' ?>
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
                                <label for="bukti"><?= $punyaBukti ? 'Ganti bukti pembayaran' : 'Foto bukti pembayaran' ?></label>
                                <input class="input" id="bukti" name="bukti" type="file" accept="image/jpeg,image/png,image/webp" required>
                                <small>JPG, PNG, atau WebP, maksimal <?= e($batasTeks) ?>.</small>
                            </div>
                            <button class="tombol" type="submit"><?= $punyaBukti ? 'Kirim ulang bukti' : 'Kirim bukti' ?></button>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <p>Bayar langsung di toko saat grooming sebesar <strong><?= rupiah($harga) ?></strong>. Admin menandai lunas setelah pembayaran diterima.</p>
                <?php endif; ?>
            </section>
            <?php else: ?>
                <div class="kosong">Booking ini tanpa biaya pembayaran online.</div>
            <?php endif; ?>
        </div>

        <aside class="ringkasan">
            <h2>Detail booking</h2>
            <dl>
                <?php if ($admin): ?>
                    <div class="baris"><dt>Pemilik</dt><dd><?= e($b['pemilik']) ?></dd></div>
                    <div class="baris"><dt>Nomor HP</dt><dd><?= e($b['no_hp'] ?? 'Belum diisi') ?></dd></div>
                <?php endif; ?>
                <div class="baris"><dt>Hewan</dt><dd><?= e($b['nama_hewan']) ?> (<?= e($b['jenis_hewan']) ?>)</dd></div>
                <div class="baris"><dt>Layanan</dt><dd><?= e($b['layanan']) ?></dd></div>
                <div class="baris"><dt>Jadwal</dt><dd><?= e(tanggal_pendek($b['tanggal'])) ?>, pukul <?= e(substr($b['jam'], 0, 5)) ?></dd></div>
                <?php if (!empty($b['catatan'])): ?>
                    <div class="baris"><dt>Catatan</dt><dd><?= nl2br(e($b['catatan'])) ?></dd></div>
                <?php endif; ?>
                <div class="baris"><dt>Pembayaran</dt><dd><?= e($b['metode_pembayaran']) ?></dd></div>
                <div class="baris total"><dt>Biaya</dt><dd><?= $harga > 0 ? rupiah($harga) : '-' ?></dd></div>
            </dl>

            <?php if ($admin): ?>
                <a class="tombol tombol-putih tombol-kecil" href="<?= url('admin/booking/index.php') ?>">Kelola booking</a>
            <?php endif; ?>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>