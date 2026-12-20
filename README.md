# Kos Abah Andung - Sistem Manajemen Kos

UAS Pemrograman Web (D4 MI). PHP native (tanpa framework) + MySQL + Composer.

## Prasyarat

- PHP >= 8.0 (ekstensi: `pdo_mysql`, `mbstring`, `fileinfo`, `dom`, `gd` untuk Dompdf)
- MySQL / MariaDB (mis. XAMPP)
- Composer

## Cara menjalankan (XAMPP)

1. Salin folder ini ke `C:\xampp\htdocs\kos-abah`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`) lalu **Import** file `database/kos_abah.sql` (database `kos_abah` dibuat otomatis).
4. Buka terminal di folder proyek, jalankan: `composer install` (memasang Dompdf untuk PDF dan menghasilkan `composer.lock` — ikut sertakan `composer.lock` saat push ke GitHub, sementara `vendor/` tetap di-ignore).
5. Buka `http://localhost/kos-abah/`.

Jika pengaturan database atau nomor kontak berbeda, ubah konstanta di `config.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `KONTAK_*`).

## Akun demo

| Peran               | Email              | Kata sandi |
| ------------------- | ------------------ | ---------- |
| Admin (Pemilik)     | admin@kosabah.test | admin123   |
| Penghuni (aktif)    | akbar@email.com    | kos12345   |
| Penghuni (nonaktif) | satria@email.com   | kos12345   |

Penghuni aktif lain (kata sandi sama: `kos12345`): `rizky@email.com`, `salsa@email.com`, `fajar@email.com`, `bima@email.com`, `hendra@email.com`, `yoga@email.com`, `ilham@email.com`.

> Catatan keamanan: kata sandi bawaan `kos12345` hanya untuk kebutuhan demo/UAS. Wajib diganti sebelum digunakan di lingkungan produksi.

## Struktur
