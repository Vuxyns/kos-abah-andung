<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;
use App\Kamar;

Auth::require('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    $p = DB::one('SELECT * FROM penghuni WHERE id_penghuni = ?', [$id]);
    if ($p && post('aksi') === 'nonaktif' && $p['status'] === 'aktif') {
        // Nonaktifkan penghuni: riwayat tetap tersimpan, kamar kembali kosong (FR-14, FR-10)
        DB::exec("UPDATE penghuni SET status='nonaktif', tgl_keluar=CURDATE() WHERE id_penghuni=?", [$id]);
        Kamar::syncStatus((int) $p['id_kamar']);
        flash('success', 'Penghuni dinonaktifkan. Kamar kembali tersedia.');
    } elseif ($p && post('aksi') === 'reset') {
        // FR-07: atur ulang kata sandi penghuni ke kata sandi bawaan
        DB::exec('UPDATE users SET password_hash=? WHERE id_user=?', [password_hash('kos12345', PASSWORD_DEFAULT), $p['id_user']]);
        flash('success', 'Kata sandi direset menjadi: kos12345');
    }
    redirect('admin/penghuni.php');
}

$filter = $_GET['status'] ?? 'aktif';
$q = trim($_GET['q'] ?? '');
$sql = 'SELECT p.*, u.nama, u.email, k.nomor_kamar FROM penghuni p JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar WHERE 1=1';
$params = [];
if (in_array($filter, ['aktif', 'nonaktif'], true)) {
    $sql .= ' AND p.status = ?';
    $params[] = $filter;
}
if ($q !== '') {
    $qEsc = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
    $sql .= ' AND (u.nama LIKE ? OR k.nomor_kamar LIKE ?)';
    array_push($params, "%$qEsc%", "%$qEsc%");
}
$rows = DB::all($sql . ' ORDER BY k.nomor_kamar', $params);

$judul = 'Data Penghuni';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Data Penghuni</h1>
        <p class="muted">Daftarkan, tempatkan, atau nonaktifkan penghuni.</p>
    </div>
    <a class="btn btn-primary" href="penghuni_form.php"><i data-lucide="user-plus"></i> Tambah Penghuni</a>
</div>
<form class="filters card" method="get">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau nomor kamar" aria-label="Cari nama atau nomor kamar">
    <select name="status" aria-label="Filter berdasarkan status">
        <option value="aktif" <?= $filter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
        <option value="nonaktif" <?= $filter === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (riwayat)</option>
        <option value="semua" <?= $filter === 'semua' ? 'selected' : '' ?>>Semua</option>
    </select>
    <button class="btn btn-soft" type="submit">Terapkan</button>
</form>
<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Kamar</th>
                <th>Kontak</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= e($r['nama']) ?></strong><br><small class="muted"><?= e($r['email']) ?></small></td>
                    <td><?= e($r['nomor_kamar']) ?></td>
                    <td><?= e($r['no_hp']) ?></td>
                    <td><?= tgl($r['tgl_masuk'], true) ?></td>
                    <td><?= tgl($r['tgl_keluar'], true) ?></td>
                    <td><?= badge($r['status']) ?></td>
                    <td class="aksi">
                        <div class="actions">
                            <a class="btn btn-soft btn-sm" href="penghuni_form.php?id=<?= (int) $r['id_penghuni'] ?>">Ubah</a>
                            <?php if ($r['status'] === 'aktif'): ?>
                                <form method="post" data-confirm="Reset kata sandi <?= e($r['nama']) ?> ke kos12345?"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id" value="<?= (int) $r['id_penghuni'] ?>"><button type="submit" class="btn btn-soft btn-sm">Reset sandi</button></form>
                                <form method="post" data-confirm="Nonaktifkan <?= e($r['nama']) ?>? Kamar akan kembali kosong."><?= csrf_field() ?><input type="hidden" name="aksi" value="nonaktif"><input type="hidden" name="id" value="<?= (int) $r['id_penghuni'] ?>"><button type="submit" class="btn btn-danger btn-sm">Nonaktifkan</button></form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr>
                    <td colspan="7" class="empty">Belum ada data penghuni.</td>
                </tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>