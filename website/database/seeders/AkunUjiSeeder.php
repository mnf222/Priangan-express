<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun staf (soal: "Akun Admin dan Manajer disiapkan lewat seeder").
 * Aman dijalankan berulang: akun dicari lewat email, tidak digandakan.
 */
class AkunUjiSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@priangankilat.test'],
            [
                'name' => 'Admin Loket',
                'password' => 'admin12345',
                'peran' => 'admin',
                'aktif' => true,
                'wajib_ganti_password' => false,
            ]
        );

        User::updateOrCreate(
            ['email' => 'manajer@priangankilat.test'],
            [
                'name' => 'Pak Dedi (Manajer)',
                'password' => 'manajer12345',
                'peran' => 'manajer',
                'aktif' => true,
                'wajib_ganti_password' => false,
            ]
        );
    }
}
