<?php

namespace App\Helpers;

/**
 * Biaya QRIS Fintar yang dibebankan ke pembeli.
 *
 * Tarif Fintar: 0,7% + Rp250 per pembayaran berhasil untuk total sampai
 * Rp250.000, dan 0,7% + Rp700 untuk total di atas Rp250.000. Biaya dipotong
 * Fintar dari dana yang masuk, jadi nominal yang ditagihkan ke pembeli
 * dihitung gross up: total tagihan dikurangi potongan Fintar harus sama
 * persis dengan harga produk / nominal saldo yang dijual.
 */
class QrisFeeHelper
{
    /**
     * Potongan Fintar atas suatu total tagihan.
     */
    public static function feeForTotal(int $total): int
    {
        $flat = $total > 250000 ? 700 : 250;

        return (int) ceil($total * 0.007) + $flat;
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

        $total = (int) ceil(($base + 250) / 0.993);
        if ($total > 250000) {
            $total = (int) ceil(($base + 700) / 0.993);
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
