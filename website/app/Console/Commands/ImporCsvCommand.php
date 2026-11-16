<?php

namespace App\Console\Commands;

use App\Services\ImporCsv;
use Illuminate\Console\Command;
use Throwable;

class ImporCsvCommand extends Command
{
    protected $signature = 'impor:csv {jenis : pelanggan, kurir, atau paket} {file : lokasi file CSV}';

    protected $description = 'Impor data awal dari CSV klien (pelanggan, kurir, atau paket historis)';

    public function handle(ImporCsv $impor): int
    {
        $jenis = $this->argument('jenis');
        $file = $this->argument('file');

        if (! in_array($jenis, ['pelanggan', 'kurir', 'paket'], true)) {
            $this->error('Jenis harus: pelanggan, kurir, atau paket.');

            return self::FAILURE;
        }

        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        try {
            $hasil = $impor->{$jenis}($file);
        } catch (Throwable $e) {
            $this->error('Impor gagal: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Impor {$jenis} selesai.");
        $this->table(['Ringkasan', 'Jumlah'], collect($hasil)->map(fn ($v, $k) => [str_replace('_', ' ', $k), $v])->values()->all());

        return self::SUCCESS;
    }
}
