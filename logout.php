<?php
require __DIR__ . '/config.php';

use App\Auth;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  $u = Auth::user();
  redirect($u ? ($u['role'] === 'admin' ? 'admin/dashboard.php' : 'penghuni/dashboard.php') : 'login.php');
}

Auth::logout();
Auth::start();
flash('success', 'Anda sudah keluar.');
redirect('login.php');
