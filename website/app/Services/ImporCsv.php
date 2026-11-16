<?php

namespace App\Services;

use App\Models\Paket;
use App\Models\PaketRiwayat;
use App\Models\Pelanggan;
use App\Models\TarifZona;
use App\Models\User;
use App\Support\Biaya;
use App\Support\CsvPembersih as Csv;
use App\Support\Telepon;
use RuntimeException;

/**
 * Impor data awal dari klien (butir 10). Dipanggil lewat perintah: php artisan impor:csv
 *
 * Keputusan penanganan data kotor (juga ditulis di README):
 *  - Nomor telepon dirapikan ke format lokal 08xxxxxxxxxx; nama diseragamkan (Huruf Awal Besar).
 *  - Pelanggan dengan nomor telepon yang sama (setelah dirapikan) digabung menjadi satu.
 *  - Resi ganda di paket_historis digabung menjadi satu paket; kolom yang kosong diisi dari baris duplikatnya.
 *  - Paket tanpa berat TETAP diimpor, ditandai perlu_verifikasi.
 *  - Impor aman diulang: data dicari dulu (telepon / kode / resi), tidak digandakan.
 */
class ImporCsv
{
    public const PASSWORD_KURIR_AWAL = 'kurir123';

    private const ALIAS = [
        'nama' => ['nama', 'nama_pelanggan', 'name'],
        'telepon' => ['telepon', 'no_telepon', 'no_telp', 'no_hp', 'hp', 'telp', 'phone', 'whatsapp', 'no_wa'],
        'alamat' => ['alamat', 'alamat_lengkap', 'alamat_penerima'],
        'kota' => ['kota', 'kota_tujuan', 'city'],
        'kode_kurir' => ['kode_kurir', 'kode', 'kode_user'],
        'resi' => ['no_resi', 'resi', 'nomor_resi'],
        'tanggal' => ['tanggal_terima', 'tanggal_masuk', 'tanggal', 'tgl_terima'],
        'pengirim' => ['nama_pengirim', 'pengirim'],
        'telepon_pengirim' => ['telepon_pengirim', 'hp_pengirim', 'no_hp_pengirim'],
        'penerima' => ['nama_penerima', 'penerima'],
        'telepon_penerima' => ['telepon_penerima', 'hp_penerima', 'no_hp_penerima', 'telepon', 'no_hp', 'hp'],
        'zona' => ['zona', 'zona_tujuan'],
        'berat' => ['berat_kg', 'berat', 'berat_aktual'],
        'layanan' => ['jenis_layanan', 'layanan'],
        'ongkir' => ['total_ongkir', 'ongkir', 'biaya_kirim'],
        'status' => ['status'],
        'cod' => ['nilai_cod', 'cod'],
    ];

    /** @var array<string, ?TarifZona> cache hasil pencarian zona per kota */
    private array $cacheZona = [];

    public function __construct(private WilayahService $wilayah)
    {
    }

    /** @return array{dibaca:int, baru:int, digabung:int, dilewati:int} */
    public function pelanggan(string $path): array
    {
        $hasil = ['dibaca' => 0, 'baru' => 0, 'digabung' => 0, 'dilewati' => 0];

        foreach (Csv::baca($path) as $baris) {
            $hasil['dibaca']++;

            $nama = Csv::namaRapi(Csv::ambil($baris, self::ALIAS['nama']));
            $telepon = Telepon::normalisasi(Csv::ambil($baris, self::ALIAS['telepon']));

            if ($nama === '' && $telepon === '') {
                $hasil['dilewati']++;
                continue;
            }

            $alamat = Csv::ambil($baris, self::ALIAS['alamat']);
            $kota = Csv::ambil($baris, self::ALIAS['kota']);
            $kota = $kota !== null ? Csv::namaRapi($kota) : null;

            $ada = $telepon !== '' ? Pelanggan::where('telepon', $telepon)->first() : null;

            if ($ada) {
                // Gabungkan: pertahankan data yang sudah ada, isi bagian yang masih kosong.
                $ada->nama = $ada->nama ?: $nama;
                $ada->alamat = $ada->alamat ?: $alamat;
                $ada->kota = $ada->kota ?: $kota;
                $ada->save();
                $hasil['digabung']++;
            } else {
                Pelanggan::create(['nama' => $nama ?: '-', 'telepon' => $telepon ?: null, 'alamat' => $alamat, 'kota' => $kota]);
                $hasil['baru']++;
            }
        }

        return $hasil;
    }

