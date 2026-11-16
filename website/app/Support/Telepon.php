<?php

namespace App\Support;

class Telepon
{
    /**
     * Validasi (soal): tidak boleh berisi huruf, minimal 10 digit.
     * Format lain (spasi, strip, +62, 62, 08) diterima lalu dirapikan lewat normalisasi().
     */
    public static function valid(?string $nomor): bool
    {
        $nomor = trim((string) $nomor);

        if ($nomor === '' || preg_match('/[^0-9+\-\s().]/', $nomor)) {
            return false;
        }

        $panjang = strlen(self::normalisasi($nomor));

        return $panjang >= 10 && $panjang <= 14;
    }

    /** Aturan validasi Laravel: dipakai di semua form yang menerima nomor telepon. */
    public static function aturan(string $label = ''): \Closure
    {
        return function (string $atribut, mixed $nilai, \Closure $gagal) use ($label): void {
            if (! self::valid(is_string($nilai) ? $nilai : null)) {
                $gagal('Nomor telepon' . ($label !== '' ? " {$label}" : '') . ' tidak valid: tidak boleh berisi huruf dan minimal 10 digit.');
            }
        };
    }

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
