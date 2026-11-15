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
    public const TERKIRIM = 'Terkirim';
    public const RETUR = 'Retur';

    public const BIAYA_EXPRESS = 5000;
    public const PERSEN_BIAYA_COD = 2;

    /** Alur status yang diizinkan (dipakai di Fase 2, butir 3). */
    public const ALUR = [
        self::DITERIMA => [self::TRANSIT],
        self::TRANSIT => [self::DIKIRIM],
        self::DIKIRIM => [self::TERKIRIM, self::RETUR],
        self::TERKIRIM => [],
        self::RETUR => [],
    ];

    protected $fillable = [
        'no_resi', 'nama_pengirim', 'telepon_pengirim', 'nama_penerima', 'telepon_penerima',
        'alamat_penerima', 'zona_tujuan', 'berat_kg', 'berat_tagih', 'tarif_per_kg', 'total_ongkir',
        'jenis_layanan', 'status', 'jumlah_gagal', 'is_cod', 'nilai_cod', 'biaya_cod',
        'user_id', 'kurir_id', 'cod_disetor_at', 'cod_disetor_oleh', 'perlu_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'berat_kg' => 'decimal:2',
            'is_cod' => 'boolean',
            'perlu_verifikasi' => 'boolean',
            'cod_disetor_at' => 'datetime',
        ];
    }

    public static function hitungOngkir(int $tarifPerKg, int $beratTagih, string $layanan): int
    {
        $total = $tarifPerKg * $beratTagih;

        if ($layanan === 'Express') {
            $total += self::BIAYA_EXPRESS;
        }

        return $total;
    }

    public static function hitungBiayaCod(int $nilaiCod): int
    {
        return (int) round($nilaiCod * self::PERSEN_BIAYA_COD / 100);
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
