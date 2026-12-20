<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;

Auth::require('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = post('status');
    if (in_array($status, ['baru', 'diproses', 'selesai'], true)) {
        DB::exec(
            'UPDATE keluhan SET status=?, tanggapan=?, tgl_selesai=IF(?="selesai", COALESCE(tgl_selesai, NOW()), NULL) WHERE id_keluhan=?',
            [$status, post('tanggapan') ?: null, $status, (int) post('id')]
        );
        flash('success', 'Keluhan diperbarui. Penghuni bisa melihat status terbaru.');
    }
    $filterAktif = $_GET['status'] ?? '';
    $qs = in_array($filterAktif, ['baru', 'diproses', 'selesai'], true) ? '?status=' . urlencode($filterAktif) : '';
    redirect('admin/keluhan.php' . $qs);
}

$f = $_GET['status'] ?? '';
$sql = 'SELECT kl.*, u.nama, k.nomor_kamar FROM keluhan kl JOIN penghuni p ON p.id_penghuni=kl.id_penghuni JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar';
$params = [];
if (in_array($f, ['baru', 'diproses', 'selesai'], true)) {
    $sql .= ' WHERE kl.status = ?';
    $params[] = $f;
}
$rows = DB::all($sql . ' ORDER BY kl.status = "selesai", kl.tgl_lapor DESC', $params);

$judul = 'Keluhan Penghuni';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Keluhan Penghuni</h1>
        <p class="muted">Tanggapi dan perbarui status penanganan.</p>
    </div>
</div>
<form class="filters card" method="get">
    <select name="status" aria-label="Status keluhan">
        <option value="">Semua status</option>
        <?php foreach (['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $v => $l): ?><option value="<?= $v ?>" <?= $f === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-soft" type="submit">Terapkan</button>
</form>
<?php if (!$rows): ?><div class="card empty">Belum ada keluhan.</div><?php endif; ?>
<div class="stack">
    <?php foreach ($rows as $r): ?>
        <article class="card">
            <div class="row-between">
                <div class="page-title"><span class="item-ico"><i data-lucide="<?= ikon_keluhan($r['kategori']) ?>"></i></span>
                    <div><strong><?= e($r['kategori']) ?></strong><small class="sub"><?= e($r['nama']) ?>, Kamar <?= e($r['nomor_kamar']) ?> &middot; <?= tgl($r['tgl_lapor'], true) ?><?php if ($r['status'] === 'selesai' && $r['tgl_selesai']): ?> &middot; Selesai <?= tgl($r['tgl_selesai'], true) ?><?php endif; ?></small></div>
                </div>
                <?= badge($r['status']) ?>
            </div>
            <p style="margin:12px 0 0"><?= nl2br(e($r['deskripsi'])) ?></p>
            <?php if ($r['foto']): ?><a class="link small" href="<?= url($r['foto']) ?>" target="_blank" rel="noopener">Lihat foto lampiran</a><?php endif; ?>
            <form method="post" class="inline-form">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id_keluhan'] ?>">
                <select name="status" aria-label="Status"><?php foreach (['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $v => $l): ?><option value="<?= $v ?>" <?= $r['status'] === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
                <input name="tanggapan" value="<?= e($r['tanggapan'] ?? '') ?>" placeholder="Tulis tanggapan untuk penghuni">
                <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>