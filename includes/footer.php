</main>
<?php if (!empty($footerLengkap)): ?>
    <footer class="footer footer-lengkap">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a class="brand" href="<?= url('') ?>"><img src="<?= url('assets/img/logo.png') ?>" alt="" width="36" height="36"><span>Kos<br>Abah Andung</span></a>
                <p class="small">Nyaman, Aman, Terpercaya.</p>
            </div>
            <div>
                <h4>Navigasi</h4>
                <a href="<?= url('#beranda') ?>">Beranda</a><a href="<?= url('#kamar') ?>">Kamar</a><a href="<?= url('#kontak') ?>">Kontak</a>
            </div>
            <div>
                <h4>Layanan</h4>
                <a href="<?= url('penghuni/tagihan.php') ?>">Tagihan</a><a href="<?= url('penghuni/keluhan.php') ?>">Keluhan</a><a href="<?= url('penghuni/profil.php') ?>">Profil</a>
            </div>
            <div>
                <h4>Ikuti Kami</h4>
                <div class="social">
                    <a href="https://www.instagram.com/" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://www.tiktok.com/" target="_blank" rel="noopener" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                    <a href="https://wa.me/<?= e(KONTAK_WA) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>
        </div>
        <div class="container footer-copy">&copy; <?= date('Y') ?> Kos Abah Andung. Seluruh hak cipta dilindungi.</div>
    </footer>
<?php endif; ?>
<script src="https://unpkg.com/lucide@0.383.0/dist/umd/lucide.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>

</html>