<?php

namespace App;

/** Data laporan bulanan (dipakai halaman laporan dan ekspor PDF). */
class Laporan
{
    public static function data(string $bulan): array
    {
        $bayar = Database::all(
            "SELECT pb.*, t.periode, u.nama, k.nomor_kamar FROM pembayaran pb
             JOIN tagihan t ON t.id_tagihan=pb.id_tagihan JOIN penghuni p ON p.id_penghuni=t.id_penghuni
             JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar
             WHERE pb.status_verifikasi='valid' AND DATE_FORMAT(pb.tgl_bayar,'%Y-%m') = ? ORDER BY pb.tgl_bayar",
            [$bulan]
        );
        $tunggak = Database::all(
            "SELECT t.*, u.nama, k.nomor_kamar FROM tagihan t
             JOIN penghuni p ON p.id_penghuni=t.id_penghuni JOIN users u ON u.id_user=p.id_user JOIN kamar k ON k.id_kamar=p.id_kamar
             WHERE (t.status = 'terlambat' OR (t.status = 'belum_bayar' AND t.jatuh_tempo < ?))
               AND t.periode <= ?
             ORDER BY t.periode, k.nomor_kamar",
            [date('Y-m-d'), $bulan]
        );
        return ['bayar' => $bayar, 'tunggak' => $tunggak, 'total' => array_sum(array_column($bayar, 'nominal'))];
    }
}
