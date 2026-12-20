# Kos Abah Andung - Sistem Manajemen Kos

UAS Pemrograman Web (D4 MI). PHP native (tanpa framework) + MySQL + Composer.

## Cara menjalankan (XAMPP)
1. Salin folder ini ke `C:\xampp\htdocs\kos-abah`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`) lalu **Import** file `database/kos_abah.sql` (database `kos_abah` dibuat otomatis).
4. Buka terminal di folder proyek, jalankan: `composer install` (memasang Dompdf untuk PDF).
5. Buka `http://localhost/kos-abah/`.

Jika pengaturan database berbeda, ubah `config.php` (DB_HOST, DB_NAME, DB_USER, DB_PASS).

## Akun demo
| Peran | Email | Kata sandi |
|---|---|---|
| Admin (Pemilik) | admin@kosabah.test | admin123 |
| Penghuni | akbar@email.com | kos12345 |

Penghuni lain: rizky@, salsa@, fajar@, bima@, hendra@, yoga@, ilham@ `email.com` (kata sandi sama: kos12345).

## Struktur
```
index.php, login.php, logout.php   halaman publik & autentikasi
admin/      dashboard, kamar, penghuni, tagihan (+verifikasi), keluhan, laporan, kuitansi, profil
penghuni/   dashboard, tagihan (+upload bukti), kamar, keluhan, profil
src/        class PHP (autoload Composer PSR-4): Database, Auth, Kamar, Tagihan, Laporan, Pdf + helpers.php
includes/   header, footer, isi profil
assets/     css, js, img
database/   kos_abah.sql (skema + data dummy)
uploads/    bukti pembayaran & foto keluhan
```

## Pemetaan kebutuhan (proposal)
- FR-01..03 landing page: `index.php`
- FR-04..07 login/hak akses/sandi: `login.php`, `src/Auth.php`, `includes/profil_*.php`, `admin/penghuni.php` (reset sandi)
- FR-08..11 kamar: `admin/kamar*.php`, status otomatis di `src/Kamar.php`
- FR-12..15 penghuni: `admin/penghuni*.php`, `penghuni/kamar.php`
- FR-16..23 tagihan & pembayaran: `src/Tagihan.php` (terbit otomatis & Terlambat), `admin/tagihan.php`, `penghuni/tagihan.php`, `admin/kuitansi.php`
- FR-24..26 keluhan: `penghuni/keluhan.php`, `admin/keluhan.php`
- FR-27..29 dashboard & laporan: `admin/dashboard.php`, `admin/laporan*.php`

## Catatan
- Tagihan bulanan diterbitkan otomatis (tanggal jatuh tempo 25) setiap ada yang membuka sistem; XAMPP tidak punya cron.
- Kata sandi disimpan dengan `password_hash`, query memakai PDO prepared statement, form memakai token CSRF, sesi berakhir setelah 30 menit tidak aktif.
- Foto kamar dapat dipilih di menu admin `Kamar` > `Ubah`; file tersedia di `assets/img/kamar-*.jpg`.
