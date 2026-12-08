<?php
require_once __DIR__ . '/../includes/auth_check.php';
wajib_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lama = (string) ($_POST['lama'] ?? '');
    $baru = (string) ($_POST['baru'] ?? '');
    $konf = (string) ($_POST['konfirmasi'] ?? '');

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    }

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($lama, $hash)) {
        $errors[] = 'Password lama belum benar.';
    } elseif ($lama === $baru) {
        $errors[] = 'Password baru harus berbeda dari password lama.';
    }
    if (strlen($baru) < 8) {
        $errors[] = 'Password baru minimal 8 karakter.';
    }
    if ($baru !== $konf) {
        $errors[] = 'Konfirmasi password belum sama dengan password baru.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([password_hash($baru, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            session_regenerate_id(true);
            flash_set('Password berhasil diganti.', 'sukses');
            redirect('akun/password.php');
        } catch (PDOException $ex) {
            $errors[] = 'Password belum bisa diganti. Coba lagi sebentar lagi.';
        }
    }
}

$judul   = 'Ganti password';
$halaman = 'akun';
include __DIR__ . '/../includes/header.php';
?>
<main class="wadah halaman-isi">
    <h1>Akun saya</h1>
    <?php $tab_aktif = 'password'; include __DIR__ . '/../includes/tab_akun.php'; ?>

    <div class="dua-kolom">
        <form class="form-kartu" method="post" novalidate>
            <?php if ($errors): ?>
                <div class="pesan error" role="alert">
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?= csrf_field() ?>

            <div class="kolom">
                <label for="lama">Password lama</label>
                <div class="kolom-sandi">
                    <input class="input" id="lama" name="lama" type="password" autocomplete="current-password" required>
                    <button class="lihat" type="button" data-lihat="lama">Lihat</button>
                </div>
            </div>

            <div class="kolom">
                <label for="baru">Password baru</label>
                <div class="kolom-sandi">
                    <input class="input" id="baru" name="baru" type="password" autocomplete="new-password" required>
                    <button class="lihat" type="button" data-lihat="baru">Lihat</button>
                </div>
                <small>Minimal 8 karakter.</small>
            </div>

            <div class="kolom">
                <label for="konfirmasi">Ulangi password baru</label>
                <div class="kolom-sandi">
                    <input class="input" id="konfirmasi" name="konfirmasi" type="password" autocomplete="new-password" required>
                    <button class="lihat" type="button" data-lihat="konfirmasi">Lihat</button>
                </div>
            </div>

            <button class="tombol" type="submit">Ganti password</button>
        </form>

        <aside class="ringkasan">
            <h2>Password yang aman</h2>
            <p>Pakai minimal 8 karakter, campurkan huruf, angka, dan simbol.</p>
            <p>Jangan memakai password yang sama dengan akun lain, dan jangan membagikannya ke siapa pun.</p>
        </aside>
    </div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>