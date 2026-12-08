(function () {
    var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Menu di layar kecil
    var tombol = document.querySelector('.nav-toggle');
    var menu = document.getElementById('menu');
    if (tombol && menu) {
        tombol.addEventListener('click', function () {
            var buka = menu.classList.toggle('buka');
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
            tombol.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
        });
    }

    // Label produk "jatuh" saat masuk layar
    var item = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !kurangiGerak) {
        var pengamat = new IntersectionObserver(function (daftar, p) {
            daftar.forEach(function (d) {
                if (d.isIntersecting) {
                    d.target.classList.add('tampil');
                    p.unobserve(d.target);
                }
            });
        }, { threshold: 0.15 });
        item.forEach(function (el) { pengamat.observe(el); });
    } else {
        item.forEach(function (el) { el.classList.add('tampil'); });
    }

    // Toast hilang sendiri, atau saat diklik
    document.querySelectorAll('.toast').forEach(function (t) {
        setTimeout(function () { t.classList.add('pergi'); }, 4500);
        t.addEventListener('click', function () { t.classList.add('pergi'); });
    });

    // Tombol lihat/sembunyikan password
    document.querySelectorAll('[data-lihat]').forEach(function (b) {
        b.addEventListener('click', function () {
            var input = document.getElementById(b.dataset.lihat);
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            b.textContent = tampil ? 'Sembunyikan' : 'Lihat';
        });
    });
})();