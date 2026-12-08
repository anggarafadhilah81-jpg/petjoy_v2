<?php
/** Tab untuk pindah antara riwayat pesanan produk dan riwayat booking. Butuh: $tab_aktif ('pesanan' atau 'booking'). */
$tab_aktif = $tab_aktif ?? 'pesanan';
?>
<nav class="tab-riwayat" aria-label="Jenis riwayat">
    <a class="tab <?= $tab_aktif === 'pesanan' ? 'aktif' : '' ?>" href="<?= url('pesanan/riwayat.php') ?>">Pesanan produk</a>
    <a class="tab <?= $tab_aktif === 'booking' ? 'aktif' : '' ?>" href="<?= url('booking/riwayat_booking.php') ?>">Booking grooming</a>
</nav>