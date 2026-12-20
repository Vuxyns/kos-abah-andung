<?php
require __DIR__ . '/config.php';

use App\Database;

$kamar = Database::all("SELECT * FROM kamar WHERE status = 'kosong' ORDER BY nomor_kamar");
$tipe = array_values(array_unique(array_column($kamar, 'tipe')));
$judul = 'Hunian Nyaman untuk Masa Depanmu';
$area = 'publik';
$lebar = true;
$footerLengkap = true;
require __DIR__ . '/includes/header.php';
?>
<section class="hero" id="beranda">
    <div class="container">
        <div class="hero-text">
            <p class="hero-brand">Kos Abah Andung</p>
            <h1>Hunian Nyaman untuk Masa Depanmu</h1>
            <p class="lead">Fasilitas lengkap, lokasi strategis, dan lingkungan yang asri.</p>
            <a class="btn btn-primary" href="#kamar">Lihat Kamar</a>
        </div>
    </div>
</section>

<div class="container">
    <section class="features" id="fasilitas" aria-label="Keunggulan">
        <div><i data-lucide="bed-double"></i><span>Kamar Nyaman</span></div>
        <div><i data-lucide="wifi"></i><span>WiFi Gratis</span></div>
        <div><i data-lucide="shield-check"></i><span>Keamanan 24 Jam</span></div>
        <div><i data-lucide="map-pin"></i><span>Lokasi Strategis</span></div>
    </section>

    <section class="section" id="kamar">
        <div class="section-head">
            <div>
                <h2>Pilih Kamar Terbaik</h2>
                <p class="muted">Temukan kamar yang sesuai dengan kebutuhanmu.</p>
            </div>
            <?php if (count($tipe) > 1): ?>
                <div class="chips" id="filter-tipe">
                    <button class="chip active" data-tipe="semua">Semua</button>
                    <?php foreach ($tipe as $t): ?><button class="chip" data-tipe="<?= e($t) ?>"><?= e($t) ?></button><?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!$kamar): ?>
            <div class="card empty">Saat ini semua kamar terisi. Hubungi kami untuk masuk daftar tunggu.</div>
        <?php endif; ?>
        <div class="grid grid-3" id="daftar-kamar">
            <?php foreach ($kamar as $k): ?>
                <article class="card room-card" data-tipe="<?= e($k['tipe']) ?>">
                    <img src="<?= url($k['foto']) ?>" alt="Kamar <?= e($k['nomor_kamar']) ?>" loading="lazy">
                    <div class="room-body">
                        <div class="row-between">
                            <h3>Kamar <?= e($k['nomor_kamar']) ?></h3>
                            <?= badge('tersedia') ?>
                        </div>
                        <p class="muted small">Tipe <?= e($k['tipe']) ?></p>
                        <p class="price"><?= rupiah($k['harga_sewa']) ?> <small>/ bulan</small></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="cta" id="kontak">
        <img class="cta-art" src="<?= url('assets/img/cta-house.svg') ?>" alt="">
        <div>
            <h2>Masih ada pertanyaan?</h2>
            <p>Hubungi pemilik kos untuk melihat kamar langsung atau menanyakan ketersediaan.</p>
            <p class="cta-info"><i data-lucide="map-pin"></i> Jl. Ketintang Barat No. 27, Surabaya</p>
            <p class="cta-info"><i data-lucide="phone"></i> 0812-3456-7000 (Abah Andung)</p>
        </div>
        <a class="btn btn-cream" href="https://wa.me/6289666534469" target="_blank" rel="noopener">Hubungi Kami</a>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>