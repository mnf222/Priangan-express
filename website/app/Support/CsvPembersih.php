<?php

namespace App\Support;

use DateTime;
use Generator;

/**
 * Fungsi-fungsi kecil untuk membersihkan data CSV dari klien (butir 10).
 * Sengaja dibuat sebagai fungsi murni (tanpa database) agar mudah dibaca dan diuji.
 */
class CsvPembersih
{
    /**
     * Baca CSV baris demi baris sebagai array berkunci nama kolom (huruf kecil, spasi -> underscore).
     * Pemisah (koma, titik koma, atau tab) dan encoding (UTF-8 / Windows-1252) dideteksi otomatis.
     *
     * @return Generator<int, array<string, string>>
     */
    public static function baca(string $path): Generator
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new \RuntimeException("File tidak dapat dibuka: {$path}");
        }

        try {
            $barisPertama = (string) fgets($handle);
            rewind($handle);

            // Pemisah = karakter yang paling sering muncul di baris judul
            $pemisah = ',';
            $terbanyak = -1;

            foreach ([',', ';', "\t"] as $kandidat) {
                $jumlah = substr_count($barisPertama, $kandidat);

                if ($jumlah > $terbanyak) {
                    $terbanyak = $jumlah;
                    $pemisah = $kandidat;
                }
            }

            $header = null;

            while (($kolom = fgetcsv($handle, 0, $pemisah, '"', '')) !== false) {
                $kolom = array_map([self::class, 'utf8'], $kolom);

                if ($header === null) {
                    $kolom[0] = preg_replace('/^\xEF\xBB\xBF/', '', $kolom[0]); // buang BOM
                    $header = array_map([self::class, 'kunciHeader'], $kolom);
                    continue;
                }

                if (count(array_filter($kolom, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue; // baris kosong
                }

                $kolom = array_pad($kolom, count($header), '');
                yield array_combine($header, array_slice($kolom, 0, count($header)));
            }
        } finally {
            fclose($handle);
        }
    }

    /** Ambil nilai pertama yang tidak kosong dari beberapa kemungkinan nama kolom. */
    public static function ambil(array $baris, array $alias): ?string
    {
        foreach ($alias as $nama) {
            $nilai = trim((string) ($baris[$nama] ?? ''));

            if ($nilai !== '') {
                return $nilai;
            }
        }

        return null;
    }

    /** "bUdI   SANTOSO" -> "Budi Santoso" */
    public static function namaRapi(?string $nama): string
    {
        $nama = trim((string) preg_replace('/\s+/', ' ', (string) $nama));

        return mb_convert_case($nama, MB_CASE_TITLE, 'UTF-8');
    }

    /** Nomor resi dibandingkan tanpa spasi dan tanpa membedakan huruf besar/kecil. */
    public static function resi(?string $resi): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $resi));
    }

    /** Berat dalam kg; kosong, 0, atau bukan angka -> null (artinya "perlu verifikasi"). */
    public static function berat(?string $nilai): ?float
    {
        $nilai = preg_replace('/[^0-9,.]/', '', (string) $nilai);

        if ($nilai === '' || $nilai === null) {
            return null;
        }

        if (str_contains($nilai, ',') && str_contains($nilai, '.')) {
            $nilai = str_replace('.', '', $nilai); // "1.234,5" -> "1234,5"
        }

        $angka = (float) str_replace(',', '.', $nilai);

        return $angka > 0 ? $angka : null;
    }

    /** Hanya digit: "Rp 150.000" -> 150000 */
    public static function angka(?string $nilai): int
    {
        return (int) preg_replace('/\D+/', '', (string) $nilai);
    }

    /** Terima beberapa format tanggal; hasil "Y-m-d" atau null. */
    public static function tanggal(?string $nilai): ?string
    {
        $nilai = trim((string) $nilai);

        if ($nilai === '') {
            return null;
        }

        $nilai = preg_split('/[ T]/', $nilai)[0]; // buang jam

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'd.m.Y', 'j/n/Y', 'j-n-Y', 'd/m/y', 'd-m-y'] as $format) {
            $tanggal = DateTime::createFromFormat('!' . $format, $nilai);
            $galat = DateTime::getLastErrors();

            if ($tanggal && (! $galat || ($galat['warning_count'] === 0 && $galat['error_count'] === 0))) {
                return $tanggal->format('Y-m-d');
            }
        }

        return null;
    }

    public static function kunciHeader(string $header): string
    {
        return preg_replace('/[\s\-]+/', '_', strtolower(trim($header)));
    }

    private static function utf8(?string $nilai): string
    {
        $nilai = (string) $nilai;

        return mb_check_encoding($nilai, 'UTF-8') ? $nilai : mb_convert_encoding($nilai, 'UTF-8', 'Windows-1252');
    }
}
