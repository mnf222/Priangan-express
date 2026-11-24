<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Support\Telepon;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index(Request $request)
    {
        $hasil = null;
        $dicari = false;
        $resi = null;

        if ($request->filled('resi')) {
            $request->validate([
                'resi' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-]+$/'],
            ], [
                'resi.regex' => 'Format nomor resi tidak valid.',
            ]);

            $dicari = true;
            $resi = strtoupper(trim($request->input('resi')));

            // Hanya kolom yang aman diambil dari database: alamat, COD, dan pengirim tidak pernah dimuat.
            $paket = Paket::query()
                ->select(['id', 'no_resi', 'status', 'telepon_penerima'])
                ->where('no_resi', $resi)
                ->first();

            if ($paket) {
                // Data dipetakan manual ke array; modelnya tidak pernah dikirim ke view.
                $hasil = [
                    'no_resi' => $paket->no_resi,
                    'status' => $paket->status,
                    'telepon_penerima' => Telepon::samarkan($paket->telepon_penerima),
                    'riwayat' => $paket->riwayats()
                        ->select(['status', 'keterangan', 'created_at'])
                        ->orderByDesc('created_at')
                        ->orderByDesc('id')
                        ->get()
                        ->map(fn ($r) => [
                            'status' => $r->status,
                            'catatan' => $r->keterangan,
                            'waktu' => $r->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                        ])
                        ->all(),
                ];
            }
        }

        return view('tracking.cek-resi', compact('hasil', 'dicari', 'resi'));
    }
}
