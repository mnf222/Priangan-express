<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Support\Telepon;
use Illuminate\Http\Request;

/**
 * Data pelanggan. Admin: tambah dan ubah. Manajer: hanya melihat (lihat route).
 */
class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['cari' => ['nullable', 'string', 'max:50']]);

        $pelanggans = Pelanggan::query()
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = '%' . $request->query('cari') . '%';
                $q->where(fn ($w) => $w->where('nama', 'like', $cari)->orWhere('telepon', 'like', $cari));
            })
            ->orderBy('nama')
            ->paginate(20)
            ->withQueryString();

        return view('admin.pelanggan.index', compact('pelanggans'));
    }

    public function create()
    {
        return view('admin.pelanggan.form', ['pelanggan' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        if ($this->teleponSudahAda($data['telepon'])) {
            return back()->withInput()->withErrors(['telepon' => 'Nomor telepon sudah terdaftar pada pelanggan lain.']);
        }

        Pelanggan::create($data);

        return redirect('/pelanggan')->with('success', 'Pelanggan ditambahkan.');
    }

    public function edit(Pelanggan $pelanggan)
    {
        return view('admin.pelanggan.form', compact('pelanggan'));
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $data = $this->validasi($request);

        if ($this->teleponSudahAda($data['telepon'], $pelanggan->id)) {
            return back()->withInput()->withErrors(['telepon' => 'Nomor telepon sudah terdaftar pada pelanggan lain.']);
        }

        $pelanggan->update($data);

        return redirect('/pelanggan')->with('success', 'Data pelanggan diperbarui.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'telepon' => ['required', Telepon::aturan('pelanggan')],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'kota' => ['nullable', 'string', 'max:100'],
        ]);

        $data['telepon'] = Telepon::normalisasi($data['telepon']); // simpan dalam format 08xx

        return $data;
    }

    private function teleponSudahAda(string $telepon, ?int $kecualiId = null): bool
    {
        return Pelanggan::where('telepon', $telepon)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->exists();
    }
}
