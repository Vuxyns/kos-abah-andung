<?php
require __DIR__ . '/../config.php';

$user = App\Auth::require('penghuni');
$fasilitas = array_filter(array_map('trim', explode(',', (string) ($user['fasilitas'] ?? ''))));
$judul = 'Info Kamar';
$area = 'penghuni';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Info Kamar</h1>
    </div>
</div>
<section class="card kamar-detail">
    <div class="foto">
        <?php if (!empty($user['foto'])): ?><img src="<?= url($user['foto']) ?>" alt="Kamar <?= e($user['nomor_kamar']) ?>"><?php endif; ?>
        <div class="aturan">
            <h3>Aturan kamar</h3>
            <ul class="checks">
                <li><i data-lucide="check-circle-2"></i> Jaga kebersihan kamar</li>
                <li><i data-lucide="check-circle-2"></i> Tidak membawa hewan peliharaan</li>
                <li><i data-lucide="check-circle-2"></i> Patuhi jam malam (22.00)</li>
            </ul>
        </div>
    </div>
    <div>
        <h2>Kamar <?= e($user['nomor_kamar']) ?></h2>
        <p class="muted" style="margin:0">Tipe <?= e($user['tipe']) ?></p>
        <p class="price"><?= rupiah($user['harga_sewa']) ?> <small>/ bulan</small></p>
        <h3>Fasilitas</h3>
        <div class="fasilitas">
            <?php foreach ($fasilitas as $f): ?>
                <div><span class="item-ico"><i data-lucide="<?= ikon_fasilitas($f) ?>"></i></span><?= e($f) ?></div>
            <?php endforeach; ?>
        </div>
        <h3>Deskripsi</h3>
        <p class="muted small">Kamar nyaman dengan pencahayaan baik, cocok untuk pelajar maupun pekerja.</p>
        <p class="muted small">Tanggal masuk: <?= tgl($user['tgl_masuk']) ?></p>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>