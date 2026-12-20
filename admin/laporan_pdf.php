<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Laporan;
use App\Pdf;

Auth::require('admin');
$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$d = Laporan::data($bulan);

$css = 'body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#202820}h1{color:#294C38;font-size:18px;margin:0}h2{font-size:13px;margin:18px 0 6px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #E8E7DF;padding:5px 6px;text-align:left}th{background:#E8EDE3}';
ob_start(); ?>
<style><?= $css ?></style>
<h1>Kos Abah Andung</h1>
<p>Laporan Bulanan <?= e(periode_label($bulan)) ?> &middot; dicetak <?= tgl(date('Y-m-d')) ?></p>
<h2>Pembayaran masuk (total <?= rupiah($d['total']) ?>)</h2>
<table><tr><th>Tanggal</th><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Metode</th><th>Nominal</th></tr>
<?php foreach ($d['bayar'] as $b): ?><tr><td><?= tgl($b['tgl_bayar'], true) ?></td><td><?= e($b['nama']) ?></td><td><?= e($b['nomor_kamar']) ?></td><td><?= e(periode_label($b['periode'])) ?></td><td><?= e(ucfirst($b['metode'])) ?></td><td><?= rupiah($b['nominal']) ?></td></tr><?php endforeach; ?>
<?php if (!$d['bayar']): ?><tr><td colspan="6">Belum ada pembayaran.</td></tr><?php endif; ?></table>
<h2>Penghuni menunggak</h2>
<table><tr><th>Penghuni</th><th>Kamar</th><th>Periode</th><th>Jatuh tempo</th><th>Total</th><th>Status</th></tr>
<?php foreach ($d['tunggak'] as $t): ?><tr><td><?= e($t['nama']) ?></td><td><?= e($t['nomor_kamar']) ?></td><td><?= e(periode_label($t['periode'])) ?></td><td><?= tgl($t['jatuh_tempo'], true) ?></td><td><?= rupiah($t['total']) ?></td><td><?= e(str_replace('_', ' ', $t['status'])) ?></td></tr><?php endforeach; ?>
<?php if (!$d['tunggak']): ?><tr><td colspan="6">Tidak ada tunggakan.</td></tr><?php endif; ?></table>
<?php Pdf::render(ob_get_clean(), "laporan-$bulan.pdf");
