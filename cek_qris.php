<?php
/** Pemeriksaan sementara gambar QRIS (khusus admin). HAPUS setelah selesai. */
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/belanja.php';
wajib_admin();

$folder = ROOT_PATH . '/assets/img/';
$hasil  = url_qris();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Diagnosa QRIS</title></head>
<body style="font-family: sans-serif; padding: 1.5rem; line-height: 1.5">
<h1>Diagnosa QRIS</h1>

<h2>1. Folder yang dibaca server</h2>
<p><code><?= e($folder) ?></code> : <?= is_dir($folder) ? 'ada' : '<strong>TIDAK ADA</strong>' ?></p>

<h2>2. Isi folder itu</h2>
<?php $daftar = is_dir($folder) ? array_values(array_diff(scandir($folder), ['.', '..'])) : []; ?>
<?php if (!$daftar): ?>
    <p>Kosong.</p>
<?php else: ?>
    <table border="1" cellpadding="6" cellspacing="0">
        <tr><th>Nama</th><th>Jenis</th><th>Ukuran</th><th>Terbaca sebagai gambar?</th></tr>
        <?php foreach ($daftar as $nama): ?>
            <?php
            $p      = $folder . $nama;
            $info   = is_file($p) ? @getimagesize($p) : false;
            $status = !is_file($p) ? '-' : ($info ? $info['mime'] . ', ' . $info[0] . 'x' . $info[1] : 'bukan gambar raster (SVG atau file rusak)');
            ?>
            <tr>
                <td><?= e($nama) ?></td>
                <td><?= is_dir($p) ? 'FOLDER' : 'file' ?></td>
                <td><?= is_file($p) ? e(number_format(filesize($p) / 1024, 1)) . ' KB' : '-' ?></td>
                <td><?= e($status) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<h2>3. Semua file berawalan "qris" di seluruh proyek</h2>
<?php
$ditemukan = [];
$iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT_PATH, FilesystemIterator::SKIP_DOTS));
foreach ($iter as $f) {
    if ($f->isFile() && stripos($f->getFilename(), 'qris') === 0) {
        $ditemukan[] = substr(str_replace('\\', '/', $f->getPathname()), strlen(ROOT_PATH) + 1);
    }
}
?>
<?php if (!$ditemukan): ?>
    <p><strong>Tidak ada satu pun.</strong> File QRIS belum ada di dalam folder proyek ini.</p>
<?php else: ?>
    <ul><?php foreach ($ditemukan as $d): ?><li><code><?= e($d) ?></code></li><?php endforeach; ?></ul>
    <p>Lokasi yang benar: <code>assets/img/nama-file</code></p>
<?php endif; ?>

<h2>4. Hasil fungsi url_qris()</h2>
<?php if ($hasil === null): ?>
    <p><strong>null</strong> (tidak menemukan gambar QRIS yang valid)</p>
<?php else: ?>
    <p><?= strpos($hasil, 'data:') === 0 ? 'Gambar disematkan langsung (' . strlen($hasil) . ' karakter).' : e($hasil) ?></p>
    <img src="<?= e($hasil) ?>" alt="GAGAL tampil" style="max-width:260px; border:1px solid #999">
<?php endif; ?>

<h2>5. Tes alamat web langsung</h2>
<p><code><?= e(url('assets/img/qris.jpg')) ?></code></p>
<img src="<?= e(url('assets/img/qris.jpg')) ?>" alt="GAGAL dimuat lewat alamat web" style="max-width:260px; border:1px solid #999">
</body>
</html>