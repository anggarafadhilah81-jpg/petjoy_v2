<?php
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/belanja.php';
require_once __DIR__ . '/../../includes/admin_fungsi.php';
wajib_admin();

// Status sekarang => status yang boleh dipilih berikutnya
$alur = [
    'menunggu'   => ['dibayar', 'dibatalkan'],
    'dibayar'    => ['dikirim', 'dibatalkan'],
    'dikirim'    => ['selesai', 'dibatalkan'],
    'selesai'    => [],
    'dibatalkan' => [],
];

// Ubah status pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'status') {
    $id   = (int) ($_POST['id'] ?? 0);
    $baru = (string) ($_POST['status'] ?? '');

    if (!csrf_valid()) {
        flash_set('Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.', 'error');
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $lama = $stmt->fetchColumn();

            if ($lama === false) {
                throw new RuntimeException('Pesanan tidak ditemukan.');
            }

            if ($baru === $lama) {
                $pdo->rollBack();
                flash_set('Status tidak berubah.', 'info');
            } elseif (!in_array($baru, $alur[$lama] ?? [], true)) {
                throw new RuntimeException('Perubahan status itu tidak diizinkan.');
            } else {
                $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$baru, $id]);

                // Pesanan dibatalkan: kembalikan stok produknya
                if ($baru === 'dibatalkan') {
                    $pdo->prepare(
                        'UPDATE products p
                         JOIN order_items oi ON oi.product_id = p.id
                         SET p.stok = p.stok + oi.jumlah
                         WHERE oi.order_id = ?'
                    )->execute([$id]);
                }

                $pdo->commit();
                flash_set(
                    kode_pesanan($id) . ' sekarang berstatus ' . $baru . ($baru === 'dibatalkan' ? '. Stok produk dikembalikan.' : '.'),
                    'sukses'
                );
            }
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash_set($ex->getMessage(), 'error');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash_set('Status belum bisa diubah. Coba lagi sebentar lagi.', 'error');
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
    $where[] = 'o.status = ?';
    $param[] = $status;
}
if ($q !== '') {
    $cari    = '(o.nama_penerima LIKE ? OR u.nama LIKE ?';
    $param[] = '%' . $q . '%';
    $param[] = '%' . $q . '%';
    // Boleh mencari dengan kode, contoh: PJ-00012 atau 12
    if (preg_match('/^(?:PJ-)?0*(\d+)$/i', $q, $m)) {
        $cari   .= ' OR o.id = ?';
        $param[] = (int) $m[1];
    }
    $where[] = $cari . ')';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON u.id = o.user_id $sqlWhere");
$stmt->execute($param);
$total     = (int) $stmt->fetchColumn();
$jumlahHal = max(1, (int) ceil($total / $perHal));
$hal       = min($hal, $jumlahHal);
$offset    = ($hal - 1) * $perHal;

$stmt = $pdo->prepare(
    "SELECT o.id, o.nama_penerima, o.no_hp, o.metode_pembayaran, o.total, o.status, o.tanggal, o.bukti_bayar
     FROM orders o
     JOIN users u ON u.id = o.user_id
     $sqlWhere
     ORDER BY o.id DESC
     LIMIT $perHal OFFSET $offset"
);
$stmt->execute($param);
$pesanan = $stmt->fetchAll();

$jalur = 'admin/pesanan/index.php';
$judul = 'Kelola pesanan';
include __DIR__ . '/../../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Kelola pesanan</h1>
    <?php $menu_admin = 'pesanan'; include __DIR__ . '/../../includes/admin_nav.php'; ?>

    <div class="bar-alat">
        <form class="cari" method="get" role="search">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <label class="sr" for="q">Cari pesanan</label>
            <input class="input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau kode, contoh: PJ-00012">
            <button class="tombol tombol-putih" type="submit">Cari</button>
        </form>
    </div>

    <nav class="chip-daftar filter-status" aria-label="Filter status">
        <a class="chip <?= $status === '' ? 'aktif' : '' ?>" href="<?= e(link_admin($jalur, ['status' => null, 'hal' => null])) ?>">Semua</a>
        <?php foreach (array_keys($alur) as $s): ?>
            <a class="chip <?= $status === $s ? 'aktif' : '' ?>" href="<?= e(link_admin($jalur, ['status' => $s, 'hal' => null])) ?>"><?= e(ucfirst($s)) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$pesanan): ?>
        <div class="kosong">Tidak ada pesanan yang cocok.</div>
    <?php else: ?>
    <p class="hasil-info"><?= $total ?> pesanan ditemukan</p>
    <div class="tabel-bungkus">
        <table class="tabel lebar">
            <thead>
                <tr>
                    <th scope="col">Pesanan</th>
                    <th scope="col">Penerima</th>
                    <th scope="col">Total</th>
                    <th scope="col">Pembayaran</th>
                    <th scope="col">Bukti</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pesanan as $o): ?>
                <?php $boleh = $alur[$o['status']] ?? []; ?>
                <tr>
                    <td>
                        <p class="tabel-nama"><a href="<?= url('pesanan/detail.php?id=' . (int) $o['id']) ?>"><?= e(kode_pesanan($o['id'])) ?></a></p>
                        <p class="tabel-sub"><?= e(tanggal_indo($o['tanggal'])) ?></p>
                    </td>
                    <td>
                        <p class="tabel-nama"><?= e($o['nama_penerima']) ?></p>
                        <p class="tabel-sub"><?= e($o['no_hp']) ?></p>
                    </td>
                    <td class="no-wrap"><?= rupiah($o['total']) ?></td>
                    <td><?= e($o['metode_pembayaran']) ?></td>
                    <td>
                        <?php if (!empty($o['bukti_bayar'])): ?>
                            <a class="tabel-foto" href="<?= url('assets/img/bukti/' . rawurlencode($o['bukti_bayar'])) ?>" target="_blank" rel="noopener" title="Lihat bukti pembayaran">
                                <img src="<?= url('assets/img/bukti/' . rawurlencode($o['bukti_bayar'])) ?>" alt="Bukti pembayaran <?= e(kode_pesanan($o['id'])) ?>" loading="lazy">
                            </a>
                        <?php elseif ($o['metode_pembayaran'] === 'COD'): ?>
                            <span class="tabel-sub">COD</span>
                        <?php else: ?>
                            <span class="tabel-sub">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($boleh): ?>
                        <form class="form-status" method="post"
                              onsubmit="return this.elements.status.value !== 'dibatalkan' || confirm('Batalkan pesanan ini? Stok produk akan dikembalikan.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="status">
                            <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                            <label class="sr" for="st-<?= (int) $o['id'] ?>">Status <?= e(kode_pesanan($o['id'])) ?></label>
                            <select class="input" id="st-<?= (int) $o['id'] ?>" name="status">
                                <option value="<?= e($o['status']) ?>" selected><?= e(ucfirst($o['status'])) ?></option>
                                <?php foreach ($boleh as $s): ?>
                                    <option value="<?= e($s) ?>"><?= e(ucfirst($s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="tombol tombol-kecil tombol-putih" type="submit">Ubah</button>
                        </form>
                        <?php else: ?>
                            <span class="status status-<?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span>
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