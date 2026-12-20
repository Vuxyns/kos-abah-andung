<?php

/** Layout atas. Variabel: $judul, $area ('publik' | 'admin' | 'penghuni'), $lebar (true = konten tanpa container, untuk landing) */

use App\Auth;

$user = Auth::user();
$area = $area ?? 'publik';
$lebar = $lebar ?? false;
$menus = [
    'admin' => [
        ['dashboard.php', 'Beranda', 'layout-dashboard'],
        ['kamar.php', 'Kamar', 'door-open'],
        ['penghuni.php', 'Penghuni', 'users'],
        ['tagihan.php', 'Tagihan', 'receipt'],
        ['keluhan.php', 'Keluhan', 'message-square'],
        ['laporan.php', 'Laporan', 'bar-chart-3'],
    ],
    'penghuni' => [
        ['dashboard.php', 'Beranda', 'home'],
        ['tagihan.php', 'Tagihan', 'file-text'],
        ['keluhan.php', 'Keluhan', 'message-square'],
        ['kamar.php', 'Info Kamar', 'bed-double'],
    ],
];
$hal = basename($_SERVER['SCRIPT_NAME']);
$home = $area === 'publik' ? url('') : url($area . '/dashboard.php');
$inisial = $user ? strtoupper(mb_substr($user['nama'], 0, 1)) : '';
$urlProfil = $user ? url(($user['role'] === 'admin' ? 'admin' : 'penghuni') . '/profil.php') : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Kos Abah Andung') ?> - Kos Abah Andung</title>
    <link rel="icon" href="<?= url('assets/img/logo.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>

<body class="area-<?= e($area) ?>">
    <header class="topbar">
        <div class="container topbar-in">
            <a class="brand" href="<?= $home ?>">
                <img src="<?= url('assets/img/logo.png') ?>" alt="" width="36" height="36">
                <span>Kos<br>Abah Andung</span>
            </a>
            <nav class="topnav" aria-label="Navigasi utama">
                <?php if ($area === 'publik'): ?>
                    <a href="<?= url('#beranda') ?>">Beranda</a>
                    <a href="<?= url('#kamar') ?>">Kamar</a>
                    <a href="<?= url('#kontak') ?>">Kontak</a>
                    <?php else: foreach ($menus[$area] as [$mf, $ml, $mi]): ?>
                        <a href="<?= url("$area/$mf") ?>" class="<?= $hal === $mf ? 'active' : '' ?>"><?= e($ml) ?></a>
                <?php endforeach;
                endif; ?>
            </nav>
            <div class="topbar-right">
                <?php if ($user): ?>
                    <span class="who"><?= e($user['nama']) ?><small><?= $user['role'] === 'admin' ? 'Pemilik' : 'Penghuni' ?></small></span>
                    <a class="avatar <?= $hal === 'profil.php' ? 'is-active' : '' ?>" href="<?= $urlProfil ?>" title="Profil: <?= e($user['nama']) ?>" aria-label="Buka profil <?= e($user['nama']) ?>"><?= e($inisial) ?></a>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm" href="<?= url('login.php') ?>">Masuk</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <?php if ($area !== 'publik'): ?>
        <nav class="bottomnav" aria-label="Navigasi bawah">
            <?php foreach ($menus[$area] as [$mf, $ml, $mi]): ?>
                <a href="<?= url("$area/$mf") ?>" class="<?= $hal === $mf ? 'active' : '' ?>"><i data-lucide="<?= $mi ?>"></i><span><?= e($ml) ?></span></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <main class="page <?= $lebar ? 'page-lebar' : 'container' ?>">
        <?php if ($pesanFlash = flash_get()): ?>
            <div class="<?= $lebar ? 'container ' : '' ?>alert alert-<?= e($pesanFlash['type']) ?>" role="status"><?= e($pesanFlash['msg']) ?></div>
        <?php endif; ?>