<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;
use App\Tagihan;

$admin = Auth::require('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idT = (int) post('id_tagihan');
    $aksi = post('aksi');
    $pdo = DB::pdo();

    switch ($aksi) {
        case 'tunai': // FR-18: catat pembayaran tunai
            if (Tagihan::lunasiTunai($idT, (int) $admin['id_user'])) {
                flash('success', 'Pembayaran tunai dicatat. Tagihan lunas.');
            } else {
                flash('danger', 'Tagihan tidak bisa dilunasi tunai (sudah lunas atau sedang menunggu verifikasi).');
            }
            break;
        case 'valid': // verifikasi bukti transfer
        case 'tolak':
            $idPb = (int) post('id_pembayaran');
            $pdo->beginTransaction();
            try {
                $pb = DB::one(
                    "SELECT pb.id_pembayaran, t.jatuh_tempo
                     FROM pembayaran pb JOIN tagihan t ON t.id_tagihan = pb.id_tagihan
                     WHERE pb.id_pembayaran = ? AND pb.id_tagihan = ? AND pb.status_verifikasi = 'menunggu'
                     FOR UPDATE",
                    [$idPb, $idT]
                );
                if (!$pb) {
                    $pdo->rollBack();
                    flash('danger', 'Data pembayaran tidak valid atau sudah diproses.');
                    break;
                }
                if ($aksi === 'valid') {
                    DB::exec("UPDATE pembayaran SET status_verifikasi='valid', id_verifikator=? WHERE id_pembayaran=?", [$admin['id_user'], $idPb]);
                    DB::exec("UPDATE tagihan SET status='lunas' WHERE id_tagihan=?", [$idT]);
                    flash('success', 'Bukti pembayaran valid. Tagihan lunas.');
                } else {
                    $statusBaru = $pb['jatuh_tempo'] < date('Y-m-d') ? 'terlambat' : 'belum_bayar';
                    DB::exec("UPDATE pembayaran SET status_verifikasi='ditolak', id_verifikator=? WHERE id_pembayaran=?", [$admin['id_user'], $idPb]);
                    DB::exec('UPDATE tagihan SET status=? WHERE id_tagihan=?', [$statusBaru, $idT]);
                    flash('warning', 'Bukti ditolak. Penghuni diminta mengunggah ulang.');
                }
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('danger', 'Gagal memproses verifikasi pembayaran.');
            }
            break;
        case 'item': // FR-19: tagihan tambahan
            $ket = post('keterangan');
            $nom = (float) post('nominal');
            if ($ket === '' || $nom <= 0) {
                flash('danger', 'Keterangan dan nominal wajib diisi.');
                break;
            }
            $tStatus = DB::value('SELECT status FROM tagihan WHERE id_tagihan = ?', [$idT]);
            if (!in_array($tStatus, ['belum_bayar', 'terlambat'], true)) {
                flash('danger', 'Tagihan tambahan hanya bisa ditambahkan pada tagihan yang belum dibayar.');
                break;
            }
            DB::exec('INSERT INTO tagihan_item (id_tagihan, keterangan, nominal) VALUES (?,?,?)', [$idT, $ket, $nom]);
            Tagihan::hitungTotal($idT);
            flash('success', 'Tagihan tambahan ditambahkan.');
            break;
    }
    $qs = http_build_query(array_filter(['periode' => post('periode'), 'status' => post('status')]));
    redirect('admin/tagihan.php' . ($qs ? "?$qs" : ''));
}

if (!isset($_GET['periode'])) {
    $periode = date('Y-m');
} elseif ($_GET['periode'] === '') {
    $periode = '';
} elseif (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['periode'])) {
    $periode = $_GET['periode'];
} else {
    $periode = date('Y-m');
}
$status = $_GET['status'] ?? '';
$statusList = ['belum_bayar' => 'Belum Bayar', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'lunas' => 'Lunas', 'terlambat' => 'Terlambat'];
if (!isset($statusList[$status])) $status = '';

$sql = "SELECT t.*, u.nama, k.nomor_kamar FROM tagihan t
        JOIN penghuni p ON p.id_penghuni=t.id_penghuni JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar
        WHERE 1=1";
