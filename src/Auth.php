<?php

namespace App;

// Login, sesi, dan pembatasan hak akses
class Auth
{
    private const TIMEOUT = 1800; // sesi berakhir setelah 30 menit tidak aktif
    private static ?array $cache = null;

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_strict_mode', '1');
            $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $isHttps,
            ]);
            session_start();
        }
        if (isset($_SESSION['uid'])) {
            if (time() - ($_SESSION['last'] ?? 0) > self::TIMEOUT) {
                session_unset();
                session_regenerate_id(true);
                $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Sesi berakhir karena tidak aktif. Silakan masuk lagi.'];
            } else {
                $_SESSION['last'] = time();
            }
        }
    }

    public static function attempt(string $email, string $password): string|true
    {
        $u = Database::one('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$u || !password_verify($password, $u['password_hash'])) {
            return 'Email atau kata sandi salah.';
        }
        if ($u['role'] === 'penghuni') {
            $p = Database::one('SELECT status FROM penghuni WHERE id_user = ?', [$u['id_user']]);
            if (!$p || $p['status'] !== 'aktif') {
                return 'Akun ini sudah tidak aktif. Hubungi pemilik kos.';
            }
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id_user'];
        $_SESSION['last'] = time();
        self::$cache = null;
        return true;
    }

    public static function user(): ?array
    {
        if (empty($_SESSION['uid'])) return null;
        if (self::$cache === null) {
            $row = Database::one(
                'SELECT u.id_user, u.nama, u.email, u.role,
                        p.id_penghuni, p.id_kamar, p.nik, p.no_hp, p.tgl_masuk, p.status AS status_penghuni,
                        k.nomor_kamar, k.tipe, k.harga_sewa, k.fasilitas, k.foto
                 FROM users u
                 LEFT JOIN penghuni p ON p.id_user = u.id_user
                 LEFT JOIN kamar k ON k.id_kamar = p.id_kamar
                 WHERE u.id_user = ?',
                [$_SESSION['uid']]
            );
            if (!$row || ($row['role'] === 'penghuni' && $row['status_penghuni'] !== 'aktif')) {
                unset($_SESSION['uid'], $_SESSION['last']);
                $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Akun ini sudah tidak aktif. Hubungi pemilik kos.'];
                self::$cache = null;
                return null;
            }
            self::$cache = $row;
        }
        return self::$cache;
    }

    // pengguna login dengan peran tertentu
    public static function require(string $role): array
    {
        $u = self::user();
        if (!$u) {
            if (empty($_SESSION['flash'])) {
                flash('warning', 'Silakan masuk terlebih dahulu.');
            }
            redirect('login.php');
        }
        if ($u['role'] !== $role) {
            http_response_code(403);
            exit('<h3>Akses ditolak</h3><p>Halaman ini bukan untuk peran Anda. <a href="' . url('') . '">Kembali</a></p>');
        }
        return $u;
    }

    public static function logout(): void
    {
        self::$cache = null;
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
