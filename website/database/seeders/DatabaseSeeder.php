<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder dasar: akun Admin dan Manajer + tarif zona awal.
 * Dijalankan: php artisan db:seed
 * (Seeder data demo terpisah: lihat DemoSeeder.)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AkunUjiSeeder::class,
            TarifZonaSeeder::class,
        ]);
    }
}
