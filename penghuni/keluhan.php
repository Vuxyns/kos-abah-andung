<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;

$user = Auth::require('penghuni');
$idP = (int) $user['id_penghuni'];
$kategori = ['Fasilitas', 'Listrik', 'Air', 'Kebersihan', 'Keamanan', 'Lainnya'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $kat = post('kategori');
        $desk = post('deskripsi');
        if (!in_array($kat, $kategori, true) || mb_strlen($desk) < 10) {
            throw new RuntimeException('Pilih kategori dan jelaskan keluhan minimal 10 karakter.');
        }
        $foto = upload_file('foto', 'keluhan', ['jpg', 'jpeg', 'png']);
        DB::exec("INSERT INTO keluhan (id_penghuni, kategori, deskripsi, foto, status, tgl_lapor) VALUES (?,?,?,?, 'baru', NOW())", [$idP, $kat, $desk, $foto]);
        flash('success', 'Keluhan terkirim. Kami akan segera menindaklanjuti.');
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('penghuni/keluhan.php');
}

$riwayat = DB::all('SELECT * FROM keluhan WHERE id_penghuni = ? ORDER BY tgl_lapor DESC', [$idP]);
$judul = 'Pengaduan / Keluhan';
$area = 'penghuni';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div class="page-title"><span class="title-icon"><i data-lucide="message-square"></i></span>
        <div>
            <h1>Pengaduan / Keluhan</h1>
            <p class="muted">Sampaikan keluhan Anda, kami akan segera menindaklanjuti.</p>
        </div>
    </div>
</div>
<div class="grid keluhan-grid">
    <form class="card form" method="post" enctype="multipart/form-data" id="form-keluhan">
        <?= csrf_field() ?>
        <label for="kategori">Kategori keluhan</label>
        <select id="kategori" name="kategori" required>
            <option value="">Pilih kategori</option><?php foreach ($kategori as $k): ?><option><?= e($k) ?></option><?php endforeach; ?>
        </select>
        <label for="deskripsi">Deskripsi keluhan</label>
        <textarea id="deskripsi" name="deskripsi" rows="4" minlength="10" placeholder="Jelaskan keluhan Anda dengan jelas" required></textarea>
        <label for="foto">Upload foto (opsional)</label>
        <label class="dropzone" for="foto"><i data-lucide="upload-cloud"></i><span data-nama-berkas>Pilih file atau drag &amp; drop <small>JPG atau PNG, maks. 2 MB</small></span><input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png"></label>
        <div class="form-actions"><button class="btn btn-primary btn-block" type="submit">Kirim keluhan</button></div>
    </form>
    <section class="card">
        <h2>Riwayat pengaduan</h2>
        <?php if (!$riwayat): ?><p class="empty">Belum ada keluhan. Gunakan formulir untuk melapor.</p><?php endif; ?>
        <ul class="items">
            <?php foreach ($riwayat as $r): ?>
                <li>
                    <span class="item-ico"><i data-lucide="<?= ikon_keluhan($r['kategori']) ?>"></i></span>
                    <div class="item-main"><strong><?= e($r['deskripsi']) ?></strong><small><?= e($r['kategori']) ?> &middot; <?= tgl($r['tgl_lapor']) ?></small>
                        <?php if ($r['foto']): ?><small><a class="link small" href="<?= url($r['foto']) ?>" target="_blank" rel="noopener">Lihat foto lampiran</a></small><?php endif; ?>
                        <?php if ($r['tanggapan']): ?><small class="reply">Tanggapan: <?= e($r['tanggapan']) ?></small><?php endif; ?></div>
                    <?= badge($r['status']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>