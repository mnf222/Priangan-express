<?php

namespace Database\Seeders;

use App\Models\Paket;
use App\Models\PaketRiwayat;
use App\Models\TarifZona;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeder DATA DEMO (terpisah dari impor CSV). Jalankan SETELAH impor CSV:
 *     php artisan db:seed --class=DemoSeeder
 *
 * Menyiapkan satu keadaan: kurir KUR-01 membawa tepat 20 paket berstatus Dikirim,
 * sehingga penugasan paket ke-21 bisa diuji langsung saat demo. KUR-02 disiapkan kosong.
 *
 * Aman dijalankan berulang: paket demo dicari lewat nomor resi, tidak digandakan.
 */
class DemoSeeder extends Seeder
{
    private const TANGGAL = '2026-11-01';
    private const AWALAN_RESI = 'PKE-261101-';

    public function run(): void
    {
        $admin = User::where('peran', 'admin')->orderBy('id')->first();

        if (! $admin) {
            throw new RuntimeException('Akun Admin belum ada. Jalankan dulu: php artisan db:seed');
        }

        $kur01 = $this->kurir('KUR-01', 'Kurir Demo 01', '081200000001');
        $this->kurir('KUR-02', 'Kurir Demo 02', '081200000002');

        $tarif = (int) (TarifZona::find('Zona 1')?->harga_per_kg ?? 8000);

        for ($i = 1; $i <= 20; $i++) {
            $paket = Paket::firstOrCreate(
                ['no_resi' => self::AWALAN_RESI . str_pad((string) (9000 + $i), 4, '0', STR_PAD_LEFT)],
                [
                    'nama_pengirim' => 'Toko Demo',
                    'telepon_pengirim' => '081355500000',
                    'nama_penerima' => "Penerima Demo {$i}",
                    'telepon_penerima' => '0812345' . str_pad((string) (6000 + $i), 4, '0', STR_PAD_LEFT),
                    'alamat_penerima' => "Jl. Demo No. {$i}, Bandung",
                    'kota_tujuan' => 'Bandung',
                    'zona_tujuan' => 'Zona 1',
                    'zona_manual' => false,
                    'berat_kg' => 1,
                    'berat_tagih' => 1,
                    'tarif_per_kg' => $tarif,
                    'total_ongkir' => $tarif,
                    'jenis_layanan' => 'Reguler',
                    'status' => Paket::DIKIRIM,
                    'is_cod' => $i % 2 === 0, // separuh paket COD
                    'nilai_cod' => $i % 2 === 0 ? 100000 : 0,
                    'biaya_cod' => $i % 2 === 0 ? 2000 : 0,
                    'tanggal_masuk' => self::TANGGAL,
                    'user_id' => $admin->id,
                    'kurir_id' => $kur01->id,
                ]
            );

            if ($paket->wasRecentlyCreated) {
                foreach ([
                    [Paket::DITERIMA, 'Paket didaftarkan di loket', $admin],
                    [Paket::TRANSIT, 'Paket diteruskan ke transit', $admin],
                    [Paket::DIKIRIM, "Ditugaskan ke kurir {$kur01->name} ({$kur01->kode_user})", $admin],
                ] as [$status, $catatan, $pelaku]) {
                    PaketRiwayat::create([
                        'paket_id' => $paket->id,
                        'status' => $status,
                        'keterangan' => $catatan,
                        'user_id' => $pelaku->id,
                    ]);
                }
            }
        }

        $jumlah = Paket::where('kurir_id', $kur01->id)->where('status', Paket::DIKIRIM)->count();

        if ($jumlah !== 20) {
            $this->command?->warn("KUR-01 membawa {$jumlah} paket Dikirim (seharusnya 20). Periksa data lain yang ditugaskan ke KUR-01.");
        } else {
            $this->command?->info('Demo siap: KUR-01 membawa tepat 20 paket Dikirim.');
        }
    }

    private function kurir(string $kode, string $nama, string $telepon): User
    {
        return User::firstOrCreate(
            ['kode_user' => $kode],
            [
                'name' => $nama,
                'email' => strtolower($kode) . '@kurir.local',
                'password' => 'kurir123', // password sementara; wajib diganti saat login pertama
                'telepon' => $telepon,
                'peran' => 'kurir',
                'aktif' => true,
                'wajib_ganti_password' => true,
            ]
        );
    }
}
