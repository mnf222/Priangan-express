<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanBisnisException;
use App\Models\Paket;
use App\Services\PaketService;
use Illuminate\Http\Request;

class SetoranCodController extends Controller
{
    public function __construct(private PaketService $layanan)
    {
    }

    public function index()
    {
        $dasar = fn () => Paket::with('kurir:id,name,kode_user')->where('is_cod', true)->where('status', Paket::TERKIRIM);

        $belum = $dasar()->whereNull('cod_disetor_at')->orderBy('id')->get();
        $sudah = $dasar()->whereNotNull('cod_disetor_at')->orderByDesc('cod_disetor_at')->limit(20)->get();

        return view('admin.setoran.index', compact('belum', 'sudah'));
    }

    public function store(Request $request, Paket $paket)
    {
        try {
            $this->layanan->setorCod($paket->id, $request->user());
        } catch (AturanBisnisException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Setoran COD paket {$paket->no_resi} berhasil dicatat.");
    }
}
