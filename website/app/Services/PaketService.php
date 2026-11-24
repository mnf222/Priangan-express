<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\Paket;
use App\Models\PaketRiwayat;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Semua perubahan status paket lewat class ini, supaya aturan bisnis ada di SATU tempat
 * (dipakai oleh halaman Admin dan REST API Kurir).
 *
 * Setiap method berjalan dalam transaksi dan mengunci baris yang terlibat (lockForUpdate),
 * sehingga dua permintaan yang datang bersamaan diproses bergantian, bukan saling menimpa.
 */
class PaketService
{
    public const MAKS_PAKET_KURIR = 20;

    /** Admin: Diterima -> Transit. */
    public function keTransit(int $paketId, User $pelaku): Paket
    {
        return DB::transaction(function () use ($paketId, $pelaku) {
            $paket = $this->kunciPaket($paketId);
            $this->pastikanBoleh($paket, Paket::TRANSIT);

            return $this->ubahStatus($paket, Paket::TRANSIT, 'Paket diteruskan ke transit', $pelaku);
        });
    }

    /**
     * Admin: tugaskan paket (Transit, atau Gagal Kirim yang belum 2x) ke kurir -> Dikirim.
     * Butir 6: maksimal 20 paket Dikirim per kurir, kurir nonaktif ditolak.
     */
    public function tugaskan(int $paketId, int $kurirId, User $pelaku): Paket
    {
        return DB::transaction(function () use ($paketId, $kurirId, $pelaku) {
            // Kunci baris kurir lebih dulu: dua penugasan ke kurir yang sama tidak bisa menghitung bersamaan.
            $kurir = User::where('peran', 'kurir')->whereKey($kurirId)->lockForUpdate()->first();

            if (! $kurir) {
                throw new AturanBisnisException('Kurir tidak ditemukan.');
            }
            if (! $kurir->aktif) {
                throw new AturanBisnisException('Kurir nonaktif tidak bisa ditugaskan paket.');
            }

            $paket = $this->kunciPaket($paketId);
            $this->pastikanBoleh($paket, Paket::DIKIRIM);

            $sedangDibawa = Paket::where('kurir_id', $kurir->id)->where('status', Paket::DIKIRIM)->count();

            if ($sedangDibawa >= self::MAKS_PAKET_KURIR) {
                throw new AturanBisnisException(
                    "Penugasan ditolak: kurir {$kurir->name} sudah membawa " . self::MAKS_PAKET_KURIR . ' paket berstatus Dikirim.'
                );
            }

            $paket->kurir_id = $kurir->id;

            return $this->ubahStatus($paket, Paket::DIKIRIM, "Ditugaskan ke kurir {$kurir->name} ({$kurir->kode_user})", $pelaku);
        });
    }

    /** Admin: Gagal Kirim (sudah 2x) -> Retur. */
    public function retur(int $paketId, User $pelaku, ?string $catatan = null): Paket
    {
        return DB::transaction(function () use ($paketId, $pelaku, $catatan) {
            $paket = $this->kunciPaket($paketId);
            $this->pastikanBoleh($paket, Paket::RETUR);

            return $this->ubahStatus($paket, Paket::RETUR, $catatan ?: 'Paket dikembalikan ke pengirim', $pelaku);
        });
    }

    /**
     * Kurir (APK): paket miliknya yang berstatus Dikirim -> Terkirim atau Gagal Kirim.
     * Paket milik kurir lain dianggap tidak ada (404), supaya keberadaannya tidak bocor.
     */
    public function selesaikanOlehKurir(int $paketId, User $kurir, string $hasil, ?string $catatan): Paket
    {
        if (! in_array($hasil, [Paket::TERKIRIM, Paket::GAGAL_KIRIM], true)) {
            throw new AturanBisnisException('Status yang dikirim tidak valid.');
        }

        return DB::transaction(function () use ($paketId, $kurir, $hasil, $catatan) {
            $paket = Paket::where('kurir_id', $kurir->id)->whereKey($paketId)->lockForUpdate()->first();

            if (! $paket) {
                throw new AturanBisnisException('Paket tidak ditemukan.', 404);
            }
            if ($paket->status !== Paket::DIKIRIM) {
                throw new AturanBisnisException("Paket berstatus {$paket->status}. Hanya paket berstatus Dikirim yang dapat diubah.");
            }

            $this->pastikanBoleh($paket, $hasil);

            if ($hasil === Paket::GAGAL_KIRIM) {
                $paket->jumlah_gagal = $paket->jumlah_gagal + 1;
                $catatan = "Gagal kirim ke-{$paket->jumlah_gagal}: {$catatan}";
            } else {
                $catatan = $catatan ?: 'Paket diterima penerima';
            }

            return $this->ubahStatus($paket, $hasil, $catatan, $kurir);
        });
    }

    /** Admin: catat setoran COD. Hanya paket COD berstatus Terkirim, dan tidak boleh dua kali (butir 8). */
    public function setorCod(int $paketId, User $admin): Paket
    {
        return DB::transaction(function () use ($paketId, $admin) {
            $paket = $this->kunciPaket($paketId);

            if (! $paket->is_cod) {
                throw new AturanBisnisException('Paket ini bukan paket COD.');
            }
            if ($paket->status !== Paket::TERKIRIM) {
                throw new AturanBisnisException('Setoran ha nya bisa dicatat untuk paket COD yang berstatus Terkirim.');
            }
            if ($paket->cod_disetor_at !== null) {
                throw new AturanBisnisException(
                    'Setoran paket ini sudah dicatat pada ' . $paket->cod_disetor_at->format('d M Y H:i') . '. Tidak bisa disetor dua kali.'
                );
            }

            $paket->cod_disetor_at = now();
            $paket->cod_disetor_oleh = $admin->id;
            $paket->save(); // status paket tidak berubah

            return $paket;
        });
    }

    private function kunciPaket(int $paketId): Paket
    {
        return Paket::whereKey($paketId)->lockForUpdate()->firstOrFail();
    }

    /** Pesan error disesuaikan dengan alasan penolakan agar jelas bagi pengguna. */
    private function pastikanBoleh(Paket $paket, string $tujuan): void
    {
        if ($paket->bolehKe($tujuan)) {
            return;
        }

        if (in_array($paket->status, [Paket::TERKIRIM, Paket::RETUR], true)) {
            throw new AturanBisnisException("Paket berstatus {$paket->status} bersifat final dan tidak dapat diubah lagi.");
        }

        if ($paket->status === Paket::GAGAL_KIRIM && $tujuan === Paket::DIKIRIM) {
            throw new AturanBisnisException('Paket sudah gagal kirim 2 kali, tidak boleh dikirim ulang. Status berikutnya hanya boleh Retur.');
        }

        if ($paket->status === Paket::GAGAL_KIRIM && $tujuan === Paket::RETUR) {
            throw new AturanBisnisException('Retur hanya dapat dilakukan setelah paket gagal kirim 2 kali.');
        }

        throw new AturanBisnisException(
            "Perubahan status dari {$paket->status} ke {$tujuan} tidak diizinkan. Urutan: Diterima → Transit → Dikirim → Terkirim, tidak boleh loncat."
        );
    }

    private function ubahStatus(Paket $paket, string $status, ?string $catatan, User $pelaku): Paket
    {
        $paket->status = $status;
        $paket->save();

        PaketRiwayat::create([
            'paket_id' => $paket->id,
            'status' => $status,
            'keterangan' => $catatan,
            'user_id' => $pelaku->id,
        ]);

        return $paket;
    }
}