    /** @return array{dibaca:int, baru:int, digabung:int, dilewati:int} */
    public function kurir(string $path): array
    {
        $hasil = ['dibaca' => 0, 'baru' => 0, 'digabung' => 0, 'dilewati' => 0];

        foreach (Csv::baca($path) as $baris) {
            $hasil['dibaca']++;

            $kode = strtoupper(preg_replace('/\s+/', '', (string) Csv::ambil($baris, self::ALIAS['kode_kurir'])));

            if ($kode === '') {
                $hasil['dilewati']++;
                continue;
            }

            $nama = Csv::namaRapi(Csv::ambil($baris, self::ALIAS['nama'])) ?: $kode;
            $telepon = Telepon::normalisasi(Csv::ambil($baris, self::ALIAS['telepon']));

            $kurir = User::where('kode_user', $kode)->first();

            if ($kurir) {
                $kurir->update(['name' => $nama, 'telepon' => $telepon ?: $kurir->telepon]);
                $hasil['digabung']++;
                continue;
            }

            User::create([
                'name' => $nama,
                'email' => strtolower($kode) . '@kurir.local',
                'password' => self::PASSWORD_KURIR_AWAL, // sementara; wajib diganti saat login pertama
                'kode_user' => $kode,
                'telepon' => $telepon ?: null,
                'peran' => 'kurir',
                'aktif' => true,
                'wajib_ganti_password' => true,
            ]);
            $hasil['baru']++;
        }

        return $hasil;
    }

    /** @return array{dibaca:int, paket:int, digabung:int, perlu_verifikasi:int, zona_manual:int, dilewati:int} */
    public function paket(string $path): array
    {
        $admin = User::where('peran', 'admin')->orderBy('id')->first();

        if (! $admin) {
            throw new RuntimeException('Akun Admin belum ada. Jalankan dulu: php artisan db:seed');
        }
        if (! TarifZona::exists()) {
            throw new RuntimeException('Tabel tarif_zonas masih kosong. Jalankan dulu: php artisan db:seed');
        }

        $hasil = ['dibaca' => 0, 'paket' => 0, 'digabung' => 0, 'perlu_verifikasi' => 0, 'zona_manual' => 0, 'dilewati' => 0];

        // Langkah 1: kelompokkan per nomor resi. Resi ganda digabung, kolom kosong diisi dari duplikatnya.
        $kelompok = [];

        foreach (Csv::baca($path) as $baris) {
            $hasil['dibaca']++;
            $resi = Csv::resi(Csv::ambil($baris, self::ALIAS['resi']));

            if ($resi === '') {
                $hasil['dilewati']++;
                continue;
            }

            if (! isset($kelompok[$resi])) {
                $kelompok[$resi] = $baris;
                continue;
            }

            foreach ($baris as $kolom => $nilai) {
                if (trim((string) ($kelompok[$resi][$kolom] ?? '')) === '' && trim($nilai) !== '') {
                    $kelompok[$resi][$kolom] = $nilai;
                }
            }
            $hasil['digabung']++;
        }

        // Langkah 2: simpan satu paket per resi.
        foreach ($kelompok as $resi => $baris) {
            $paket = $this->simpanPaket($resi, $baris, $admin);

            $hasil['paket']++;
            $hasil['perlu_verifikasi'] += $paket->perlu_verifikasi ? 1 : 0;
            $hasil['zona_manual'] += $paket->zona_manual ? 1 : 0;
        }

        return $hasil;
    }

