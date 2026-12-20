<?php

/** Template kuitansi PDF (dipakai admin/kuitansi.php & penghuni/kuitansi.php). Variabel: $t */

use App\Database as DB;
use App\Pdf;

$items = DB::all('SELECT * FROM tagihan_item WHERE id_tagihan = ?', [$t['id_tagihan']]);
$bayar = DB::one("SELECT * FROM pembayaran WHERE id_tagihan = ? AND status_verifikasi='valid' ORDER BY id_pembayaran DESC LIMIT 1", [$t['id_tagihan']]);
$no = 'KW-' . str_replace('-', '', $t['periode']) . '-' . str_pad((string) $t['id_tagihan'], 4, '0', STR_PAD_LEFT);

ob_start(); ?>
<style>
  body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 12px;
    color: #202820
  }

  h1 {
    color: #294C38;
    font-size: 20px;
    margin: 0
  }

  table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px
  }

  td,
  th {
    border-bottom: 1px solid #E8E7DF;
    padding: 7px 4px;
    text-align: left
  }

  .r {
    text-align: right
  }

  .box {
    border: 1px solid #294C38;
    padding: 14px;
    margin-bottom: 12px
  }
</style>
<div class="box">
  <h1>Kos <?= e(KONTAK_NAMA) ?></h1>
  <div><?= e(KONTAK_ALAMAT) ?> &middot; <?= e(KONTAK_TELEPON) ?></div>
</div>
<h2>KUITANSI PEMBAYARAN</h2>
<table>
  <tr>
    <td width="30%">No. kuitansi</td>
    <td><?= e($no) ?></td>
  </tr>
  <tr>
    <td>Telah diterima dari</td>
    <td><?= e($t['nama']) ?></td>
  </tr>
  <tr>
    <td>Kamar</td>
    <td><?= e($t['nomor_kamar']) ?> (<?= e($t['tipe']) ?>)</td>
  </tr>
  <tr>
    <td>Periode</td>
    <td><?= e(periode_label($t['periode'])) ?></td>
  </tr>
  <tr>
    <td>Tanggal bayar</td>
    <td><?= tgl($bayar['tgl_bayar'] ?? null) ?> (<?= e(ucfirst($bayar['metode'] ?? '-')) ?>)</td>
  </tr>
</table>
<table>
  <tr>
    <th>Rincian</th>
    <th class="r">Nominal</th>
  </tr>
  <?php foreach ($items as $i): ?><tr>
      <td><?= e($i['keterangan']) ?></td>
      <td class="r"><?= rupiah($i['nominal']) ?></td>
    </tr><?php endforeach; ?>
  <tr>
    <th>Total dibayar</th>
    <th class="r"><?= rupiah($t['total']) ?></th>
  </tr>
</table>
<p style="margin-top:40px">Surabaya, <?= tgl(date('Y-m-d')) ?><br><br><br><br><?= e(KONTAK_NAMA) ?><br>Pemilik Kos</p>
<?php Pdf::render(ob_get_clean(), "$no.pdf");
