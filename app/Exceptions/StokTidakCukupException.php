<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar bila suatu aksi akan membuat stok menjadi minus.
 * Pesannya siap ditampilkan ke pengguna (bahasa Indonesia).
 */
class StokTidakCukupException extends RuntimeException
{
    public static function buat(string $nama, int $stokTersedia, int $jumlahDiminta): self
    {
        return new self(
            "Stok tidak mencukupi untuk {$nama}. Stok tersedia: {$stokTersedia}, "
            . "jumlah diminta: {$jumlahDiminta}. Stok tidak boleh minus, jadi aksi ini ditolak."
        );
    }
}
