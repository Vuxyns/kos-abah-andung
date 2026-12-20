<?php
// Fungsi bantu global (di-load otomatis oleh Composer).

const NAMA_BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(?string $path = ''): string
{
    return BASE_URL . '/' . ltrim((string) $path, '/');
}

function rupiah($n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

function tgl(?string $d, bool $singkat = false): string
{
    if (!$d) return '-';
    $t = strtotime($d);
    if ($t === false) return '-';
    $bulan = NAMA_BULAN[(int) date('n', $t)];
    if ($singkat) $bulan = substr($bulan, 0, 3);
    return date('d', $t) . ' ' . $bulan . ' ' . date('Y', $t);
}

function periode_label(?string $p): string
{
    if (!$p || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p)) {
        return (string) ($p ?? '-');
    }
    [$y, $m] = explode('-', $p);
    return NAMA_BULAN[(int) $m] . ' ' . $y;
}

/** Badge status berwarna lembut sesuai style guide. */
function badge(string $status): string
{
    $map = [
        'lunas' => ['Lunas', 'success'],
        'valid' => ['Valid', 'success'],
        'selesai' => ['Selesai', 'success'],
        'aktif' => ['Aktif', 'success'],
        'tersedia' => ['Tersedia', 'success'],
        'belum_bayar' => ['Belum Bayar', 'warning'],
        'diproses' => ['Diproses', 'warning'],
        'terisi' => ['Terisi', 'warning'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi', 'info'],
        'menunggu' => ['Menunggu', 'info'],
        'baru' => ['Baru', 'info'],
        'kosong' => ['Kosong', 'success'],
        'terlambat' => ['Terlambat', 'danger'],
        'ditolak' => ['Ditolak', 'danger'],
        'nonaktif' => ['Nonaktif', 'muted'],
    ];
    [$label, $tone] = $map[$status] ?? [$status, 'muted'];
    $cek = $status === 'lunas' ? '<i data-lucide="check"></i>' : '';
    return '<span class="badge badge-' . $tone . '">' . $cek . e($label) . '</span>';
}

/** Ikon Lucide untuk sebuah fasilitas kamar. */
function ikon_fasilitas(string $nama): string
{
    $n = strtolower($nama);
    return match (true) {
        str_contains($n, 'wifi') => 'wifi',
        (bool) preg_match('/\bac\b/', $n) => 'air-vent',
        str_contains($n, 'tv') => 'tv',
        str_contains($n, 'mandi') => 'bath',
        str_contains($n, 'kasur') => 'bed-double',
        str_contains($n, 'meja') => 'lamp-desk',
        str_contains($n, 'lemari') => 'archive',
        str_contains($n, 'kipas') => 'fan',
        default => 'check',
    };
}

/** Ikon Lucide untuk kategori keluhan. */
function ikon_keluhan(string $kategori): string
{
    return match ($kategori) {
        'Fasilitas' => 'wrench',
        'Listrik' => 'zap',
        'Air' => 'droplets',
        'Kebersihan' => 'sparkles',
        'Keamanan' => 'shield-check',
        default => 'message-circle',
    };
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $to): never
{
    header('Location: ' . (str_starts_with($to, 'http') ? $to : url($to)));
    exit;
}

function post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

// CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            http_response_code(413);
            exit('Ukuran berkas terlalu besar untuk diproses server. Gunakan berkas maksimal 2 MB.');
        }
        if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
            http_response_code(419);
            exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}

/**
 * Unggah berkas dengan validasi tipe dan ukuran.
 * @return string|null path relatif (mis. uploads/bukti/abc.jpg), null jika tidak ada berkas
 * @throws RuntimeException jika berkas tidak valid
 */
function upload_file(string $field, string $folder, array $ext = ['jpg', 'jpeg', 'png', 'pdf'], int $maxMb = 2): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Berkas gagal diunggah. Coba lagi.');
    if ($f['size'] > $maxMb * 1024 * 1024) throw new RuntimeException("Ukuran berkas maksimal {$maxMb} MB.");

    $e = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $mimeMap = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'pdf'  => ['application/pdf'],
    ];
    if (!in_array($e, $ext, true) || !isset($mimeMap[$e]) || !in_array($mime, $mimeMap[$e], true)) {
        throw new RuntimeException('Format berkas harus ' . strtoupper(implode(', ', $ext)) . '.');
    }

    $dirAbs = dirname(__DIR__) . '/uploads/' . $folder;
    if (!is_dir($dirAbs) && !mkdir($dirAbs, 0775, true)) {
        throw new RuntimeException('Folder unggahan tidak bisa dibuat. Periksa izin folder.');
    }
    $name = bin2hex(random_bytes(8)) . '.' . $e;
    if (!move_uploaded_file($f['tmp_name'], $dirAbs . '/' . $name)) {
        throw new RuntimeException('Gagal menyimpan berkas yang diunggah. Coba lagi.');
    }
    return 'uploads/' . $folder . '/' . $name;
}

// Hitung penghuni aktif dalam kamar
function kapasitas_tersisa(int $idKamar, int $kecualiPenghuni = 0): int
{
    $k = App\Database::one('SELECT kapasitas FROM kamar WHERE id_kamar = ?', [$idKamar]);
    if (!$k) return 0;
    $n = (int) App\Database::value("SELECT COUNT(*) FROM penghuni WHERE id_kamar = ? AND status = 'aktif' AND id_penghuni <> ?", [$idKamar, $kecualiPenghuni]);
    return (int) $k['kapasitas'] - $n;
}
