<?php

namespace App\Services;

use App\Models\TarifZona;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WilayahService
{
    /**
     * Nomor zona dari API Pusat Wilayah, atau null jika API mati / timeout / kota tidak dikenali.
     * Tidak pernah melempar exception, supaya form tidak error 500 (butir 11).
     */
    public function cariNomorZona(string $kota): ?int
    {
        $kota = trim($kota);
        $url = config('wilayah.url');

        if ($kota === '' || ! $url) {
            return null;
        }

        try {
            $res = Http::timeout(5)
                ->acceptJson()
                ->withHeaders(['X-API-Key' => (string) config('wilayah.key')])
                ->get(rtrim($url, '/') . '/wilayah', ['kota' => $kota]);

            if (! $res->successful()) {
                Log::warning('API wilayah status ' . $res->status() . ' untuk kota ' . $kota);

                return null;
            }

            $zona = $res->json('zona');

            return is_numeric($zona) && (int) $zona > 0 ? (int) $zona : null;
        } catch (\Throwable $e) {
            Log::warning('API wilayah gagal: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Petakan nomor zona dari API ke baris tarif_zonas ("Zona 1" atau "1").
     */
    public function cariZona(string $kota): ?TarifZona
    {
        $nomor = $this->cariNomorZona($kota);

        if ($nomor === null) {
            return null;
        }

        return TarifZona::whereIn('zona', ["Zona {$nomor}", (string) $nomor])->first();
    }
}
