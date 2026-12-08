<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/belanja.php';
wajib_login();

$stmt = $pdo->prepare('SELECT nama, email, no_hp, alamat, role, created_at FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$akun = $stmt->fetch();

// Akun sudah tidak ada di database: keluarkan dari sesi
if (!$akun) {
    redirect('auth/logout.php');
}

$nama   = $akun['nama'];
$no_hp  = (string) $akun['no_hp'];
$alamat = (string) $akun['alamat'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim((string) ($_POST['nama'] ?? ''));
    $no_hp  = trim((string) ($_POST['no_hp'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    }
    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Isi nama lengkap, maksimal 100 huruf.';
    }
    if ($no_hp !== '' && !preg_match('/^[0-9+\s-]{9,20}$/', $no_hp)) {
        $errors[] = 'Nomor HP hanya boleh berisi angka, minimal 9 digit.';
    }
    if (mb_strlen($alamat) > 500) {
        $errors[] = 'Alamat maksimal 500 huruf.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('UPDATE users SET nama = ?, no_hp = ?, alamat = ? WHERE id = ?');
            $stmt->execute([
                $nama,
                $no_hp !== '' ? $no_hp : null,
                $alamat !== '' ? $alamat : null,
                $_SESSION['user_id'],
            ]);
            $_SESSION['nama'] = $nama; // supaya sapaan "Hai, ..." di navbar ikut berubah
            flash_set('Profil diperbarui.', 'sukses');
            redirect('akun/profil.php');
        } catch (PDOException $ex) {
            $errors[] = 'Profil belum bisa disimpan. Coba lagi sebentar lagi.';
        }
    }
}

$judul   = 'Profil saya';
$halaman = 'akun';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Akun saya</h1>
    <?php $tab_aktif = 'profil'; include __DIR__ . '/../includes/tab_akun.php'; ?>

    <div class="dua-kolom">
        <form class="form-kartu" method="post" novalidate>
            <?php if ($errors): ?>
                <div class="pesan error" role="alert">
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?= csrf_field() ?>

            <div class="kolom">
                <label for="nama">Nama lengkap</label>
                <input class="input" id="nama" name="nama" type="text" value="<?= e($nama) ?>" autocomplete="name" required>
            </div>

            <div class="kolom">
                <label for="email">Email</label>
                <input class="input" id="email" type="email" value="<?= e($akun['email']) ?>" disabled>
                <small>Email dipakai untuk masuk, jadi tidak bisa diubah.</small>
            </div>

            <div class="kolom">
                <label for="no_hp">Nomor HP (boleh dikosongkan)</label>
                <input class="input" id="no_hp" name="no_hp" type="tel" value="<?= e($no_hp) ?>" autocomplete="tel">
            </div>

            <div class="kolom">
                <label for="alamat">Alamat (boleh dikosongkan)</label>
                <textarea class="input" id="alamat" name="alamat" rows="4" maxlength="500" autocomplete="street-address"><?= e($alamat) ?></textarea>
                <small>Dipakai sebagai isian awal saat checkout.</small>
            </div>

            <button class="tombol" type="submit">Simpan perubahan</button>
        </form>

        <aside class="ringkasan">
            <h2>Ringkasan akun</h2>
            <dl>
                <div class="baris"><dt>Email</dt><dd><?= e($akun['email']) ?></dd></div>
                <div class="baris"><dt>Peran</dt><dd><?= $akun['role'] === 'admin' ? 'Admin' : 'Pelanggan' ?></dd></div>
                <div class="baris"><dt>Bergabung</dt><dd><?= e(tanggal_indo($akun['created_at'])) ?></dd></div>
            </dl>
            <a class="tombol tombol-putih tombol-kecil" href="<?= url('akun/password.php') ?>">Ganti password</a>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>