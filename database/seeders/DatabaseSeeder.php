<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
   public function run(): void
{
    // 1. Buat Data Admin Loket
    \App\Models\User::create([
        'name' => 'Admin Utama',
        'email' => 'admin@pke.com',
        'kode_user' => 'ADM-001',
        'password' => bcrypt('password123'),
        'peran' => 'admin',
        'wajib_ganti_password' => false
    ]);

    // 2. Buat Dummy Tarif Zona
    \App\Models\TarifZona::create(['zona' => 'Zona 1', 'harga_per_kg' => 9000]);
    \App\Models\TarifZona::create(['zona' => 'Zona 2', 'harga_per_kg' => 12000]);
    \App\Models\TarifZona::create(['zona' => 'Zona 3', 'harga_per_kg' => 15000]);
}
}
