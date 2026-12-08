<?php if (empty($tanpa_nav)): ?>
<footer class="footer">
    <div class="wadah footer-isi">
        <div>
            <a class="logo" href="<?= url('index.php') ?>" aria-label="PetJoy, ke beranda">
                <img class="logo-ikon" src="<?= url('assets/img/logo.svg') ?>" alt="" width="42" height="42">PetJoy
            </a>
            <p>Makanan, mainan, dan grooming untuk hewan kesayanganmu.</p>
        </div>
        <nav aria-label="Menu footer">
            <a href="<?= url('produk/katalog.php') ?>">Produk</a>
            <a href="<?= url('booking/form_booking.php') ?>">Booking grooming</a>
            <?php if (!sudah_login()): ?>
                <a href="<?= url('auth/login.php') ?>">Masuk</a>
            <?php endif; ?>
        </nav>
    </div>
    <div class="wadah footer-bawah">&copy; <?= date('Y') ?> PetJoy</div>
</footer>
<?php endif; ?>

<script src="<?= url('assets/js/script.js') ?>" defer></script>
</body>
</html>