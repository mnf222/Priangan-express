<?php

namespace Database\Seeders;

use App\Models\TarifZona;
use Illuminate\Database\Seeder;

class TarifZonaSeeder extends Seeder
{
    /**
     * Tarif awal sesuai dokumen klien:
     * Zona 1 (Bandung Raya) Rp8.000/kg, Zona 2 (Jawa Barat lainnya) Rp12.000/kg,
     * Zona 3 (luar Jawa Barat) Rp20.000/kg.
     */
    public function run(): void
    {
        foreach (['Zona 1' => 8000, 'Zona 2' => 12000, 'Zona 3' => 20000] as $zona => $harga) {
            TarifZona::updateOrCreate(['zona' => $zona], ['harga_per_kg' => $harga]);
        }
    }
}
