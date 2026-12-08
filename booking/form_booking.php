<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/booking.php';
wajib_login();

$layananList = daftar_layanan();
$jamList     = daftar_jam();
$jenisList   = daftar_jenis_hewan();
$metodeList  = daftar_metode_booking();

$hariIni = date('Y-m-d');
$maksTgl = date('Y-m-d', strtotime('+' . HARI_MAKS_BOOKING . ' days'));

$nama_hewan = $jenis = $layanan = $tanggal = $jam = $catatan = '';
$metode = 'QRIS';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_hewan = trim((string) ($_POST['nama_hewan'] ?? ''));
    $jenis      = (string) ($_POST['jenis_hewan'] ?? '');
    $layanan    = (string) ($_POST['layanan'] ?? '');
    $tanggal    = (string) ($_POST['tanggal'] ?? '');
    $jam        = (string) ($_POST['jam'] ?? '');
    $catatan    = trim((string) ($_POST['catatan'] ?? ''));
    $metode     = (string) ($_POST['metode'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    }
    if ($nama_hewan === '' || mb_strlen($nama_hewan) > 100) {
        $errors[] = 'Isi nama hewan, maksimal 100 huruf.';
    }
    if (!in_array($jenis, $jenisList, true)) {
        $errors[] = 'Pilih jenis hewan.';
    }
    if (!isset($layananList[$layanan])) {
        $errors[] = 'Pilih layanan grooming.';
    }

    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal) {
        $errors[] = 'Pilih tanggal booking.';
    } elseif ($tanggal < $hariIni || $tanggal > $maksTgl) {
        $errors[] = 'Tanggal booking harus antara hari ini sampai ' . HARI_MAKS_BOOKING . ' hari ke depan.';
    }

    if (!in_array($jam, $jamList, true)) {
        $errors[] = 'Pilih jam booking.';
    } elseif ($tanggal === $hariIni && $jam <= date('H:i')) {
        $errors[] = 'Jam itu sudah lewat. Pilih jam yang lain.';
    }

    if (!in_array($metode, $metodeList, true)) {
        $errors[] = 'Pilih metode pembayaran.';
    }
    if (mb_strlen($catatan) > 500) {
        $errors[] = 'Catatan maksimal 500 huruf.';
    }

    // Cek apakah jam itu masih ada tempat
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tanggal = ? AND jam = ? AND status <> 'dibatalkan'");
        $stmt->execute([$tanggal, $jam]);
        if ((int) $stmt->fetchColumn() >= KAPASITAS_PER_JAM) {
            $errors[] = 'Jam itu sudah penuh. Pilih jam atau tanggal yang lain.';
        }
    }

    if (!$errors) {
        try {
            // Harga diambil dari daftar layanan di server, bukan dari kiriman formulir
            $harga = (int) $layananList[$layanan]['harga'];

            $stmt = $pdo->prepare(
                'INSERT INTO bookings (user_id, nama_hewan, jenis_hewan, layanan, tanggal, jam, catatan, status, harga, metode_pembayaran, status_bayar)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $_SESSION['user_id'],
                $nama_hewan,
                $jenis,
                $layanan,
                $tanggal,
                $jam . ':00',
                $catatan !== '' ? $catatan : null,
                'menunggu',
                $harga,
                $metode,
                'belum',
            ]);
            $idBaru = (int) $pdo->lastInsertId();

            if ($metode === 'QRIS' && $harga > 0) {
                flash_set('Booking terkirim. Lanjutkan pembayaran lewat QRIS.', 'sukses');
                redirect('booking/detail.php?id=' . $idBaru);
            }
            flash_set('Booking terkirim. Kami akan mengonfirmasi jadwalmu.', 'sukses');
            redirect('booking/riwayat_booking.php');
        } catch (PDOException $ex) {
            $errors[] = 'Booking belum bisa dibuat. Pastikan kolom pembayaran sudah ditambahkan di tabel bookings.';
        }
    }
}

$judul   = 'Booking grooming';
$halaman = 'booking';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Booking grooming</h1>

    <div class="dua-kolom">
        <form class="form-kartu" method="post" novalidate>
            <?php if ($errors): ?>
                <div class="pesan error" role="alert">
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?= csrf_field() ?>

            <div class="dua-input">
                <div class="kolom">
                    <label for="nama_hewan">Nama hewan</label>
                    <input class="input" id="nama_hewan" name="nama_hewan" type="text" value="<?= e($nama_hewan) ?>" required>
                </div>
                <div class="kolom">
                    <label for="jenis_hewan">Jenis hewan</label>
                    <select class="input" id="jenis_hewan" name="jenis_hewan" required>
                        <option value="">Pilih jenis</option>
                        <?php foreach ($jenisList as $j): ?>
                            <option value="<?= e($j) ?>" <?= $j === $jenis ? 'selected' : '' ?>><?= e($j) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <fieldset class="opsi-bayar">
                <legend>Layanan</legend>
                <?php foreach ($layananList as $nama => $data): ?>
                    <label class="opsi opsi-layanan">
                        <input type="radio" name="layanan" value="<?= e($nama) ?>" <?= $nama === $layanan ? 'checked' : '' ?>>
                        <span><strong><?= e($nama) ?></strong><small><?= e($data['ket']) ?></small></span>
                        <span class="harga-opsi"><?= rupiah($data['harga']) ?></span>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <div class="dua-input">
                <div class="kolom">
                    <label for="tanggal">Tanggal</label>
                    <input class="input" id="tanggal" name="tanggal" type="date" min="<?= $hariIni ?>" max="<?= $maksTgl ?>" value="<?= e($tanggal) ?>" required>
                </div>
                <div class="kolom">
                    <label for="jam">Jam</label>
                    <select class="input" id="jam" name="jam" required>
                        <option value="">Pilih jam</option>
                        <?php foreach ($jamList as $j): ?>
                            <option value="<?= e($j) ?>" <?= $j === $jam ? 'selected' : '' ?>><?= e($j) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="kolom">
                <label for="catatan">Catatan (boleh dikosongkan)</label>
                <textarea class="input" id="catatan" name="catatan" rows="3" maxlength="500"><?= e($catatan) ?></textarea>
                <small>Contoh: bulu kusut, takut suara pengering, atau alergi sampo tertentu.</small>
            </div>

            <fieldset class="opsi-bayar">
                <legend>Metode pembayaran</legend>
                <?php foreach ($metodeList as $m): ?>
                    <label class="opsi">
                        <input type="radio" name="metode" value="<?= e($m) ?>" <?= $m === $metode ? 'checked' : '' ?>>
                        <?= e($m) ?>
                    </label>
                <?php endforeach; ?>
                <small>QRIS: scan kode QRIS toko lalu unggah bukti pembayaran, admin yang memeriksa. Bayar di tempat: bayar langsung saat grooming.</small>
            </fieldset>

            <button class="tombol" type="submit">Kirim booking</button>
        </form>

        <aside class="ringkasan">
            <h2>Alur booking</h2>
            <ul class="alur">
                <li><span class="status status-menunggu">Menunggu</span>Booking masuk dan menunggu dicek admin.</li>
                <li><span class="status status-dikonfirmasi">Dikonfirmasi</span>Jadwal disetujui. Datang sesuai tanggal dan jam.</li>
                <li><span class="status status-selesai">Selesai</span>Grooming sudah dikerjakan.</li>
            </ul>
            <small>Setiap jam menerima maksimal <?= KAPASITAS_PER_JAM ?> booking.</small>
            <a class="tombol tombol-putih tombol-kecil" href="<?= url('booking/riwayat_booking.php') ?>">Lihat booking saya</a>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>