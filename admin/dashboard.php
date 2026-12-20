<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;

$user = Auth::require('admin');
$kosong = (int) DB::value("SELECT COUNT(*) FROM kamar WHERE status='kosong'");
$terisi = (int) DB::value("SELECT COUNT(*) FROM kamar WHERE status='terisi'");
$belumLunas = DB::one("SELECT COUNT(*) n, COALESCE(SUM(total),0) s FROM tagihan WHERE status <> 'lunas'");
$keluhanAktif = (int) DB::value("SELECT COUNT(*) FROM keluhan WHERE status <> 'selesai'");
$menunggu = DB::all("SELECT t.id_tagihan, t.periode, t.total, u.nama, k.nomor_kamar
    FROM tagihan t JOIN penghuni p ON p.id_penghuni=t.id_penghuni JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar
    WHERE t.status='menunggu_verifikasi' ORDER BY t.id_tagihan DESC LIMIT 5");
$keluhan = DB::all("SELECT kl.*, u.nama, k.nomor_kamar FROM keluhan kl JOIN penghuni p ON p.id_penghuni=kl.id_penghuni
    JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar WHERE kl.status <> 'selesai' ORDER BY kl.tgl_lapor DESC LIMIT 5");

$totalKamar = $kosong + $terisi;
$okupansi = $totalKamar ? (int) round($terisi / $totalKamar * 100) : 0;
$masukBulanIni = App\Laporan::data(date('Y-m'))['total'];
$judul = 'Dashboard Admin';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Halo, <?= e(explode(' ', $user['nama'])[0]) ?>!</h1><p class="muted">Ringkasan kondisi Kos Abah Andung hari ini.</p></div></div>

<div class="grid grid-4">
    <div class="card stat"><i data-lucide="door-open"></i><div><span class="stat-n"><?= $kosong ?></span><span class="muted">Kamar kosong</span></div></div>
    <div class="card stat"><i data-lucide="bed-double"></i><div><span class="stat-n"><?= $terisi ?></span><span class="muted">Kamar terisi</span></div></div>
    <div class="card stat tone-warning"><i data-lucide="receipt"></i><div><span class="stat-n"><?= (int) $belumLunas['n'] ?></span><span class="muted">Tagihan belum lunas (<?= rupiah($belumLunas['s']) ?>)</span></div></div>
    <div class="card stat tone-info"><i data-lucide="message-square"></i><div><span class="stat-n"><?= $keluhanAktif ?></span><span class="muted">Keluhan aktif</span></div></div>
</div>

<div class="grid grid-2 mt">
    <section class="card">
        <h2>Okupansi kamar</h2>
        <div class="meter" role="img" aria-label="<?= $okupansi ?> persen kamar terisi"><span style="width:<?= $okupansi ?>%"></span></div>
        <p class="muted small" style="margin:0"><?= $terisi ?> dari <?= $totalKamar ?> kamar terisi (<?= $okupansi ?>%)</p>
    </section>
    <section class="card">
        <h2>Pembayaran masuk <?= e(periode_label(date('Y-m'))) ?></h2>
        <p class="big"><?= rupiah($masukBulanIni) ?></p>
        <a class="link" href="laporan.php">Lihat laporan</a>
    </section>
</div>

<div class="grid grid-2 mt">
    <section class="card">
        <div class="row-between"><h2>Menunggu verifikasi</h2><a class="link" href="tagihan.php?status=menunggu_verifikasi">Lihat semua</a></div>
        <?php if (!$menunggu): ?><p class="empty">Tidak ada bukti pembayaran yang menunggu.</p><?php endif; ?>
        <ul class="list">
            <?php foreach ($menunggu as $m): ?>
            <li><div><strong><?= e($m['nama']) ?></strong><small class="muted">Kamar <?= e($m['nomor_kamar']) ?> &middot; <?= e(periode_label($m['periode'])) ?></small></div><span><?= rupiah($m['total']) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="card">
        <div class="row-between"><h2>Keluhan terbaru</h2><a class="link" href="keluhan.php">Lihat semua</a></div>
        <?php if (!$keluhan): ?><p class="empty">Tidak ada keluhan aktif.</p><?php endif; ?>
        <ul class="list">
            <?php foreach ($keluhan as $k): ?>
            <li><div><strong><?= e($k['kategori']) ?>: <?= e(mb_strimwidth($k['deskripsi'], 0, 40, '...')) ?></strong><small class="muted"><?= e($k['nama']) ?> &middot; Kamar <?= e($k['nomor_kamar']) ?> &middot; <?= tgl($k['tgl_lapor'], true) ?></small></div><?= badge($k['status']) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
