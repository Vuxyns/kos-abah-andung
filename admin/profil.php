<?php
require __DIR__ . '/../config.php';

$user = App\Auth::require('admin');
require __DIR__ . '/../includes/profil_post.php';
$judul = 'Profil';
$area = 'admin';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/profil_body.php';
require __DIR__ . '/../includes/footer.php';
