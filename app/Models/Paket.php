<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paket extends Model
{
    public const DITERIMA = 'Diterima';
    public const TRANSIT = 'Transit';
    public const DIKIRIM = 'Dikirim';
    public const GAGAL_KIRIM = 'Gagal Kirim';
    public const TERKIRIM = 'Terkirim';
    public const RETUR = 'Retur';

    public const EXPRESS_FAKTOR = 1.5;      // Express = tarif +50%
    public const PERSEN_BIAYA_COD = 2;      // biaya COD 2%
    public const MIN_BIAYA_COD = 2000;      // minimum Rp2.000
    public const BATAS_GAGAL = 2;           // gagal kirim maksimal 2 kali
    public const BATAS_PAKET_KURIR = 20;    // maksimal 20 paket Dikirim per kurir

    /**
     * Alur status (butir 3 & 5):
     * Diterima -> Transit -> Dikirim -> Terkirim | Gagal Kirim
     * Gagal Kirim -> Dikirim (kirim ulang, hanya jika gagal < 2) | Retur
     * Terkirim dan Retur final.
     */
    public const ALUR = [
        self::DITERIMA => [self::TRANSIT],
        self::TRANSIT => [self::DIKIRIM],
        self::DIKIRIM => [self::TERKIRIM, self::GAGAL_KIRIM],
        self::GAGAL_KIRIM => [self::DIKIRIM, self::RETUR],
        self::TERKIRIM => [],
        self::RETUR => [],
    ];

    protected $fillable = [
        'no_resi', 'nama_pengirim', 'telepon_pengirim', 'nama_penerima', 'telepon_penerima',
        'alamat_penerima', 'kota_tujuan', 'zona_tujuan', 'zona_manual', 'berat_kg', 'berat_tagih',
        'tarif_per_kg', 'total_ongkir', 'jenis_layanan', 'status', 'jumlah_gagal',
        'is_cod', 'nilai_cod', 'biaya_cod',
        'user_id', 'kurir_id', 'cod_disetor_at', 'cod_disetor_oleh', 'perlu_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'berat_kg' => 'decimal:2',
            'is_cod' => 'boolean',
            'zona_manual' => 'boolean',
            'perlu_verifikasi' => 'boolean',
            'cod_disetor_at' => 'datetime',
        ];
    }

    public static function hitungOngkir(int $tarifPerKg, int $beratTagih, string $layanan): int
    {
        $dasar = $tarifPerKg * $beratTagih;

        return $layanan === 'Express' ? (int) round($dasar * self::EXPRESS_FAKTOR) : $dasar;
    }

    public static function hitungBiayaCod(int $nilaiCod): int
    {
        return max(self::MIN_BIAYA_COD, (int) round($nilaiCod * self::PERSEN_BIAYA_COD / 100));
    }

    public function sudahFinal(): bool
    {
        return in_array($this->status, [self::TERKIRIM, self::RETUR], true);
    }

    /** Apakah perpindahan ke status tujuan diizinkan dari status paket saat ini. */
    public function bolehBerpindahKe(string $tujuan): bool
    {
        if (! in_array($tujuan, self::ALUR[$this->status] ?? [], true)) {
            return false;
        }

        // Setelah gagal kirim kedua, hanya Retur yang boleh.
        if ($this->status === self::GAGAL_KIRIM && $this->jumlah_gagal >= self::BATAS_GAGAL) {
            return $tujuan === self::RETUR;
        }

        return true;
    }

    public function riwayats(): HasMany
    {
        return $this->hasMany(PaketRiwayat::class);
    }

    public function kurir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kurir_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
