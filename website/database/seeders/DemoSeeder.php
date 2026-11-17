<?php

namespace Database\Seeders;

use App\Models\Paket;
use App\Models\PaketRiwayat;
use App\Models\TarifZona;
use App\Models\User;
use App\Support\Biaya;
use App\Support\CsvPembersih;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeder DATA DEMO (terpisah dari impor CSV). Jalankan SETELAH impor CSV:
 *     php artisan db:seed --class=DemoSeeder
 *
 * Satu keadaan yang disiapkan: kurir (KUR-02, dari seed_paket_dikirim.csv) membawa TEPAT 20 paket
 * berstatus Dikirim, supaya penugasan paket ke-21 bisa diuji langsung saat demo.
 *
 * Paket Dikirim milik kurir itu dari impor CSV ikut dihitung; seeder hanya menambah selisihnya
 * sampai 20 dan tidak menghapus data impor. Aman dijalankan berulang: paket demo dicari lewat
 * nomor resi (PKE-261101-9001 dst.), tidak digandakan.
 */
class DemoSeeder extends Seeder
{
    private const BATAS = 20;
    private const TANGGAL = '2026-11-01';
    private const AWALAN_RESI = 'PKE-261101-';

    public function run(): void
    {
        $admin = User::where('peran', 'admin')->orderBy('id')->first();

        if (! $admin) {
            throw new RuntimeException('Akun Admin belum ada. Jalankan dulu: php artisan db:seed');
        }

        $berkas = database_path('data/seed_paket_dikirim.csv');

        if (! is_file($berkas)) {
            throw new RuntimeException("File {$berkas} tidak ditemukan.");
        }

        $baris = iterator_to_array(CsvPembersih::baca($berkas), false);

        if ($baris === []) {
            throw new RuntimeException('seed_paket_dikirim.csv kosong.');
        }

        $kode = strtoupper(trim((string) ($baris[0]['kode_kurir'] ?? 'KUR-02')));
        $kurir = $this->kurir($kode);

        // Paket Dikirim milik kurir ini yang BUKAN paket demo (mis. dari impor paket historis).
        $awal = self::AWALAN_RESI . '9';
        $lain = Paket::where('kurir_id', $kurir->id)
            ->where('status', Paket::DIKIRIM)
            ->where('no_resi', 'not like', $awal . '%')
            ->count();

        $perlu = max(0, self::BATAS - $lain);

        foreach (array_slice($baris, 0, $perlu) as $i => $b) {
            $this->buatPaket($i + 1, $b, $kurir, $admin);
        }

        $jumlah = Paket::where('kurir_id', $kurir->id)->where('status', Paket::DIKIRIM)->count();

        if ($jumlah === self::BATAS) {
            $this->command?->info("Demo siap: {$kode} membawa tepat 20 paket Dikirim.");
        } else {
            $this->command?->warn("{$kode} membawa {$jumlah} paket Dikirim (seharusnya 20). Periksa data yang ditugaskan ke kurir ini.");
        }
    }

    /** Paket demo dicari lewat resi; bila sudah ada, dibiarkan apa adanya (status mungkin sudah diuji). */
    private function buatPaket(int $urut, array $b, User $kurir, User $admin): void
    {
        $zona = TarifZona::find('Zona ' . (int) ($b['zona'] ?? 1)) ?? TarifZona::orderBy('zona')->firstOrFail();
        $berat = (float) str_replace(',', '.', (string) ($b['berat_kg'] ?? 1)) ?: 1;
        $beratTagih = Biaya::beratTagih($berat);
        $layanan = strcasecmp((string) ($b['layanan'] ?? ''), 'Express') === 0 ? 'Express' : 'Reguler';
        $tarif = (int) $zona->harga_per_kg;
        $ongkir = Biaya::ongkir($tarif, $beratTagih, $layanan);
        $resi = self::AWALAN_RESI . str_pad((string) (9000 + $urut), 4, '0', STR_PAD_LEFT);

        $paket = Paket::firstOrCreate(['no_resi' => $resi], [
            'nama_pengirim' => 'Toko Demo',
            'telepon_pengirim' => '081355500000',
            'nama_penerima' => $b['penerima'] ?? "Penerima Demo {$urut}",
            'telepon_penerima' => $b['telepon_penerima'] ?? '081234567000',
            'alamat_penerima' => $b['alamat_penerima'] ?? '-',
            'kota_tujuan' => $b['kota_tujuan'] ?? 'Bandung',
            'zona_tujuan' => $zona->zona,
            'zona_manual' => false,
            'berat_kg' => $berat,
            'berat_tagih' => $beratTagih,
            'tarif_per_kg' => $tarif,
            'total_ongkir' => $ongkir,
            'jenis_layanan' => $layanan,
            'status' => Paket::DIKIRIM,
            'is_cod' => false,
            'nilai_cod' => 0,
            'biaya_cod' => 0,
            'tanggal_masuk' => self::TANGGAL,
            'user_id' => $admin->id,
            'kurir_id' => $kurir->id,
        ]);

        if ($paket->wasRecentlyCreated) {
            foreach ([
                [Paket::DITERIMA, 'Paket didaftarkan di loket'],
                [Paket::TRANSIT, 'Paket diteruskan ke transit'],
                [Paket::DIKIRIM, "Ditugaskan ke kurir {$kurir->name} ({$kurir->kode_user})"],
            ] as [$status, $catatan]) {
                PaketRiwayat::create([
                    'paket_id' => $paket->id,
                    'status' => $status,
                    'keterangan' => $catatan,
                    'user_id' => $admin->id,
                ]);
            }
        }
    }

    /** Kurir dari impor CSV dipakai apa adanya; dibuat hanya bila impor belum dijalankan. */
    private function kurir(string $kode): User
    {
        return User::firstOrCreate(
            ['kode_user' => $kode],
            [
                'name' => 'Kurir ' . $kode,
                'email' => strtolower($kode) . '@kurir.local',
                'password' => 'kurir123', // password sementara; wajib diganti saat login pertama
                'peran' => 'kurir',
                'aktif' => true,
                'wajib_ganti_password' => true,
            ]
        );
    }
}
