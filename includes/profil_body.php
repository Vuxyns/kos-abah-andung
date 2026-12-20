<?php

/** Isi halaman profil. Variabel: $user */
$penghuni = $user['role'] === 'penghuni';
?>
<div class="profile-wrap">
    <div class="page-head">
        <div>
            <h1>Profil</h1>
        </div>
    </div>
    <section class="card profile-card">
        <div class="profile-head">
            <div class="avatar avatar-lg"><?= e(strtoupper(mb_substr($user['nama'], 0, 1))) ?></div>
            <h2><?= e($user['nama']) ?></h2>
            <p class="muted" style="margin:0"><?= $penghuni ? 'Penghuni Kos' : 'Pemilik Kos' ?></p>
        </div>
        <ul class="profile-list">
            <li><span class="item-ico"><i data-lucide="mail"></i></span>
                <div><small>Email</small><strong><?= e($user['email']) ?></strong></div>
            </li>
            <?php if ($penghuni): ?>
                <li><span class="item-ico"><i data-lucide="phone"></i></span>
                    <div><small>No. HP</small><strong><?= e($user['no_hp']) ?></strong></div>
                </li>
                <li><span class="item-ico"><i data-lucide="door-open"></i></span>
                    <div><small>Kamar</small><strong>Kamar <?= e($user['nomor_kamar']) ?></strong></div>
                </li>
            <?php endif; ?>
        </ul>

        <div class="profile-actions">
            <?php if ($penghuni): ?><button class="btn btn-outline" type="button" data-panel="panel-profil"><i data-lucide="pencil"></i> Ubah Profil</button><?php endif; ?>
            <button class="btn btn-primary" type="button" data-panel="panel-sandi"><i data-lucide="key-round"></i> Ubah Kata Sandi</button>
            <form method="post" action="<?= url('logout.php') ?>" style="margin:0">
                <?= csrf_field() ?>
                <button class="btn btn-danger" type="submit"><i data-lucide="log-out"></i> Keluar</button>
            </form>
        </div>

        <?php if ($penghuni): ?>
            <div class="panel" id="panel-profil" hidden>
                <h2>Ubah profil</h2>
                <form method="post" class="form">
                    <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
                    <label for="nama">Nama</label><input id="nama" name="nama" value="<?= e($user['nama']) ?>" required>
                    <label for="no_hp">No. HP</label><input id="no_hp" name="no_hp" value="<?= e($user['no_hp']) ?>" required>
                    <div class="form-actions"><button class="btn btn-primary btn-block" type="submit">Simpan perubahan</button></div>
                </form>
            </div>
        <?php endif; ?>

        <div class="panel" id="panel-sandi" hidden>
            <h2>Ubah kata sandi</h2>
            <form method="post" class="form" id="form-sandi">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="sandi">
                <label for="lama">Kata sandi lama</label><input id="lama" name="lama" type="password" autocomplete="current-password" required>
                <label for="baru">Kata sandi baru (min. 6 karakter)</label><input id="baru" name="baru" type="password" minlength="6" autocomplete="new-password" required>
                <label for="ulang">Ulangi kata sandi baru</label><input id="ulang" name="ulang" type="password" autocomplete="new-password" required>
                <p class="field-error" id="sandi-error" role="alert" hidden></p>
                <div class="form-actions"><button class="btn btn-primary btn-block" type="submit">Simpan kata sandi</button></div>
            </form>
        </div>
    </section>
</div>