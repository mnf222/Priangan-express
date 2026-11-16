<?php

namespace App\Support;

class Telepon
{
    /**
     * Ubah ke format lokal 08xxxxxxxxxx (buang spasi, strip, +62 / 62).
     */
    public static function normalisasi(?string $nomor): string
    {
        $digit = preg_replace('/\D+/', '', (string) $nomor);

        if (str_starts_with($digit, '62')) {
            $digit = '0' . substr($digit, 2);
        } elseif ($digit !== '' && ! str_starts_with($digit, '0')) {
            $digit = '0' . $digit;
        }

        return $digit;
    }

    /**
     * Samarkan nomor: 08123456789 -> 0812***789 (4 digit awal + *** + 3 digit akhir).
     * Nomor terlalu pendek disamarkan seluruhnya.
     */
    public static function samarkan(?string $nomor): string
    {
        $lokal = self::normalisasi($nomor);

        if (strlen($lokal) < 8) {
            return '***';
        }

        return substr($lokal, 0, 4) . '***' . substr($lokal, -3);
    }
}
