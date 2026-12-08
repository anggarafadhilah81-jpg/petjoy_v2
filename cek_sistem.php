<?php
/**
 * Halaman pemeriksaan sementara (khusus admin).
 * HAPUS file ini setelah masalah pembayaran selesai.
 */
require_once __DIR__ . '/includes/auth_check.php';
wajib_admin();

function lencana(bool $ok, string $ya = 'Ada', string $tidak = 'Tidak ada'): string
{
    return '<span class="status ' . ($ok ? 'status-selesai' : 'status-dikirim') . '">' . e($ok ? $ya : $tidak) . '</span>';
}

// 1. File yang dibutuhkan fitur pembayaran
$daftarFile = [
    'config/midtrans.php',
    'includes/belanja.php',
    'includes/midtrans.php',
    'keranjang/checkout.php',
    'pesanan/detail.php',
    'pesanan/bayar.php',
    'pesanan/cek_bayar.php',
    'pembayaran/notifikasi.php',
];
$cekFile = [];
foreach ($daftarFile as $f) {
    $cekFile[] = [$f, is_file(ROOT_PATH . '/' . $f)];
}

// 2. Isi folder pesanan, dengan nama file persis seperti di komputer
$isiPesanan = null;
if (is_dir(ROOT_PATH . '/pesanan')) {
    $isiPesanan = array_values(array_diff(scandir(ROOT_PATH . '/pesanan'), ['.', '..']));
}

// 3. Kolom baru di tabel orders
$kolomAda   = array_column($pdo->query('SHOW COLUMNS FROM orders')->fetchAll(), 'Field');
$kolomPerlu = ['kode_bayar', 'snap_token', 'jenis_bayar', 'dibayar_pada'];

// 4. Midtrans
$mt = ['file' => false, 'kunci' => false, 'curl' => function_exists('curl_init'), 'http' => null, 'galat' => '', 'kode' => ''];
if (is_file(ROOT_PATH . '/includes/midtrans.php') && is_file(ROOT_PATH . '/config/midtrans.php')) {
    require_once ROOT_PATH . '/includes/midtrans.php';
    $mt['file']  = true;
    $mt['kunci'] = midtrans_siap();
    if ($mt['kunci'] && $mt['curl']) {
        // Transaksi palsu: 404 berarti koneksi dan kunci benar
        $r = midtrans_cek_status('TES-KONEKSI-0');
        $mt['http']  = $r['kode_http'];
        $mt['galat'] = $r['galat'];
        $mt['kode']  = (string) ($r['data']['status_code'] ?? '');
    }
}

$judul = 'Pemeriksaan sistem';
include __DIR__ . '/includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Pemeriksaan sistem</h1>

    <section class="panel">
        <div class="panel-kepala"><h2>Lokasi</h2></div>
        <ul class="daftar-ringkas">
            <li><strong>Folder proyek yang dibaca server (ROOT_PATH)</strong><small><?= e(ROOT_PATH) ?></small></li>
            <li><strong>Alamat dasar (BASE_URL)</strong><small><?= e(BASE_URL === '' ? '(kosong, proyek ada di akar situs)' : BASE_URL) ?></small></li>
            <li><strong>Versi PHP</strong><small><?= e(PHP_VERSION) ?></small></li>
        </ul>
    </section>

    <section class="panel" style="margin-top:2rem">
        <div class="panel-kepala"><h2>File pembayaran</h2></div>
        <div class="tabel-bungkus">
            <table class="tabel sempit">
                <thead><tr><th scope="col">File</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    <?php foreach ($cekFile as [$f, $ada]): ?>
                        <tr><td><?= e($f) ?></td><td><?= lencana($ada) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="tabel-sub" style="margin-top:1rem">Isi folder <strong>pesanan</strong> saat ini:</p>
        <p><?= $isiPesanan === null ? 'Folder pesanan tidak ditemukan.' : e(implode(', ', $isiPesanan) ?: '(kosong)') ?></p>
    </section>

    <section class="panel" style="margin-top:2rem">
        <div class="panel-kepala"><h2>Database</h2></div>
        <div class="tabel-bungkus">
            <table class="tabel sempit">
                <thead><tr><th scope="col">Kolom tabel orders</th><th scope="col">Status</th></tr></thead>
                <tbody>
                    <?php foreach ($kolomPerlu as $k): ?>
                        <tr><td><?= e($k) ?></td><td><?= lencana(in_array($k, $kolomAda, true)) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" style="margin-top:2rem">
        <div class="panel-kepala"><h2>Midtrans</h2></div>
        <div class="tabel-bungkus">
            <table class="tabel sempit">
                <tbody>
                    <tr><td>File includes/midtrans.php dan config/midtrans.php</td><td><?= lencana($mt['file']) ?></td></tr>
                    <tr><td>Ekstensi cURL aktif</td><td><?= lencana($mt['curl'], 'Aktif', 'Tidak aktif') ?></td></tr>
                    <tr><td>Kunci API sudah diisi</td><td><?= lencana($mt['kunci'], 'Sudah', 'Belum') ?></td></tr>
                    <tr>
                        <td>Tes sambungan ke Midtrans</td>
                        <td>
                            <?php if ($mt['http'] === null): ?>
                                Belum dites
                            <?php elseif ($mt['galat'] !== ''): ?>
                                <?= lencana(false, '', 'Gagal tersambung') ?> <small><?= e($mt['galat']) ?></small>
                            <?php elseif ($mt['http'] === 401 || $mt['kode'] === '401'): ?>
                                <?= lencana(false, '', 'Kunci ditolak (Server Key salah)') ?>
                            <?php elseif ($mt['http'] === 404 || $mt['kode'] === '404'): ?>
                                <?= lencana(true, 'Tersambung dan kunci diterima') ?>
                            <?php else: ?>
                                Hasil tak terduga (HTTP <?= (int) $mt['http'] ?>, kode <?= e($mt['kode']) ?>)
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>