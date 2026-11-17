<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\ImporCsv;
use App\Models\TarifZona;
use Illuminate\Support\Facades\File;

class ImporDataCsvSeeder extends Seeder
{
    protected WilayahService $wilayah;

    public function run(ImporCsv $importer)
    {
        $this->command->info('Memulai seeding data master dan CSV Priangan Kilat Express...');

        // 1. Pastikan Tarif Zona Master diisi dulu dari master_zona_tarif.csv atau secara langsung
        $fileZona = database_path('csv/master_zona_tarif.csv');
        if (File::exists($fileZona)) {
            $this->command->info('Mengimpor master zona tarif...');
            foreach (\App\Support\CsvPembersih::baca($fileZona) as $baris) {
                $zonaNum = \App\Support\CsvPembersih::angka($baris['zona'] ?? 1);
                TarifZona::updateOrCreate(
                    ['zona' => 'Zona ' . $zonaNum],
                    ['harga_per_kg' => (int) ($baris['tarif_per_kg'] ?? 8000)]
                );
            }
        }

        // 2. Impor Kurir dari kurir.csv
        $fileKurir = database_path('csv/kurir.csv');
        if (File::exists($fileKurir)) {
            $this->command->info('Mengimpor data kurir...');
            $importer->kurir($fileKurir);
        }

        // 3. Impor Pelanggan dari pelanggan.csv
        $filePelanggan = database_path('csv/pelanggan.csv');
        if (File::exists($filePelanggan)) {
            $this->command->info('Mengimpor data pelanggan...');
            $importer->pelanggan($filePelanggan);
        }

        // 4. Impor Paket Historis dari paket_historis.csv
        $filePaket = database_path('csv/paket_historis.csv');
        if (File::exists($filePaket)) {
            $this->command->info('Mengimpor data paket historis...');
            $importer->paket($filePaket);
        }

        $this->command->info('Seeding data CSV selesai dengan sukses!');
    }
}