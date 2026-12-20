<?php
namespace App;

/** Logika status kamar (Kosong/Terisi) otomatis. */
class Kamar
{
    public static function syncStatus(int $idKamar): void
    {
        Database::exec(
            "UPDATE kamar k SET status = IF(
                (SELECT COUNT(*) FROM penghuni p WHERE p.id_kamar = k.id_kamar AND p.status = 'aktif') >= k.kapasitas,
                'terisi', 'kosong')
             WHERE k.id_kamar = ?",
            [$idKamar]
        );
    }

    public static function kosong(): array
    {
        return Database::all("SELECT * FROM kamar WHERE status = 'kosong' ORDER BY nomor_kamar");
    }
}
