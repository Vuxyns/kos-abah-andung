<?php
require __DIR__ . '/config.php';

use App\Auth;

$u = Auth::user();
if ($u) {
    redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'penghuni/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hasil = Auth::attempt(post('email'), (string) ($_POST['password'] ?? ''));
    if ($hasil === true) {
        $u = Auth::user();
        redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'penghuni/dashboard.php');
    }
    flash('danger', $hasil);
    redirect('login.php');
}

$judul = 'Masuk';
$area = 'publik';
require __DIR__ . '/includes/header.php';
?>
<section class="login-wrap container">
    <div class="card login-card">
        <aside class="login-side">
            <h2>Kelola hunian dengan lebih mudah.</h2>
            <p>Pantau tagihan, sampaikan keluhan, dan lihat info kamar dalam satu tempat.</p>
        </aside>
        <div class="login-form">
            <img class="login-logo" src="<?= url('assets/img/logo.png') ?>" alt="Kos Abah Andung">
            <h1>Masuk ke akun Anda</h1>
            <p class="muted">Gunakan email dan kata sandi yang diberikan pemilik kos.</p>
            <form method="post" id="form-login" novalidate>
                <?= csrf_field() ?>
                <label for="email">Email</label>
                <div class="field">
                    <i data-lucide="mail"></i>
                    <input type="email" id="email" name="email" placeholder="nama@email.com" autocomplete="username" required>
                </div>
                <label for="password">Kata sandi</label>
                <div class="field">
                    <i data-lucide="lock"></i>
                    <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    <button class="toggle-pw" type="button" aria-label="Tampilkan kata sandi" data-toggle-pw="password"><i data-lucide="eye"></i></button>
                </div>
                <p class="field-error" id="login-error" role="alert" hidden></p>
                <button class="btn btn-primary btn-block" type="submit">Masuk</button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>