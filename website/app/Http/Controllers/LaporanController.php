<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\TarifZona;
use Illuminate\Http\Request;

/**
 * Hanya Manajer (lihat route). Tiga laporan (butir 9).
 */
class LaporanController extends Controller
{
    public function dashboard()
    {
        $perStatus = Paket::selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        $codBelumDisetor = (int) Paket::where('is_cod', true)
            ->where('status', Paket::TERKIRIM)
            ->whereNull('cod_disetor_at')
            ->sum('nilai_cod');

        return view('manajer.dashboard', [
            'perStatus' => $perStatus,
            'total' => $perStatus->sum(),
            'codBelumDisetor' => $codBelumDisetor,
        ]);
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'mulai' => ['nullable', 'date'],
            'akhir' => ['nullable', 'date', 'after_or_equal:mulai'],
        ]);

        $mulai = $data['mulai'] ?? now()->startOfMonth()->toDateString();
        $akhir = $data['akhir'] ?? now()->toDateString();

        // Semua laporan 1 dan 2 memakai TANGGAL MASUK paket di loket.
        $dalamPeriode = fn () => Paket::whereBetween('tanggal_masuk', [$mulai, $akhir]);

        // 1. Laporan pengiriman: jumlah paket masuk, dikelompokkan menurut status saat ini.
        $jumlahPerStatus = $dalamPeriode()->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $pengiriman = collect(array_keys(Paket::ALUR))->mapWithKeys(fn ($s) => [$s => (int) ($jumlahPerStatus[$s] ?? 0)]);

        // 2. Laporan pendapatan per zona: ongkir + biaya COD semua paket yang masuk, apa pun statusnya.
        $barisZona = $dalamPeriode()
            ->selectRaw('zona_tujuan, count(*) as jumlah, sum(total_ongkir) as ongkir, sum(biaya_cod) as biaya_cod')
            ->groupBy('zona_tujuan')
            ->get()
            ->keyBy('zona_tujuan');

        $pendapatan = TarifZona::orderBy('zona')->pluck('zona')
            ->merge($barisZona->keys())->unique()->sort()->values()
            ->map(fn ($zona) => [
                'zona' => $zona,
                'jumlah' => (int) ($barisZona[$zona]->jumlah ?? 0),
                'ongkir' => (int) ($barisZona[$zona]->ongkir ?? 0),
                'biaya_cod' => (int) ($barisZona[$zona]->biaya_cod ?? 0),
            ]);

        // 3. Rekap COD per kurir: semua paket COD Terkirim sampai hari ini (tidak dibatasi periode).
        $rekapCod = Paket::with('kurir:id,name,kode_user,aktif')
            ->where('is_cod', true)
            ->where('status', Paket::TERKIRIM)
            ->selectRaw('kurir_id, count(*) as jumlah,
                sum(case when cod_disetor_at is null then nilai_cod else 0 end) as belum_disetor,
                sum(case when cod_disetor_at is not null then nilai_cod else 0 end) as sudah_disetor')
            ->groupBy('kurir_id')
            ->get();

        return view('manajer.laporan', compact('mulai', 'akhir', 'pengiriman', 'pendapatan', 'rekapCod'));
    }
}
