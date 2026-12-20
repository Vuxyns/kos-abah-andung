<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Laporan;

Auth::require('admin');
$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$data = Laporan::data($bulan);

$judul = 'Laporan';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Laporan Bulanan</h1>
        <p class="muted">Pembayaran masuk dan penghuni yang menunggak.</p>
    </div>
    <a class="btn btn-primary" href="laporan_pdf.php?bulan=<?= e($bulan) ?>" target="_blank"><i data-lucide="file-down"></i> Ekspor PDF</a>
</div>
<form class="filters card" method="get"><input type="month" name="bulan" value="<?= e($bulan) ?>" aria-label="Bulan"><button class="btn btn-soft">Tampilkan</button></form>

<div class="grid grid-2">
    <div class="card stat"><i data-lucide="wallet"></i>
        <div><span class="stat-n"><?= rupiah($data['total']) ?></span><span class="muted">Pembayaran masuk <?= e(periode_label($bulan)) ?></span></div>
    </div>
    <div class="card stat tone-warning"><i data-lucide="alert-triangle"></i>
        <div><span class="stat-n"><?= count($data['tunggak']) ?></span><span class="muted">Tagihan menunggak</span></div>
    </div>
</div>

<section class="card table-wrap mt">
    <h2>Pembayaran <?= e(periode_label($bulan)) ?></h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Penghuni</th>
                <th>Kamar</th>
                <th>Periode tagihan</th>
                <th>Metode</th>
                <th>Nominal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['bayar'] as $b): ?><tr>
                    <td><?= tgl($b['tgl_bayar'], true) ?></td>
                    <td><?= e($b['nama']) ?></td>
                    <td><?= e($b['nomor_kamar']) ?></td>
                    <td><?= e(periode_label($b['periode'])) ?></td>
                    <td><?= e(ucfirst($b['metode'])) ?></td>
                    <td><?= rupiah($b['nominal']) ?></td>
                </tr><?php endforeach; ?>
            <?php if (!$data['bayar']): ?><tr>
                    <td colspan="6" class="empty">Belum ada pembayaran pada bulan ini.</td>
                </tr><?php endif; ?>
        </tbody>
    </table>
</section>

<section class="card table-wrap mt">
    <h2>Penghuni menunggak</h2>
    <table>
        <thead>
            <tr>
                <th>Penghuni</th>
                <th>Kamar</th>
                <th>Periode</th>
                <th>Jatuh tempo</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['tunggak'] as $t): ?><tr>
                    <td><?= e($t['nama']) ?></td>
                    <td><?= e($t['nomor_kamar']) ?></td>
                    <td><?= e(periode_label($t['periode'])) ?></td>
                    <td><?= tgl($t['jatuh_tempo'], true) ?></td>
                    <td><?= rupiah($t['total']) ?></td>
                    <td><?= badge($t['status']) ?></td>
                </tr><?php endforeach; ?>
            <?php if (!$data['tunggak']): ?><tr>
                    <td colspan="6" class="empty">Tidak ada tunggakan.</td>
                </tr><?php endif; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>