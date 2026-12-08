<?php

namespace App\Helpers;

/**
 * Biaya Virtual Account Fintar yang dibebankan ke pembeli.
 *
 * Tarif Fintar: Rp5.000 per pembayaran berhasil untuk total sampai
 * Rp1.000.000, dan 1% dari total untuk total di atas Rp1.000.000. Biaya
 * dipotong Fintar dari dana yang masuk, jadi nominal yang ditagihkan ke
 * pembeli dihitung gross up: total tagihan dikurangi potongan Fintar
 * harus sama persis dengan harga produk / nominal yang dijual.
 */
class VaFeeHelper
{
    /**
     * Potongan Fintar atas suatu total tagihan.
     */
    public static function feeForTotal(int $total): int
    {
        if ($total > 1000000) {
            return (int) ceil($total * 0.01);
        }

        return 5000;
    }

    /**
     * Hitung biaya dan total tagihan dari harga dasar.
     *
     * @return array{fee: int, total: int}
     */
    public static function grossUp(int $base): array
    {
        if ($base <= 0) {
            return ['fee' => 0, 'total' => $base];
        }

        $total = $base + 5000;
        if ($total > 1000000) {
            $total = (int) ceil($base / 0.99);
        }

        // Koreksi pembulatan: total terkecil yang bersihnya >= harga dasar.
        while ($total - self::feeForTotal($total) < $base) {
            $total++;
        }
        while ($total > 1 && ($total - 1) - self::feeForTotal($total - 1) >= $base) {
            $total--;
        }

        return ['fee' => $total - $base, 'total' => $total];
    }

    /**
     * Biaya saja dari harga dasar.
     */
    public static function feeForBase(int $base): int
    {
        return self::grossUp($base)['fee'];
    }
}
