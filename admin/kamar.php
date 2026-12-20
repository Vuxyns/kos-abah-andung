<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;

Auth::require('admin');

// Hapus kamar (hanya jika tidak punya riwayat penghuni)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('aksi') === 'hapus') {
    $id = (int) post('id');
    if ((int) DB::value('SELECT COUNT(*) FROM penghuni WHERE id_kamar = ?', [$id]) > 0) {
        flash('danger', 'Kamar tidak bisa dihapus karena punya data penghuni.');
    } else {
        DB::exec('DELETE FROM kamar WHERE id_kamar = ?', [$id]);
        flash('success', 'Kamar berhasil dihapus.');
    }
    redirect('admin/kamar.php');
}

// Cari & filter (FR-11)
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$tipe = $_GET['tipe'] ?? '';
$sql = 'SELECT * FROM kamar WHERE 1=1';
$p = [];
if ($q !== '') {
    $qEsc = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
    $sql .= ' AND nomor_kamar LIKE ?';
    $p[] = "%$qEsc%";
}
if (in_array($status, ['kosong', 'terisi'], true)) {
    $sql .= ' AND status = ?';
    $p[] = $status;
}
if ($tipe !== '') {
    $sql .= ' AND tipe = ?';
    $p[] = $tipe;
}
$kamar = DB::all($sql . ' ORDER BY nomor_kamar', $p);
$tipeList = array_column(DB::all('SELECT DISTINCT tipe FROM kamar ORDER BY tipe'), 'tipe');

$judul = 'Data Kamar';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Data Kamar</h1>
        <p class="muted">Kelola kamar dan pantau statusnya.</p>
    </div>
    <a class="btn btn-primary" href="kamar_form.php"><i data-lucide="plus"></i> Tambah Kamar</a>
</div>

<form class="filters card" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nomor kamar" aria-label="Cari nomor kamar">
    <select name="status" aria-label="Filter berdasarkan status">
        <option value="">Semua status</option>
        <option value="kosong" <?= $status === 'kosong' ? 'selected' : '' ?>>Kosong</option>
        <option value="terisi" <?= $status === 'terisi' ? 'selected' : '' ?>>Terisi</option>
    </select>
    <select name="tipe" aria-label="Filter berdasarkan tipe kamar">
        <option value="">Semua tipe</option>
        <?php foreach ($tipeList as $t): ?><option <?= $tipe === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-soft" type="submit">Terapkan</button>
</form>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Kamar</th>
                <th>Tipe</th>
                <th>Harga sewa</th>
                <th>Kapasitas</th>
                <th>Fasilitas</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($kamar as $k): ?>
                <tr>
                    <td><strong><?= e($k['nomor_kamar']) ?></strong></td>
                    <td><?= e($k['tipe']) ?></td>
                    <td><?= rupiah($k['harga_sewa']) ?></td>
                    <td><?= (int) $k['kapasitas'] ?> orang</td>
                    <td class="small muted"><?= e($k['fasilitas']) ?></td>
                    <td><?= badge($k['status']) ?></td>
                    <td class="aksi">
                        <div class="actions">
                            <a class="btn btn-soft btn-sm" href="kamar_form.php?id=<?= (int) $k['id_kamar'] ?>">Ubah</a>
                            <form method="post" data-confirm="Hapus kamar <?= e($k['nomor_kamar']) ?>?">
                                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $k['id_kamar'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$kamar): ?><tr>
                    <td colspan="7" class="empty">Tidak ada kamar yang cocok dengan filter.</td>
                </tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>