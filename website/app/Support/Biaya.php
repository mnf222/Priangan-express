<?php

namespace App\Support;

/**
 * Perhitungan biaya sesuai Lampiran A soal UKK. Semua dihitung di server.
 */
class Biaya
{
    public const EXPRESS_PERSEN = 50;   // Express: tarif +50%
    public const COD_PERSEN = 2;        // Biaya COD 2% dari nilai COD
    public const COD_MINIMUM = 2000;    // minimum biaya COD Rp2.000

    /** Dibulatkan ke atas per kg, minimum 1 kg. */
    public static function beratTagih(float $beratKg): int
    {
        return max(1, (int) ceil(round($beratKg, 2)));
    }

    public static function ongkir(int $tarifPerKg, int $beratTagih, string $layanan): int
    {
        $dasar = $tarifPerKg * $beratTagih;

        if ($layanan === 'Express') {
            return (int) round($dasar * (100 + self::EXPRESS_PERSEN) / 100);
        }

        return $dasar;
    }

    public static function biayaCod(int $nilaiCod): int
    {
        if ($nilaiCod <= 0) {
            return 0;
        }

        return max(self::COD_MINIMUM, (int) round($nilaiCod * self::COD_PERSEN / 100));
    }
}
