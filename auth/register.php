<?php
require_once __DIR__ . '/../includes/auth_check.php';

if (sudah_login()) {
    redirect('index.php');
}

$errors = [];
$nama = $email = $no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $konf  = $_POST['konfirmasi'] ?? '';

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    }
    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Isi nama lengkap, maksimal 100 huruf.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email belum benar. Contoh: nama@mail.com.';
    }
    if ($no_hp !== '' && !preg_match('/^[0-9+\s-]{9,20}$/', $no_hp)) {
        $errors[] = 'Nomor HP hanya boleh berisi angka, minimal 9 digit.';
    }
    if (strlen($pass) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($pass !== $konf) {
        $errors[] = 'Konfirmasi password belum sama dengan password.';
    }

    if (!$errors) {
        $cek = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $errors[] = 'Email ini sudah terdaftar. Silakan masuk.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (nama, email, password, no_hp, role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $nama,
                $email,
                password_hash($pass, PASSWORD_DEFAULT),
                $no_hp !== '' ? $no_hp : null,
                'pelanggan',
            ]);
            flash_set('Akun sudah dibuat. Silakan masuk.', 'sukses');
            redirect('auth/login.php');
        } catch (PDOException $ex) {
            // 23000 = email sudah dipakai (terdaftar di waktu yang sama)
            $errors[] = $ex->getCode() === '23000'
                ? 'Email ini sudah terdaftar. Silakan masuk.'
                : 'Akun belum bisa dibuat. Coba lagi sebentar lagi.';
        }
    }
}

$judul = 'Daftar';
$tanpa_nav = true;
include __DIR__ . '/../includes/header.php';
?>
<main class="auth">
    <aside class="auth-sisi">
        <a class="logo" href="<?= url('index.php') ?>" aria-label="PetJoy, ke beranda">
            <img class="logo-ikon" src="<?= url('assets/img/logo.svg') ?>" alt="" width="42" height="42">PetJoy
        </a>
        <div>
            <h1>Satu akun untuk belanja dan booking grooming.</h1>
            <p>Daftar sekali, lalu pesan kapan saja.</p>
        </div>
        <div class="auth-foto">
            <img src="<?= e(gambar_tema('cat', 600, 600, 47)) ?>" alt="" onerror="this.remove()">
        </div>
    </aside>

    <section class="auth-form">
        <form method="post" novalidate>
            <h2>Buat akun</h2>

            <?php if ($errors): ?>
                <div class="pesan error" role="alert">
                    <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?= csrf_field() ?>

            <div class="kolom">
                <label for="nama">Nama lengkap</label>
                <input class="input" id="nama" name="nama" type="text" value="<?= e($nama) ?>" autocomplete="name" required autofocus>
            </div>

            <div class="kolom">
                <label for="email">Email</label>
                <input class="input" id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" required>
            </div>

            <div class="kolom">
                <label for="no_hp">Nomor HP (boleh dikosongkan)</label>
                <input class="input" id="no_hp" name="no_hp" type="tel" value="<?= e($no_hp) ?>" autocomplete="tel">
            </div>

            <div class="kolom">
                <label for="password">Password</label>
                <div class="kolom-sandi">
                    <input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
                    <button class="lihat" type="button" data-lihat="password">Lihat</button>
                </div>
                <small>Minimal 8 karakter.</small>
            </div>

            <div class="kolom">
                <label for="konfirmasi">Ulangi password</label>
                <input class="input" id="konfirmasi" name="konfirmasi" type="password" autocomplete="new-password" required>
            </div>

            <button class="tombol" type="submit">Buat akun</button>

            <p class="alt">Sudah punya akun? <a href="<?= url('auth/login.php') ?>">Masuk</a></p>
        </form>
    </section>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>