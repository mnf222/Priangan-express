<?php

namespace App\Http\Controllers;

use App\Models\TarifZona;
use Illuminate\Http\Request;

/**
 * Tarif per kg tiap zona. Admin dan Manajer boleh melihat; hanya Manajer yang boleh mengubah (lihat route).
 *
 * Mengubah tarif TIDAK memengaruhi paket lama: setiap paket menyimpan sendiri tarif_per_kg dan
 * total_ongkir pada saat dibuat (butir 2).
 */
class TarifController extends Controller
{
    public function index()
    {
        $zonas = TarifZona::orderBy('zona')->get();

        return view('manajer.tarif', compact('zonas'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'harga' => ['required', 'array'],
            'harga.*' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'harga.*.required' => 'Tarif tidak boleh kosong.',
            'harga.*.integer' => 'Tarif harus berupa angka bulat.',
            'harga.*.min' => 'Tarif harus lebih dari 0.',
        ]);

        foreach ($request->input('harga') as $zona => $harga) {
            // Hanya zona yang sudah ada yang boleh diubah; zona baru tidak dibuat dari form ini.
            TarifZona::where('zona', $zona)->update(['harga_per_kg' => (int) $harga]);
        }

        return back()->with('success', 'Tarif diperbarui. Berlaku untuk paket yang dibuat sesudahnya; paket lama tidak berubah.');
    }
}
