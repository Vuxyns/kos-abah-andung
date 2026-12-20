<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;

$user = Auth::require('penghuni');
$idP = (int) $user['id_penghuni'];
$tagihan = DB::one("SELECT * FROM tagihan WHERE id_penghuni = ? AND status <> 'lunas' ORDER BY periode ASC LIMIT 1", [$idP])
    ?? DB::one('SELECT * FROM tagihan WHERE id_penghuni = ? ORDER BY periode DESC LIMIT 1', [$idP]);
$keluhan = DB::all('SELECT * FROM keluhan WHERE id_penghuni = ? ORDER BY tgl_lapor DESC LIMIT 2', [$idP]);

$judul = 'Beranda';
$area = 'penghuni';
require __DIR__ . '/../includes/header.php';
?>
<section class="greeting">
    <div>
        <h1>Halo, <?= e(explode(' ', $user['nama'])[0]) ?>!</h1>
        <p class="muted">Selamat datang kembali di Kos Abah Andung.</p>
    </div>
    <img src="<?= url('assets/img/greeting.jpeg') ?>" alt="" class="greeting-art">
</section>

<div class="grid grid-2">
    <section class="card kamar-ringkas">
        <?php if (!empty($user['foto'])): ?><img src="<?= url($user['foto']) ?>" alt="Kamar <?= e($user['nomor_kamar']) ?>"><?php endif; ?>
        <div>
            <div class="row-between">
                <h2>Kamar <?= e($user['nomor_kamar']) ?></h2><?= badge('aktif') ?>
            </div>
            <p class="muted">Tipe <?= e($user['tipe']) ?></p>
            <a class="link" href="kamar.php">Lihat detail kamar</a>
        </div>
    </section>
    <section class="card tagihan-ringkas">
        <?php if ($tagihan): ?>
            <div>
                <p class="muted">Tagihan <?= e(periode_label($tagihan['periode'])) ?></p>
                <p class="big"><?= rupiah($tagihan['total']) ?></p>
                <p class="small">Jatuh tempo: <?= tgl($tagihan['jatuh_tempo']) ?></p>
                <?= badge($tagihan['status']) ?><br>
                <a class="btn btn-primary btn-sm" href="tagihan.php">Lihat tagihan</a>
            </div>
            <img class="art" src="<?= url('assets/img/tagihan.png') ?>" alt="">
        <?php else: ?><p class="empty">Belum ada tagihan.</p><?php endif; ?>
    </section>
</div>

<div class="grid grid-4 mt quick">
    <a class="card" href="tagihan.php"><i data-lucide="file-text"></i><span>Tagihan &amp; Pembayaran</span></a>
    <a class="card" href="keluhan.php"><i data-lucide="message-square"></i><span>Buat Keluhan</span></a>
    <a class="card" href="kamar.php"><i data-lucide="home"></i><span>Info Kamar</span></a>
    <a class="card" href="https://wa.me/<?= e(KONTAK_WA) ?>" target="_blank" rel="noopener"><i data-lucide="phone"></i><span>Hubungi Kami</span></a>
</div>

<div class="grid grid-2 mt">
    <section class="card">
        <div class="card-title"><i data-lucide="megaphone"></i>
            <h2>Pengumuman</h2>
        </div>
        <p>Selamat datang di Kos Abah Andung! Jangan lupa menjaga kebersihan bersama ya.</p>
        <p class="muted small">Pembayaran sewa paling lambat tanggal 25 setiap bulan.</p>
    </section>
    <section class="card">
        <div class="row-between">
            <h2>Keluhan terbaru</h2><a class="link" href="keluhan.php">Lihat semua</a>
        </div>
        <?php if (!$keluhan): ?><p class="empty">Belum ada keluhan.</p><?php endif; ?>
        <ul class="items">
            <?php foreach ($keluhan as $k): ?>
                <li>
                    <span class="item-ico"><i data-lucide="<?= ikon_keluhan($k['kategori']) ?>"></i></span>
                    <div class="item-main"><strong><?= e($k['deskripsi']) ?></strong><small><?= e($k['kategori']) ?> &middot; <?= tgl($k['tgl_lapor']) ?></small></div>
                    <?= badge($k['status']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>