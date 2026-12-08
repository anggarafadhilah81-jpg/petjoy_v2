<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/booking.php';
require_once __DIR__ . '/../../includes/admin_fungsi.php';
wajib_admin();

// Status sekarang => status yang boleh dipilih berikutnya
$alur = [
    'menunggu'     => ['dikonfirmasi', 'dibatalkan'],
    'dikonfirmasi' => ['selesai', 'dibatalkan'],
    'selesai'      => [],
    'dibatalkan'   => [],
];

// Ubah status booking, atau tandai lunas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['aksi'] ?? '', ['status', 'lunas'], true)) {
    $aksi = (string) $_POST['aksi'];
    $id   = (int) ($_POST['id'] ?? 0);

    if (!csrf_valid()) {
        flash_set('Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'error');

    } elseif ($aksi === 'lunas') {
        $stmt = $pdo->prepare("UPDATE bookings SET status_bayar = 'lunas' WHERE id = ? AND status_bayar = 'belum' AND status <> 'dibatalkan'");
        $stmt->execute([$id]);
        flash_set(
            $stmt->rowCount() > 0 ? 'Pembayaran booking ditandai lunas.' : 'Pembayaran booking ini tidak bisa diubah.',
            $stmt->rowCount() > 0 ? 'sukses' : 'error'
        );

    } else {
        $baru = (string) ($_POST['status'] ?? '');
        $stmt = $pdo->prepare('SELECT status FROM bookings WHERE id = ?');
        $stmt->execute([$id]);
        $lama = $stmt->fetchColumn();

        if ($lama === false) {
            flash_set('Booking tidak ditemukan.', 'error');
        } elseif ($baru === $lama) {
            flash_set('Status tidak berubah.', 'info');
        } elseif (!in_array($baru, $alur[$lama] ?? [], true)) {
            flash_set('Perubahan status itu tidak diizinkan.', 'error');
        } else {
            $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ? AND status = ?');
            $stmt->execute([$baru, $id, $lama]);
            if ($stmt->rowCount() > 0) {
                flash_set('Booking sekarang berstatus ' . $baru . '.', 'sukses');
            } else {
                flash_set('Status booking sudah berubah. Muat ulang halaman.', 'error');
            }
        }
    }
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

$status = (string) ($_GET['status'] ?? '');
if (!isset($alur[$status])) {
    $status = '';
}
$q      = trim((string) ($_GET['q'] ?? ''));
$hal    = max(1, (int) ($_GET['hal'] ?? 1));
$perHal = 15;

$where = [];
$param = [];
if ($status !== '') {
    $where[] = 'b.status = ?';
    $param[] = $status;
}
if ($q !== '') {
    $where[] = '(b.nama_hewan LIKE ? OR u.nama LIKE ?)';
    $param[] = '%' . $q . '%';
    $param[] = '%' . $q . '%';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN users u ON u.id = b.user_id $sqlWhere");
$stmt->execute($param);
$total     = (int) $stmt->fetchColumn();
$jumlahHal = max(1, (int) ceil($total / $perHal));
$hal       = min($hal, $jumlahHal);
$offset    = ($hal - 1) * $perHal;

$stmt = $pdo->prepare(
    "SELECT b.id, b.nama_hewan, b.jenis_hewan, b.layanan, b.tanggal, b.jam, b.catatan, b.status,
            b.harga, b.metode_pembayaran, b.status_bayar, b.bukti_bayar,
            u.nama AS pemilik, u.no_hp
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     $sqlWhere
     ORDER BY b.tanggal DESC, b.jam DESC, b.id DESC
     LIMIT $perHal OFFSET $offset"
);
$stmt->execute($param);
$booking = $stmt->fetchAll();

$jalur = 'admin/booking/index.php';
$judul = 'Kelola booking';
include __DIR__ . '/../../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Kelola booking</h1>
    <?php $menu_admin = 'booking'; include __DIR__ . '/../../includes/admin_nav.php'; ?>

    <div class="bar-alat">
        <form class="cari" method="get" role="search">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <label class="sr" for="q">Cari booking</label>
            <input class="input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama hewan atau pemilik">
            <button class="tombol tombol-putih" type="submit">Cari</button>
        </form>
    </div>

    <nav class="chip-daftar filter-status" aria-label="Filter status">
        <a class="chip <?= $status === '' ? 'aktif' : '' ?>" href="<?= e(link_admin($jalur, ['status' => null, 'hal' => null])) ?>">Semua</a>
        <?php foreach (array_keys($alur) as $s): ?>
            <a class="chip <?= $status === $s ? 'aktif' : '' ?>" href="<?= e(link_admin($jalur, ['status' => $s, 'hal' => null])) ?>"><?= e(ucfirst($s)) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$booking): ?>
        <div class="kosong">Tidak ada booking yang cocok.</div>
    <?php else: ?>
    <p class="hasil-info"><?= $total ?> booking ditemukan</p>
    <div class="tabel-bungkus">
        <table class="tabel lebar">
            <thead>
                <tr>
                    <th scope="col">Hewan</th>
                    <th scope="col">Layanan</th>
                    <th scope="col">Jadwal</th>
                    <th scope="col">Pemilik</th>
                    <th scope="col">Pembayaran</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($booking as $b): ?>
                <?php
                $boleh = $alur[$b['status']] ?? [];
                [$teksBayar, $kelasBayar] = label_bayar($b);
                ?>
                <tr>
                    <td>
                        <p class="tabel-nama"><a href="<?= url('booking/detail.php?id=' . (int) $b['id']) ?>"><?= e($b['nama_hewan']) ?></a></p>
                        <p class="tabel-sub"><?= e($b['jenis_hewan']) ?></p>
                        <?php if (!empty($b['catatan'])): ?>
                            <p class="tabel-sub">Catatan: <?= e($b['catatan']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td><?= e($b['layanan']) ?></td>
                    <td>
                        <p class="tabel-nama"><?= e(tanggal_pendek($b['tanggal'])) ?></p>
                        <p class="tabel-sub">Pukul <?= e(substr($b['jam'], 0, 5)) ?></p>
                    </td>
                    <td>
                        <p class="tabel-nama"><?= e($b['pemilik']) ?></p>
                        <p class="tabel-sub"><?= e($b['no_hp'] ?? 'Nomor HP belum diisi') ?></p>
                    </td>
                    <td>
                        <?php if ((float) $b['harga'] > 0): ?>
                        <div class="sel-bayar">
                            <p class="tabel-nama"><?= rupiah($b['harga']) ?></p>
                            <p class="tabel-sub"><?= e($b['metode_pembayaran']) ?></p>
                            <span class="status <?= e($kelasBayar) ?>"><?= e($teksBayar) ?></span>

                            <?php if (!empty($b['bukti_bayar'])): ?>
                                <a class="tabel-foto" href="<?= url('assets/img/bukti/' . rawurlencode($b['bukti_bayar'])) ?>" target="_blank" rel="noopener" title="Lihat bukti pembayaran">
                                    <img src="<?= url('assets/img/bukti/' . rawurlencode($b['bukti_bayar'])) ?>" alt="Bukti pembayaran booking <?= e($b['nama_hewan']) ?>" loading="lazy">
                                </a>
                            <?php endif; ?>

                            <?php if ($b['status_bayar'] !== 'lunas' && $b['status'] !== 'dibatalkan'): ?>
                            <form method="post" onsubmit="return confirm('Tandai pembayaran booking ini sebagai lunas?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="aksi" value="lunas">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button class="tombol tombol-kecil tombol-putih" type="submit">Tandai lunas</button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                            <span class="tabel-sub">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($boleh): ?>
                        <form class="form-status" method="post"
                              onsubmit="return this.elements.status.value !== 'dibatalkan' || confirm('Batalkan booking ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="status">
                            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                            <label class="sr" for="st-<?= (int) $b['id'] ?>">Status booking <?= e($b['nama_hewan']) ?></label>
                            <select class="input" id="st-<?= (int) $b['id'] ?>" name="status">
                                <option value="<?= e($b['status']) ?>" selected><?= e(ucfirst($b['status'])) ?></option>
                                <?php foreach ($boleh as $s): ?>
                                    <option value="<?= e($s) ?>"><?= e(ucfirst($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="tombol tombol-kecil tombol-putih" type="submit">Ubah</button>
                        </form>
                        <?php else: ?>
                            <span class="status status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php nav_halaman($jalur, $hal, $jumlahHal); ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/../../includes/footer.php'; ?>