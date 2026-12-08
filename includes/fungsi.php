<?php
/** Fungsi bantu yang dipakai di banyak halaman. */

// Escape teks sebelum dicetak ke HTML (mencegah XSS)
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

// Membuat URL penuh dari jalur relatif, contoh: url('auth/login.php')
function url(string $jalur = ''): string
{
    return BASE_URL . '/' . ltrim($jalur, '/');
}

function redirect(string $jalur)
{
    header('Location: ' . url($jalur));
    exit;
}

// Pesan singkat yang tampil sekali (toast)
function flash_set(string $pesan, string $tipe = 'info'): void
{
    $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
}

function flash_get(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

// Perlindungan CSRF untuk form POST
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// Total item di keranjang (keranjang disimpan di session: [id_produk => jumlah])
function jumlah_keranjang(): int
{
    return (int) array_sum($_SESSION['keranjang'] ?? []);
}

/**
 * Gambar ilustrasi cakar yang dibuat langsung di kode (SVG),
 * jadi selalu tampil dan tidak butuh internet.
 * Warna bergantian mengikuti angka $kunci.
 */
function gambar_tema(string $kata, int $lebar, int $tinggi, int $kunci): string
{
    $warna = ['#FFC21A', '#2FCB9A', '#FF6A3D', '#9AD1FF'];
    $bg = $warna[$kunci % count($warna)];

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="xMidYMid slice">'
         . '<rect width="100" height="100" fill="' . $bg . '"/>'
         . '<circle cx="50" cy="50" r="34" fill="#fff" fill-opacity=".35"/>'
         . '<g fill="#16243D" transform="translate(50 52) scale(2.2) translate(-12 -12)">'
         . '<ellipse cx="12" cy="16.2" rx="6.2" ry="5"/>'
         . '<ellipse cx="4.6" cy="11" rx="2.3" ry="3.1"/>'
         . '<ellipse cx="9.2" cy="5.8" rx="2.4" ry="3.3"/>'
         . '<ellipse cx="14.8" cy="5.8" rx="2.4" ry="3.3"/>'
         . '<ellipse cx="19.4" cy="11" rx="2.3" ry="3.1"/>'
         . '</g></svg>';

    return 'data:image/svg+xml;charset=utf-8,' . rawurlencode($svg);
}

/**
 * Menentukan sumber foto produk, urutannya:
 * 1. kolom gambar berisi link (http/https)  -> dipakai langsung
 * 2. kolom gambar berisi nama file yang ada di assets/img/produk/
 * 3. kosong / tidak ditemukan               -> ilustrasi cakar otomatis
 */
function gambar_produk(array $p, int $ukuran = 600): string
{
    $g = trim((string) ($p['gambar'] ?? ''));

    if (preg_match('~^https?://~i', $g)) {
        return $g;
    }
    if ($g !== '' && is_file(ROOT_PATH . '/assets/img/produk/' . $g)) {
        return url('assets/img/produk/' . rawurlencode($g));
    }
    return gambar_tema('pet', $ukuran, $ukuran, (int) ($p['id'] ?? 1));
}