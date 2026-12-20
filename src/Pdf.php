<?php
namespace App;

/** Pembuat PDF memakai Dompdf (paket Composer). Jika belum terpasang, tampilkan halaman cetak biasa. */
class Pdf
{
    public static function render(string $html, string $filename): void
    {
        if (class_exists(\Dompdf\Dompdf::class)) {
            $pdf = new \Dompdf\Dompdf();
            $pdf->loadHtml($html);
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();
            $pdf->stream($filename, ['Attachment' => false]);
            return;
        }
        echo '<div style="background:#F9F2DF;padding:10px;font-family:sans-serif;font-size:13px">'
            . 'Dompdf belum terpasang. Jalankan <code>composer install</code> agar berkas bisa diunduh sebagai PDF. '
            . 'Sementara ini gunakan Ctrl+P, lalu pilih Simpan sebagai PDF.</div>' . $html;
    }
}
