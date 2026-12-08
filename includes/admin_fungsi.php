<?php
/** Fungsi bantu halaman admin: link filter dan navigasi halaman. */

// Menyusun link yang mempertahankan filter yang sedang aktif
function link_admin(string $jalur, array $ubah): string
{
    $param = array_merge($_GET, $ubah);
    foreach ($param as $k => $v) {
        if ($v === '' || $v === null || $v === 0 || $v === '0') {
            unset($param[$k]);
        }
    }
    $qs = http_build_query($param);
    return url($jalur) . ($qs !== '' ? '?' . $qs : '');
}

// Nomor halaman (tidak tampil kalau hanya ada satu halaman)
function nav_halaman(string $jalur, int $hal, int $jumlahHal): void
{
    if ($jumlahHal <= 1) {
        return;
    }
    ?>
    <nav class="halaman-daftar" aria-label="Halaman">
        <a class="hal <?= $hal <= 1 ? 'mati' : '' ?>" href="<?= e(link_admin($jalur, ['hal' => $hal - 1])) ?>">Sebelumnya</a>
        <?php for ($n = 1; $n <= $jumlahHal; $n++): ?>
            <a class="hal <?= $n === $hal ? 'aktif' : '' ?>" href="<?= e(link_admin($jalur, ['hal' => $n])) ?>"><?= $n ?></a>
        <?php endfor; ?>
        <a class="hal <?= $hal >= $jumlahHal ? 'mati' : '' ?>" href="<?= e(link_admin($jalur, ['hal' => $hal + 1])) ?>">Berikutnya</a>
    </nav>
    <?php
}