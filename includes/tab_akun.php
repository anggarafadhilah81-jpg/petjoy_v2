<?php
/** Tab halaman akun. Butuh: $tab_aktif ('profil' atau 'password'). */
$tab_aktif = $tab_aktif ?? 'profil';
?>
<nav class="tab-riwayat" aria-label="Pengaturan akun">
    <a class="tab <?= $tab_aktif === 'profil' ? 'aktif' : '' ?>" href="<?= url('akun/profil.php') ?>">Profil</a>
    <a class="tab <?= $tab_aktif === 'password' ? 'aktif' : '' ?>" href="<?= url('akun/password.php') ?>">Ganti password</a>
</nav>