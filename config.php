<?php

declare(strict_types=1);

// Pengaturan database
const DB_HOST = '127.0.0.1';
const DB_NAME = 'kos_abah';
const DB_USER = 'root';
const DB_PASS = '';

// Informasi kontak kos
const KONTAK_NAMA = 'Abah Andung';
const KONTAK_TELEPON = '0896-6653-4469';
const KONTAK_WA = '6289666534469';
const KONTAK_ALAMAT = 'Jl. Ketintang Barat No. 27, Surabaya';

date_default_timezone_set('Asia/Jakarta');

// Base URL otomatis
$root = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$dir  = rtrim(str_replace('\\', '/', __DIR__), '/');
$rootCmp = PHP_OS_FAMILY === 'Windows' ? strtolower($root) : $root;
$dirCmp  = PHP_OS_FAMILY === 'Windows' ? strtolower($dir) : $dir;
$isSubdir = $rootCmp !== '' && ($dirCmp === $rootCmp || str_starts_with($dirCmp, $rootCmp . '/'));
define('BASE_URL', $isSubdir ? substr($dir, strlen($root)) : '');

// Autoload pakai Composer
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    require __DIR__ . '/src/helpers.php';
    spl_autoload_register(function (string $class): void {
        if (!str_starts_with($class, 'App\\')) return;
        $rel = str_replace('\\', '/', substr($class, 4));
        $file = __DIR__ . '/src/' . $rel . '.php';
        if (is_file($file)) require $file;
    });
}

use App\Auth;
use App\Tagihan;

Auth::start();
csrf_verify();

// Sinkronisasi tagihan otomatis
if (Auth::user() && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'logout.php') {
    Tagihan::sinkron();
}
