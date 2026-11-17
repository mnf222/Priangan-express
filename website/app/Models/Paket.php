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
    public const GAGAL_KIRIM = 'Gagal Kirim';
    public const RETUR = 'Retur';

    public const MAKS_GAGAL = 2;

    /**
     * Alur status (butir 3 & 5):
     * Diterima -> Transit -> Dikirim -> Terkirim | Gagal Kirim
     * Gagal Kirim -> Dikirim (kirim ulang, hanya jika gagal < 2) | Retur (hanya jika gagal >= 2)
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
        'no_resi', 'nama_pengirim', 'nama_penerima', 'telepon_penerima',
        'alamat_penerima', 'kota_tujuan', 'zona_tujuan', 'zona_manual', 'berat_kg', 'berat_tagih',
        'tarif_per_kg', 'total_ongkir', 'jenis_layanan', 'status', 'jumlah_gagal', 'is_cod',
        'nilai_cod', 'biaya_cod', 'tanggal_masuk', 'user_id', 'kurir_id', 'cod_disetor_at',
        'cod_disetor_oleh', 'perlu_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'berat_kg' => 'decimal:2',
            'is_cod' => 'boolean',
            'zona_manual' => 'boolean',
            'perlu_verifikasi' => 'boolean',
            'tanggal_masuk' => 'date',
            'cod_disetor_at' => 'datetime',
        ];
    }

    /** Apakah perpindahan status dari status sekarang ke $tujuan diizinkan? */
    public function bolehKe(string $tujuan): bool
    {
        if (! in_array($tujuan, self::ALUR[$this->status] ?? [], true)) {
            return false;
        }

        if ($this->status === self::GAGAL_KIRIM) {
            $sudahMaksGagal = $this->jumlah_gagal >= self::MAKS_GAGAL;

            // Setelah gagal ke-2: tidak boleh dikirim ulang, hanya Retur.
            return $tujuan === self::RETUR ? $sudahMaksGagal : ! $sudahMaksGagal;
        }

        return true;
    }

    /** Status final (Terkirim / Retur): tidak punya status lanjutan. */
    public function sudahFinal(): bool
    {
        return (self::ALUR[$this->status] ?? []) === [];
    }

    /** Data paket boleh diedit Admin: selama belum final, atau final tetapi datanya masih perlu verifikasi (hasil impor). */
    public function bolehDiedit(): bool
    {
        return ! $this->sudahFinal() || $this->perlu_verifikasi;
    }

    /** Berat, zona, layanan dan COD hanya boleh diubah sebelum paket diserahkan ke kurir (atau saat perlu verifikasi). */
    public function bolehUbahBiaya(): bool
    {
        return in_array($this->status, [self::DITERIMA, self::TRANSIT], true) || $this->perlu_verifikasi;
    }

    /** Setelah uang COD disetor, nilai COD tidak boleh diubah lagi. */
    public function codTerkunci(): bool
    {
        return $this->cod_disetor_at !== null;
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
