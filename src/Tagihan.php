<?php

namespace App;

/** Logika tagihan: terbit otomatis, status terlambat, pelunasan. */
class Tagihan
{
    /** Dipanggil saat pengguna login: terbitkan tagihan bulan ini & tandai yang lewat jatuh tempo (FR-16, FR-22). */
    public static function sinkron(): void
    {
        $periode = date('Y-m');
        $hariIni = date('Y-m-d');
        $akhirBulan = date('Y-m-t');
        $jatuhTempo = date('Y-m-25');
        $pdo = Database::pdo();

        $aktif = Database::all(
            "SELECT p.id_penghuni, k.harga_sewa
             FROM penghuni p JOIN kamar k ON k.id_kamar = p.id_kamar
             WHERE p.status = 'aktif' AND p.tgl_masuk <= ?",
            [$akhirBulan]
        );
        foreach ($aktif as $row) {
            $pdo->beginTransaction();
            try {
                $inserted = Database::exec(
                    "INSERT IGNORE INTO tagihan (id_penghuni, periode, total, jatuh_tempo, status) VALUES (?,?,?,?, 'belum_bayar')",
                    [$row['id_penghuni'], $periode, $row['harga_sewa'], $jatuhTempo]
                );
                if ($inserted > 0) {
                    Database::exec(
                        'INSERT INTO tagihan_item (id_tagihan, keterangan, nominal) VALUES (?,?,?)',
                        [Database::lastId(), 'Sewa kamar ' . periode_label($periode), $row['harga_sewa']]
                    );
                }
                $pdo->commit();
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }
        }
        Database::exec("UPDATE tagihan SET status = 'terlambat' WHERE status = 'belum_bayar' AND jatuh_tempo < ?", [$hariIni]);
    }

    public static function hitungTotal(int $id): void
    {
        Database::exec(
            'UPDATE tagihan SET total = (SELECT COALESCE(SUM(nominal),0) FROM tagihan_item WHERE id_tagihan = ?) WHERE id_tagihan = ?',
            [$id, $id]
        );
    }

    /** Catat pembayaran tunai yang sudah valid dan tandai tagihan Lunas (FR-18). */
    public static function lunasiTunai(int $id, int $adminId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $t = Database::one('SELECT total, status FROM tagihan WHERE id_tagihan = ? FOR UPDATE', [$id]);
            if (!$t || !in_array($t['status'], ['belum_bayar', 'terlambat'], true)) {
                $pdo->rollBack();
                return false;
            }
            Database::exec(
                "INSERT INTO pembayaran (id_tagihan, id_verifikator, tgl_bayar, nominal, metode, status_verifikasi)
                 VALUES (?,?,?,?,'tunai','valid')",
                [$id, $adminId, date('Y-m-d'), $t['total']]
            );
            Database::exec("UPDATE tagihan SET status = 'lunas' WHERE id_tagihan = ?", [$id]);
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
