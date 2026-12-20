<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;
use App\Kamar;

Auth::require('admin');
$id = (int) ($_GET['id'] ?? 0);
$p = $id ? DB::one('SELECT p.*, u.nama, u.email FROM penghuni p JOIN users u ON u.id_user=p.id_user WHERE p.id_penghuni=?', [$id]) : null;
if ($id && !$p) redirect('admin/penghuni.php');
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = post('nama');
    $email = post('email');
    $nik = post('nik');
    $hp = post('no_hp');
    $masuk = post('tgl_masuk');
    $kamar = (int) post('id_kamar');
    $emailPakai = DB::value('SELECT COUNT(*) FROM users WHERE email = ? AND id_user <> ?', [$email, $p['id_user'] ?? 0]);
    $tglObj = DateTime::createFromFormat('Y-m-d', $masuk);
    $tglValid = $tglObj && $tglObj->format('Y-m-d') === $masuk;
    $cekKapasitas = !$p || $p['status'] === 'aktif';

    if ($nama === '' || $email === '' || $nik === '' || $hp === '' || $masuk === '' || !$kamar) {
        $err = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Format email tidak valid.';
    } elseif (!preg_match('/^\d{16}$/', $nik)) {
        $err = 'NIK harus 16 digit angka.';
    } elseif (!preg_match('/^[0-9+\-\s()]{8,20}$/', $hp)) {
        $err = 'Format no. HP tidak valid.';
    } elseif (!$tglValid) {
        $err = 'Format tanggal masuk tidak valid.';
    } elseif ($emailPakai) {
        $err = 'Email sudah terdaftar.';
    } elseif ($cekKapasitas && kapasitas_tersisa($kamar, $id) < 1) {
        $err = 'Kamar yang dipilih sudah penuh.';
    } else {
        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try {
            if ($p) {
                $kamarLama = (int) $p['id_kamar'];
                DB::exec('UPDATE users SET nama=?, email=? WHERE id_user=?', [$nama, $email, $p['id_user']]);
                DB::exec('UPDATE penghuni SET id_kamar=?, nik=?, no_hp=?, tgl_masuk=? WHERE id_penghuni=?', [$kamar, $nik, $hp, $masuk, $id]);
                Kamar::syncStatus($kamarLama); // pindah kamar: kamar lama bisa kosong lagi
            } else {
                DB::exec("INSERT INTO users (nama, email, password_hash, role) VALUES (?,?,?, 'penghuni')", [$nama, $email, password_hash('kos12345', PASSWORD_DEFAULT)]);
                $uid = DB::lastId();
                DB::exec("INSERT INTO penghuni (id_user, id_kamar, nik, no_hp, tgl_masuk, status) VALUES (?,?,?,?,?, 'aktif')", [$uid, $kamar, $nik, $hp, $masuk]);
            }
            Kamar::syncStatus($kamar);
            $pdo->commit();
            flash('success', $p ? 'Data penghuni diperbarui.' : 'Penghuni terdaftar. Kata sandi awal: kos12345');
            redirect('admin/penghuni.php');
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = 'Gagal menyimpan data penghuni. Silakan coba lagi.';
        }
    }
    $p = ['nama' => $nama, 'email' => $email, 'nik' => $nik, 'no_hp' => $hp, 'tgl_masuk' => $masuk, 'id_kamar' => $kamar, 'status' => $p['status'] ?? 'aktif'];
}

// Kamar yang bisa dipilih: yang kosong + kamar penghuni saat ini
$pilihan = DB::all("SELECT * FROM kamar WHERE status='kosong' OR id_kamar = ? ORDER BY nomor_kamar", [$p['id_kamar'] ?? 0]);
$judul = $id ? 'Ubah Penghuni' : 'Tambah Penghuni';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e($judul) ?></h1>
    </div><a class="btn btn-soft" href="penghuni.php">Kembali</a>
</div>
<form class="card form" method="post" id="form-penghuni">
    <?= csrf_field() ?>
    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
    <div class="grid grid-2">
        <div><label for="nama">Nama lengkap</label><input id="nama" name="nama" value="<?= e($p['nama'] ?? '') ?>" required></div>
        <div><label for="email">Email (untuk login)</label><input id="email" name="email" type="email" value="<?= e($p['email'] ?? '') ?>" required></div>
        <div><label for="nik">NIK (16 digit)</label><input id="nik" name="nik" inputmode="numeric" maxlength="16" value="<?= e($p['nik'] ?? '') ?>" required></div>
        <div><label for="no_hp">No. HP</label><input id="no_hp" name="no_hp" value="<?= e($p['no_hp'] ?? '') ?>" placeholder="0812 3456 7890" required></div>
        <div><label for="tgl_masuk">Tanggal masuk</label><input id="tgl_masuk" name="tgl_masuk" type="date" value="<?= e($p['tgl_masuk'] ?? date('Y-m-d')) ?>" required></div>
        <div><label for="id_kamar"><?= $p ? 'Kamar (ubah untuk pindah kamar)' : 'Tempatkan di kamar' ?></label>
            <select id="id_kamar" name="id_kamar" required>
                <option value="">Pilih kamar kosong</option>
                <?php foreach ($pilihan as $k): ?><option value="<?= (int) $k['id_kamar'] ?>" <?= (int) ($p['id_kamar'] ?? 0) === (int) $k['id_kamar'] ? 'selected' : '' ?>><?= e($k['nomor_kamar']) ?> - <?= e($k['tipe']) ?> (<?= rupiah($k['harga_sewa']) ?>)</option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <?php if (!$p): ?><p class="muted small">Kata sandi awal penghuni: <strong>kos12345</strong> (bisa diubah penghuni setelah login).</p><?php endif; ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Simpan</button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>