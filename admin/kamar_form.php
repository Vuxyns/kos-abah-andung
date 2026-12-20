<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;
use App\Kamar;

Auth::require('admin');
$id = (int) ($_GET['id'] ?? 0);
$k = $id ? DB::one('SELECT * FROM kamar WHERE id_kamar = ?', [$id]) : null;
if ($id && !$k) redirect('admin/kamar.php');

$fotoPilihan = [
    'assets/img/kamar-reguler.jpeg' => 'Kamar sederhana (krem)',
    'assets/img/kamar-premium.jpeg' => 'Kamar premium (sage)',
    'assets/img/kamar-deluxe.jpeg'  => 'Kamar deluxe (pasir)',
];
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = [post('nomor_kamar'), post('tipe'), (float) post('harga_sewa'), (int) post('kapasitas'), post('fasilitas'), post('foto')];
    $penghuniAktif = $id ? (int) DB::value("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif'", [$id]) : 0;

    if ($d[0] === '' || $d[1] === '' || $d[2] <= 0 || $d[3] < 1) {
        $err = 'Nomor, tipe, harga sewa, dan kapasitas wajib diisi dengan benar.';
    } elseif ($d[3] < $penghuniAktif) {
        $err = "Kapasitas tidak boleh kurang dari jumlah penghuni aktif saat ini ($penghuniAktif orang).";
    } elseif (!isset($fotoPilihan[$d[5]])) {
        $err = 'Pilih foto kamar yang tersedia.';
    } elseif (DB::value('SELECT COUNT(*) FROM kamar WHERE nomor_kamar = ? AND id_kamar <> ?', [$d[0], $id])) {
        $err = 'Nomor kamar sudah dipakai.';
    } else {
        if ($id) {
            DB::exec('UPDATE kamar SET nomor_kamar=?, tipe=?, harga_sewa=?, kapasitas=?, fasilitas=?, foto=? WHERE id_kamar=?', [...$d, $id]);
            Kamar::syncStatus($id);
        } else {
            DB::exec("INSERT INTO kamar (nomor_kamar, tipe, harga_sewa, kapasitas, fasilitas, foto, status) VALUES (?,?,?,?,?,?, 'kosong')", $d);
        }
        flash('success', 'Data kamar tersimpan.');
        redirect('admin/kamar.php');
    }
    $k = ['nomor_kamar' => $d[0], 'tipe' => $d[1], 'harga_sewa' => $d[2], 'kapasitas' => $d[3], 'fasilitas' => $d[4], 'foto' => $d[5]];
}

$judul = $id ? 'Ubah Kamar' : 'Tambah Kamar';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e($judul) ?></h1>
    </div><a class="btn btn-soft" href="kamar.php">Kembali</a>
</div>
<form class="card form" method="post">
    <?= csrf_field() ?>
    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
    <div class="grid grid-2">
        <div><label for="nomor_kamar">Nomor kamar</label><input id="nomor_kamar" name="nomor_kamar" value="<?= e($k['nomor_kamar'] ?? '') ?>" placeholder="Contoh: C-01" required></div>
        <div><label for="tipe">Tipe</label><input id="tipe" name="tipe" value="<?= e($k['tipe'] ?? '') ?>" placeholder="Reguler / Premium / Deluxe" required></div>
        <div><label for="harga_sewa">Harga sewa per bulan (Rp)</label><input id="harga_sewa" name="harga_sewa" type="number" min="1" step="1000" value="<?= e($k['harga_sewa'] ?? '') ?>" required></div>
        <div><label for="kapasitas">Kapasitas (orang)</label><input id="kapasitas" name="kapasitas" type="number" min="1" value="<?= e($k['kapasitas'] ?? 1) ?>" required></div>
    </div>
    <label for="fasilitas">Fasilitas (pisahkan dengan koma)</label>
    <textarea id="fasilitas" name="fasilitas" rows="3" placeholder="WiFi, AC, TV, Kamar mandi dalam, Lemari"><?= e($k['fasilitas'] ?? '') ?></textarea>
    <label for="foto">Foto kamar</label>
    <select id="foto" name="foto">
        <?php foreach ($fotoPilihan as $path => $label): ?><option value="<?= e($path) ?>" <?= ($k['foto'] ?? '') === $path ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan</button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>