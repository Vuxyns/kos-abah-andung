<?php
require __DIR__ . '/../config.php';

use App\Auth;
use App\Database as DB;

Auth::require('admin');
$t = DB::one(
    "SELECT t.*, u.nama, k.nomor_kamar, k.tipe FROM tagihan t
     JOIN penghuni p ON p.id_penghuni=t.id_penghuni JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar
     WHERE t.id_tagihan = ? AND t.status = 'lunas'",
    [(int) ($_GET['id'] ?? 0)]
);
if (!$t) {
    http_response_code(404);
    exit('Kuitansi hanya tersedia untuk tagihan yang sudah lunas.');
}
require __DIR__ . '/../includes/kuitansi_pdf.php';
