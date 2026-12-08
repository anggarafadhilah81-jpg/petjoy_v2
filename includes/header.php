<?php
/**
 * Variabel opsional sebelum include:
 *   $judul      judul tab browser
 *   $halaman    penanda menu aktif ('beranda', 'produk', 'booking', 'pesanan', 'akun')
 *   $tanpa_nav  true = tanpa navbar dan footer (halaman login/daftar)
 *
 * Admin melihat menu dashboard (Ringkasan, Produk, Kategori, Pesanan, Booking).
 * Pengunjung dan pelanggan melihat menu toko.
 */
$judul       = $judul ?? 'PetJoy';
$halaman     = $halaman ?? '';
$flash       = flash_get();
$masuk       = sudah_login();
$adalahAdmin = $masuk && role_sekarang() === 'admin';
$jumlah      = jumlah_keranjang();
$jalurSkrip  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | PetJoy</title>
    <link rel="icon" type="image/svg+xml" href="<?= url('assets/img/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bagel+Fat+One&family=Hanken+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
    <?php foreach (['style', 'produk', 'belanja', 'booking', 'admin'] as $css): ?>
    <link rel="stylesheet" href="<?= url('assets/css/' . $css . '.css') ?>?v=<?= @filemtime(ROOT_PATH . '/assets/css/' . $css . '.css') ?>">
    <?php endforeach; ?>
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <symbol id="ikon-cakar" viewBox="0 0 24 24">
        <ellipse cx="12" cy="16.2" rx="6.2" ry="5"/>
        <ellipse cx="4.6" cy="11" rx="2.3" ry="3.1"/>
        <ellipse cx="9.2" cy="5.8" rx="2.4" ry="3.3"/>
        <ellipse cx="14.8" cy="5.8" rx="2.4" ry="3.3"/>
        <ellipse cx="19.4" cy="11" rx="2.3" ry="3.1"/>
    </symbol>
</svg>

<?php if (empty($tanpa_nav)): ?>
<header class="nav">
    <div class="wadah nav-isi">
        <a class="logo" href="<?= url('index.php') ?>" aria-label="PetJoy, ke beranda">
            <img class="logo-ikon" src="<?= url('assets/img/logo.svg') ?>" alt="" width="42" height="42">PetJoy
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu" aria-label="Buka menu">
            <span></span><span></span>
        </button>

        <nav id="menu" class="nav-menu" aria-label="Menu utama">
            <?php if ($adalahAdmin): ?>
                <?php
                // [teks menu, tujuan, pola alamat halaman yang membuat menu ini menyala]
                $navAdmin = [
                    ['Ringkasan', 'admin/index.php',          '~/admin/index\.php$~'],
                    ['Produk',    'admin/produk/index.php',   '~/admin/produk/~'],
                    ['Kategori',  'admin/kategori/index.php', '~/admin/kategori/~'],
                    ['Pesanan',   'admin/pesanan/index.php',  '~/admin/pesanan/|/pesanan/detail\.php$~'],
                    ['Booking',   'admin/booking/index.php',  '~/admin/booking/|/booking/detail\.php$~'],
                ];
                foreach ($navAdmin as [$navLabel, $navTujuan, $navPola]): ?>
                    <a href="<?= url($navTujuan) ?>" class="<?= preg_match($navPola, $jalurSkrip) ? 'aktif' : '' ?>"><?= e($navLabel) ?></a>
                <?php endforeach; ?>
            <?php else: ?>
                <a href="<?= url('index.php') ?>" class="<?= $halaman === 'beranda' ? 'aktif' : '' ?>">Beranda</a>
                <a href="<?= url('produk/katalog.php') ?>" class="<?= $halaman === 'produk' ? 'aktif' : '' ?>">Produk</a>
                <a href="<?= url('booking/form_booking.php') ?>" class="<?= $halaman === 'booking' ? 'aktif' : '' ?>">Booking grooming</a>
                <?php if ($masuk): ?>
                    <a href="<?= url('pesanan/riwayat.php') ?>" class="<?= $halaman === 'pesanan' ? 'aktif' : '' ?>">Riwayat saya</a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($masuk): ?>
                <a href="<?= url('akun/profil.php') ?>" class="menu-akun <?= $halaman === 'akun' ? 'aktif' : '' ?>">Profil saya</a>
            <?php endif; ?>
        </nav>

        <div class="nav-aksi">
            <?php if (!$adalahAdmin): ?>
            <a class="keranjang" href="<?= url('keranjang/keranjang.php') ?>" aria-label="Keranjang, <?= $jumlah ?> barang">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8h14l-1.2 11.2a1.5 1.5 0 0 1-1.5 1.3H7.7a1.5 1.5 0 0 1-1.5-1.3L5 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>
                <?php if ($jumlah > 0): ?><span class="badge"><?= $jumlah ?></span><?php endif; ?>
            </a>
            <?php endif; ?>

            <?php if ($masuk): ?>
                <a class="teks-user" href="<?= url('akun/profil.php') ?>" title="Profil saya">Hai, <?= e(strtok($_SESSION['nama'], ' ')) ?></a>
                <a class="tombol tombol-kecil tombol-putih" href="<?= url('auth/logout.php') ?>">Keluar</a>
            <?php else: ?>
                <a class="tombol tombol-kecil tombol-putih" href="<?= url('auth/login.php') ?>">Masuk</a>
                <a class="tombol tombol-kecil" href="<?= url('auth/register.php') ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php endif; ?>

<?php if ($flash): ?>
    <div class="toast <?= e($flash['tipe']) ?>" role="status"><?= e($flash['pesan']) ?></div>
<?php endif; ?>