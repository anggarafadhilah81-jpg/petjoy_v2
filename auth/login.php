<?php
require_once __DIR__ . '/../includes/auth_check.php';

if (sudah_login()) {
    redirect(role_sekarang() === 'admin' ? 'admin/index.php' : 'index.php');
}

// Alamat tujuan setelah login (hanya boleh jalur di website ini)
$balik = $_GET['balik'] ?? $_POST['balik'] ?? '';
if (!preg_match('~^/(?!/)~', $balik) || strpos($balik, '\\') !== false) {
    $balik = '';
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_valid()) {
        $error = 'Sesi formulir sudah berakhir. Muat ulang halaman, lalu coba lagi.';
    } elseif ($email === '' || $password === '') {
        $error = 'Isi email dan password dulu.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nama, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            flash_set('Halo, ' . strtok($user['nama'], ' ') . '. Selamat datang kembali.', 'sukses');

            if ($balik !== '') {
                header('Location: ' . $balik);
                exit;
            }
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        }
        $error = 'Email atau password salah. Periksa lagi, lalu coba masuk.';
    }
}

$judul = 'Masuk';
$tanpa_nav = true;
include __DIR__ . '/../includes/header.php';
?>
<main class="auth">
    <aside class="auth-sisi">
        <a class="logo" href="<?= url('index.php') ?>" aria-label="PetJoy, ke beranda">
            <img class="logo-ikon" src="<?= url('assets/img/logo.svg') ?>" alt="" width="42" height="42">PetJoy
        </a>
        <div>
            <h1>Masuk dan lanjut belanja.</h1>
            <p>Pantau pesanan dan atur jadwal grooming dari satu akun.</p>
        </div>
        <div class="auth-foto">
            <img src="assets/img/dashboard.jpg" alt="" onerror="this.remove()">
        </div>
    </aside>

    <section class="auth-form">
        <form method="post" novalidate>
            <h2>Masuk ke akun</h2>

            <?php if ($error): ?>
                <p class="pesan error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <?= csrf_field() ?>
            <input type="hidden" name="balik" value="<?= e($balik) ?>">

            <div class="kolom">
                <label for="email">Email</label>
                <input class="input" id="email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
            </div>

            <div class="kolom">
                <label for="password">Password</label>
                <div class="kolom-sandi">
                    <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
                    <button class="lihat" type="button" data-lihat="password">Lihat</button>
                </div>
            </div>

            <button class="tombol" type="submit">Masuk</button>

            <p class="alt">Belum punya akun? <a href="<?= url('auth/register.php') ?>">Daftar</a></p>
            <p class="alt"><a href="<?= url('index.php') ?>">Kembali ke beranda</a></p>
        </form>
    </section>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>