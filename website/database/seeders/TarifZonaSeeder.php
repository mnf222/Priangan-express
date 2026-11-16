<?php

namespace Database\Seeders;

use App\Models\TarifZona;
use Illuminate\Database\Seeder;

/**
 * Tarif awal sesuai Lampiran A soal. Aman dijalankan berulang (tidak menggandakan data).
 * Catatan: ini menimpa tarif zona ke nilai awal; jalankan hanya saat setup awal.
 */
class TarifZonaSeeder extends Seeder
{
    public function run(): void
    {
        $tarif = [
            'Zona 1' => 8000,   // Bandung Raya
            'Zona 2' => 12000,  // Jawa Barat lainnya
            'Zona 3' => 20000,  // Luar Jawa Barat
        ];

        foreach ($tarif as $zona => $harga) {
            TarifZona::updateOrCreate(['zona' => $zona], ['harga_per_kg' => $harga]);
        }
    }
}
