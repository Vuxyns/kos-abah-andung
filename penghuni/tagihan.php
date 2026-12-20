<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;

$user = Auth::require('penghuni');
$idP = (int) $user['id_penghuni'];

// FR-21: unggah bukti pembayaran (hanya untuk tagihan miliknya sendiri)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idT = (int) post('id_tagihan');
    $path = null;
    $pdo = DB::pdo();
    try {
        $t = DB::one("SELECT * FROM tagihan WHERE id_tagihan = ? AND id_penghuni = ? AND status IN ('belum_bayar','terlambat')", [$idT, $idP]);
        if (!$t) throw new RuntimeException('Tagihan tidak ditemukan atau sudah dibayar.');
        $path = upload_file('bukti', 'bukti');
        if (!$path) throw new RuntimeException('Pilih berkas bukti pembayaran terlebih dahulu.');

        $pdo->beginTransaction();
        $locked = DB::one("SELECT id_tagihan, total, status FROM tagihan WHERE id_tagihan = ? AND id_penghuni = ? FOR UPDATE", [$idT, $idP]);
        if (!$locked || !in_array($locked['status'], ['belum_bayar', 'terlambat'], true)) {
            throw new RuntimeException('Tagihan tidak bisa dibayar saat ini.');
        }
        DB::exec(
            "INSERT INTO pembayaran (id_tagihan, tgl_bayar, nominal, metode, bukti_bayar, status_verifikasi) VALUES (?,?,?, 'transfer', ?, 'menunggu')",
            [$idT, date('Y-m-d'), $locked['total'], $path]
        );
        DB::exec("UPDATE tagihan SET status='menunggu_verifikasi' WHERE id_tagihan=?", [$idT]);
        $pdo->commit();
        flash('success', 'Bukti terkirim. Pemilik akan memverifikasi pembayaran Anda.');
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($path) @unlink(dirname(__DIR__) . '/' . $path);
        flash('danger', $e->getMessage());
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($path) @unlink(dirname(__DIR__) . '/' . $path);
        flash('danger', 'Terjadi kesalahan saat menyimpan bukti pembayaran.');
    }
    redirect('penghuni/tagihan.php');
}

// Tampilkan tagihan belum lunas yang paling lama terlebih dahulu
$aktif = DB::one("SELECT * FROM tagihan WHERE id_penghuni = ? AND status <> 'lunas' ORDER BY periode ASC LIMIT 1", [$idP]);
$items = $aktif ? DB::all('SELECT * FROM tagihan_item WHERE id_tagihan = ?', [$aktif['id_tagihan']]) : [];
$bayarTerakhir = $aktif ? DB::one('SELECT status_verifikasi FROM pembayaran WHERE id_tagihan = ? ORDER BY id_pembayaran DESC LIMIT 1', [$aktif['id_tagihan']]) : null;
$ditolak = $bayarTerakhir && $bayarTerakhir['status_verifikasi'] === 'ditolak';

// Riwayat tidak memuat tagihan aktif yang sudah tampil di kartu atas (hindari data ganda)
$riwayat = DB::all(
    "SELECT t.*, (SELECT MAX(tgl_bayar) FROM pembayaran WHERE id_tagihan=t.id_tagihan AND status_verifikasi='valid') AS tgl_bayar
     FROM tagihan t WHERE t.id_penghuni = ? AND t.id_tagihan <> ? ORDER BY t.periode DESC",
    [$idP, (int) ($aktif['id_tagihan'] ?? 0)]
);

$judul = 'Tagihan Saya';
$area = 'penghuni';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div class="page-title"><span class="title-icon"><i data-lucide="file-text"></i></span>
        <div>
            <h1>Tagihan Saya</h1>
            <p class="muted">Lihat tagihan dan riwayat pembayaran Anda.</p>
        </div>
    </div>
</div>

<section class="card bill-card">
    <?php if ($aktif): ?>
        <div class="bill-top">
            <img class="art" src="<?= url('assets/img/tagihan.png') ?>" alt="">
            <div>
                <h2>Tagihan <?= e(periode_label($aktif['periode'])) ?></h2>
                <p class="big"><?= rupiah($aktif['total']) ?></p>
            </div>
            <div class="bill-due"><span>Jatuh tempo</span><strong><?= tgl($aktif['jatuh_tempo']) ?></strong></div>
            <div><?= badge($aktif['status']) ?></div>
        </div>
        <?php if (count($items) > 1): ?>
            <div class="bill-body" style="padding-bottom:0;border-bottom:1px solid var(--border)">
                <ul class="list compact bill-rinci"><?php foreach ($items as $i): ?><li><span><?= e($i['keterangan']) ?></span><span><?= rupiah($i['nominal']) ?></span></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <?php if ($ditolak && in_array($aktif['status'], ['belum_bayar', 'terlambat'], true)): ?><div class="alert alert-warning" style="margin:16px 28px 0">Bukti sebelumnya ditolak pemilik. Silakan unggah ulang bukti yang jelas.</div><?php endif; ?>
        <?php if (in_array($aktif['status'], ['belum_bayar', 'terlambat'], true)): ?>
            <div class="bill-body">
                <p class="bank"><i data-lucide="landmark"></i> Transfer ke rekening Kos Abah Andung (BCA 123-456-7890 a.n. <?= e(KONTAK_NAMA) ?>), lalu unggah buktinya.</p>
                <form method="post" enctype="multipart/form-data" class="upload-row" id="form-bukti">
                    <?= csrf_field() ?><input type="hidden" name="id_tagihan" value="<?= (int) $aktif['id_tagihan'] ?>">
                    <label class="dropzone" for="bukti"><i data-lucide="upload-cloud"></i><span id="nama-berkas">Pilih berkas bukti atau seret ke sini <small>(JPG, PNG, atau PDF, maks. 2 MB)</small></span><input type="file" id="bukti" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required></label>
                    <button class="btn btn-primary" type="submit">Upload bukti pembayaran</button>
                </form>
            </div>
        <?php elseif ($aktif['status'] === 'menunggu_verifikasi'): ?>
            <div class="bill-body">
                <p class="muted" style="margin:0">Bukti pembayaran Anda sedang diperiksa pemilik kos.</p>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <p class="empty">Semua tagihan Anda sudah lunas. Terima kasih!</p>
    <?php endif; ?>
</section>

<section class="card table-wrap mt">
    <h2>Riwayat pembayaran</h2>
    <?php if (!$riwayat): ?><p class="empty">Belum ada riwayat pembayaran sebelumnya.</p><?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th>Nominal</th>
                    <th>Tanggal bayar</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td><?= e(periode_label($r['periode'])) ?></td>
                        <td><?= rupiah($r['total']) ?></td>
                        <td><?= tgl($r['tgl_bayar']) ?></td>
                        <td><?= badge($r['status']) ?></td>
                        <td class="aksi">
                            <?php if ($r['status'] === 'lunas'): ?>
                                <a class="btn btn-soft btn-sm" href="kuitansi.php?id=<?= (int) $r['id_tagihan'] ?>" target="_blank" rel="noopener">Kuitansi PDF</a>
                            <?php else: ?>
                                <span class="muted small">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>