    private function simpanPaket(string $resi, array $baris, User $admin): Paket
    {
        $tanggal = Csv::tanggal(Csv::ambil($baris, self::ALIAS['tanggal'])) ?? now()->toDateString();
        $waktu = $tanggal . ' 08:00:00';

        // Berat kosong -> tetap diimpor, ditandai perlu verifikasi
        $berat = Csv::berat(Csv::ambil($baris, self::ALIAS['berat']));
        $beratTagih = $berat === null ? 0 : Biaya::beratTagih($berat);
        $perluVerifikasi = $berat === null;

        [$zona, $zonaManual] = $this->tentukanZona(
            Csv::ambil($baris, self::ALIAS['zona']),
            Csv::ambil($baris, self::ALIAS['kota'])
        );
        $perluVerifikasi = $perluVerifikasi || $zonaManual;

        $layanan = str_contains(strtolower((string) Csv::ambil($baris, self::ALIAS['layanan'])), 'express') ? 'Express' : 'Reguler';

        $ongkirCsv = Csv::angka(Csv::ambil($baris, self::ALIAS['ongkir']));
        $ongkir = $ongkirCsv > 0 ? $ongkirCsv : Biaya::ongkir((int) $zona->harga_per_kg, $beratTagih, $layanan);
        $faktor = $layanan === 'Express' ? 1.5 : 1;
        $tarifPerKg = ($ongkirCsv > 0 && $beratTagih > 0) ? (int) round($ongkirCsv / ($beratTagih * $faktor)) : (int) $zona->harga_per_kg;

        [$status, $jumlahGagal] = $this->petakanStatus(Csv::ambil($baris, self::ALIAS['status']));

        $nilaiCod = Csv::angka(Csv::ambil($baris, self::ALIAS['cod']));
        $isCod = $nilaiCod > 0;

        $kodeKurir = strtoupper((string) Csv::ambil($baris, ['kode_kurir']));
        $kurirId = $kodeKurir !== '' ? User::where('kode_user', $kodeKurir)->value('id') : null;

        $paket = Paket::firstOrNew(['no_resi' => $resi]);
        $baru = ! $paket->exists;

        $paket->forceFill([
            'nama_pengirim' => Csv::namaRapi(Csv::ambil($baris, self::ALIAS['pengirim'])) ?: '-',
            'telepon_pengirim' => Telepon::normalisasi(Csv::ambil($baris, self::ALIAS['telepon_pengirim'])),
            'nama_penerima' => Csv::namaRapi(Csv::ambil($baris, self::ALIAS['penerima'])) ?: '-',
            'telepon_penerima' => Telepon::normalisasi(Csv::ambil($baris, self::ALIAS['telepon_penerima'])),
            'alamat_penerima' => Csv::ambil($baris, self::ALIAS['alamat']) ?: '-',
            'kota_tujuan' => Csv::ambil($baris, self::ALIAS['kota']),
            'zona_tujuan' => $zona->zona,
            'zona_manual' => $zonaManual,
            'berat_kg' => $berat ?? 0,
            'berat_tagih' => $beratTagih,
            'tarif_per_kg' => $tarifPerKg,
            'total_ongkir' => $ongkir,
            'jenis_layanan' => $layanan,
            'status' => $status,
            'jumlah_gagal' => $jumlahGagal,
            'is_cod' => $isCod,
            'nilai_cod' => $nilaiCod,
            'biaya_cod' => $isCod ? Biaya::biayaCod($nilaiCod) : 0,
            'perlu_verifikasi' => $perluVerifikasi,
            'tanggal_masuk' => $tanggal,
            'user_id' => $admin->id,
            'kurir_id' => $kurirId,
            // Soal: paket historis berstatus Terkirim dianggap sudah disetor.
            'cod_disetor_at' => ($isCod && $status === Paket::TERKIRIM) ? $waktu : null,
            'cod_disetor_oleh' => ($isCod && $status === Paket::TERKIRIM) ? $admin->id : null,
        ]);

        if ($baru) {
            $paket->forceFill(['created_at' => $waktu, 'updated_at' => $waktu]);
        }

        $paket->save();

        if ($baru) {
            (new PaketRiwayat())->forceFill([
                'paket_id' => $paket->id,
                'status' => $status,
                'keterangan' => 'Data awal (impor CSV)',
                'user_id' => $admin->id,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ])->save();
        }

        return $paket;
    }

    /**
     * Urutan: kolom zona di CSV -> layanan Pusat Wilayah (dari kota) -> cadangan "zona manual"
     * (zona terendah, paket ditandai zona manual + perlu verifikasi agar Admin memeriksanya).
     *
     * @return array{0: TarifZona, 1: bool}
     */
    private function tentukanZona(?string $zonaCsv, ?string $kota): array
    {
        $nomor = Csv::angka($zonaCsv);

        if ($nomor > 0 && ($zona = TarifZona::find("Zona {$nomor}"))) {
            return [$zona, false];
        }

        if ($kota !== null) {
            $kunci = strtolower($kota);

            if (! array_key_exists($kunci, $this->cacheZona)) {
                $this->cacheZona[$kunci] = $this->wilayah->cariZona($kota);
            }

            if ($this->cacheZona[$kunci]) {
                return [$this->cacheZona[$kunci], false];
            }
        }

        return [TarifZona::orderBy('zona')->firstOrFail(), true];
    }

    /** @return array{0: string, 1: int} [status, jumlah_gagal] */
    private function petakanStatus(?string $teks): array
    {
        $s = strtolower(trim((string) $teks));

        return match (true) {
            $s === '' => [Paket::TERKIRIM, 0],
            str_contains($s, 'retur') => [Paket::RETUR, Paket::MAKS_GAGAL],
            str_contains($s, 'gagal') => [Paket::GAGAL_KIRIM, 1],
            str_contains($s, 'terkirim'), str_contains($s, 'delivered'), str_contains($s, 'selesai') => [Paket::TERKIRIM, 0],
            str_contains($s, 'dikirim'), str_contains($s, 'antar') => [Paket::DIKIRIM, 0],
            str_contains($s, 'transit') => [Paket::TRANSIT, 0],
            str_contains($s, 'terima') => [Paket::DITERIMA, 0],
            default => [Paket::TERKIRIM, 0],
        };
    }
}