$params = [];
if ($periode !== '') {
    $sql .= ' AND t.periode = ?';
    $params[] = $periode;
}
if ($status !== '') {
    $sql .= ' AND t.status = ?';
    $params[] = $status;
}
$rows = DB::all($sql . ' ORDER BY FIELD(t.status,"menunggu_verifikasi","terlambat","belum_bayar","lunas"), k.nomor_kamar', $params);

$judul = 'Tagihan & Pembayaran';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Tagihan &amp; Pembayaran</h1>
        <p class="muted">Tagihan terbit otomatis tiap bulan. Verifikasi bukti atau catat pembayaran tunai di sini.</p>
    </div>
</div>
<form class="filters card" method="get">
    <input type="month" name="periode" value="<?= e($periode) ?>" aria-label="Periode">
    <select name="status" aria-label="Status">
        <option value="">Semua status</option>
        <?php foreach ($statusList as $v => $l): ?>
            <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-soft" type="submit">Terapkan</button>
</form>
<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Penghuni</th>
                <th>Periode</th>
                <th>Total</th>
                <th>Jatuh tempo</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $t):
                $items = DB::all('SELECT * FROM tagihan_item WHERE id_tagihan = ?', [$t['id_tagihan']]);
                $bayar = DB::one("SELECT * FROM pembayaran WHERE id_tagihan = ? AND status_verifikasi = 'menunggu' ORDER BY id_pembayaran DESC LIMIT 1", [$t['id_tagihan']]);
                $hidden = csrf_field() . '<input type="hidden" name="id_tagihan" value="' . (int) $t['id_tagihan'] . '"><input type="hidden" name="periode" value="' . e($periode) . '"><input type="hidden" name="status" value="' . e($status) . '">';
            ?>
                <tr>
                    <td><strong><?= e($t['nama']) ?></strong><br><small class="muted">Kamar <?= e($t['nomor_kamar']) ?></small></td>
                    <td class="nw"><?= e(periode_label($t['periode'])) ?></td>
                    <td><strong><?= rupiah($t['total']) ?></strong>
                        <?php if (count($items) > 1): ?><span class="sub"><?php foreach ($items as $n => $i): ?><?= $n ? ' + ' : '' ?><?= e($i['keterangan']) ?> <?= rupiah($i['nominal']) ?><?php endforeach; ?></span><?php endif; ?></td>
                    <td class="nw"><?= tgl($t['jatuh_tempo'], true) ?></td>
                    <td><?= badge($t['status']) ?></td>
                    <td>
                        <div class="actions col">
                            <?php if ($t['status'] === 'menunggu_verifikasi' && $bayar): ?>
                                <?php if ($bayar['bukti_bayar']): ?><a class="link small" href="<?= url($bayar['bukti_bayar']) ?>" target="_blank" rel="noopener">Lihat bukti</a><?php endif; ?>
                                <form method="post" class="inline"><?= $hidden ?><input type="hidden" name="id_pembayaran" value="<?= (int) $bayar['id_pembayaran'] ?>"><button class="btn btn-primary btn-sm" type="submit" name="aksi" value="valid">Valid</button><button class="btn btn-danger btn-sm" type="submit" name="aksi" value="tolak">Tolak</button></form>
                            <?php elseif ($t['status'] !== 'lunas'): ?>
                                <form method="post" data-confirm="Catat pembayaran tunai untuk <?= e($t['nama']) ?>?"><?= $hidden ?><button class="btn btn-primary btn-sm" type="submit" name="aksi" value="tunai">Catat tunai</button></form>
                            <?php else: ?>
                                <a class="btn btn-soft btn-sm" href="kuitansi.php?id=<?= (int) $t['id_tagihan'] ?>" target="_blank" rel="noopener">Kuitansi PDF</a>
                            <?php endif; ?>
                            <?php if (in_array($t['status'], ['belum_bayar', 'terlambat'], true)): ?>
                                <details class="mini">
                                    <summary>+ Tagihan tambahan</summary>
                                    <form method="post"><?= $hidden ?><input name="keterangan" aria-label="Keterangan tambahan" placeholder="Listrik / Denda" required><input name="nominal" type="number" min="1000" step="1000" aria-label="Nominal tambahan" placeholder="Nominal" required><button class="btn btn-soft btn-sm" type="submit" name="aksi" value="item">Tambah</button></form>
                                </details>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr>
                    <td colspan="6" class="empty">Tidak ada tagihan untuk filter ini.</td>
                </tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>