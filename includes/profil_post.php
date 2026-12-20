<?php

/** Proses form profil & ubah kata sandi (dijalankan sebelum header). Variabel: $user */

use App\Database as DB;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = post('aksi');
    if ($aksi === 'profil' && $user['role'] === 'penghuni') {
        $nama = post('nama');
        $hp = post('no_hp');
        if ($nama === '' || $hp === '') {
            flash('danger', 'Nama dan no. HP wajib diisi.');
        } elseif (!preg_match('/^[0-9+\-\s()]{8,20}$/', $hp)) {
            flash('danger', 'Format no. HP tidak valid.');
        } else {
            DB::exec('UPDATE users SET nama=? WHERE id_user=?', [$nama, $user['id_user']]);
            DB::exec('UPDATE penghuni SET no_hp=? WHERE id_penghuni=?', [$hp, $user['id_penghuni']]);
            flash('success', 'Profil diperbarui.');
        }
    } elseif ($aksi === 'sandi') {
        $row = DB::one('SELECT password_hash FROM users WHERE id_user=?', [$user['id_user']]);
        $baru = (string) ($_POST['baru'] ?? '');
        if (!password_verify((string) ($_POST['lama'] ?? ''), $row['password_hash'])) {
            flash('danger', 'Kata sandi lama salah.');
        } elseif (strlen($baru) < 6) {
            flash('danger', 'Kata sandi baru minimal 6 karakter.');
        } elseif ($baru !== ($_POST['ulang'] ?? '')) {
            flash('danger', 'Konfirmasi kata sandi tidak sama.');
        } else {
            DB::exec('UPDATE users SET password_hash=? WHERE id_user=?', [password_hash($baru, PASSWORD_DEFAULT), $user['id_user']]);
            session_regenerate_id(true);
            flash('success', 'Kata sandi berhasil diubah.');
        }
    }
    $hash = $aksi === 'sandi' ? '#panel-sandi' : ($aksi === 'profil' ? '#panel-profil' : '');
    redirect(($user['role'] === 'admin' ? 'admin' : 'penghuni') . '/profil.php' . $hash);
}
