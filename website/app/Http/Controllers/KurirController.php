<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanBisnisException;
use App\Models\Paket;
use App\Models\User;
use App\Support\Telepon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Data kurir. Admin: tambah, ubah, nonaktifkan, reset password. Manajer: hanya melihat (lihat route).
 */
class KurirController extends Controller
{
    public function index()
    {
        $kurirs = User::where('peran', 'kurir')
            ->withCount(['paketsDibawa as dibawa' => fn ($q) => $q->where('status', Paket::DIKIRIM)])
            ->orderBy('kode_user')
            ->paginate(20);

        return view('admin.kurir.index', compact('kurirs'));
    }

    public function create()
    {
        return view('admin.kurir.form', ['kurir' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telepon' => ['required', Telepon::aturan('kurir')],
            'password' => ['required', 'string', 'min:8'], // password sementara
        ]);

        $kode = $this->kodeBerikutnya();

        User::create([
            'name' => $data['name'],
            'email' => strtolower($kode) . '@kurir.local', // kolom email wajib unik; kurir login memakai kode
            'password' => $data['password'],
            'kode_user' => $kode,
            'telepon' => Telepon::normalisasi($data['telepon']),
            'peran' => 'kurir',
            'aktif' => true,
            'wajib_ganti_password' => true, // wajib ganti saat login pertama
        ]);

        return redirect('/kurir')->with('success', "Kurir dibuat dengan kode {$kode}. Kurir wajib mengganti password saat login pertama.");
    }

    public function edit(int $id)
    {
        return view('admin.kurir.form', ['kurir' => $this->cariKurir($id)]);
    }

    public function update(Request $request, int $id)
    {
        $kurir = $this->cariKurir($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'telepon' => ['required', Telepon::aturan('kurir')],
        ]);

        $kurir->update(['name' => $data['name'], 'telepon' => Telepon::normalisasi($data['telepon'])]);

        return redirect('/kurir')->with('success', 'Data kurir diperbarui.');
    }

    /** Butir 9: kurir yang masih membawa paket Dikirim tidak boleh dinonaktifkan. */
    public function nonaktifkan(int $id)
    {
        try {
            DB::transaction(function () use ($id) {
                // Kunci baris kurir: penugasan yang bersamaan menunggu sampai proses ini selesai.
                $kurir = User::where('peran', 'kurir')->whereKey($id)->lockForUpdate()->firstOrFail();

                if (Paket::where('kurir_id', $kurir->id)->where('status', Paket::DIKIRIM)->exists()) {
                    throw new AturanBisnisException('Kurir tidak dapat dinonaktifkan karena masih membawa paket berstatus Dikirim.');
                }

                $kurir->update(['aktif' => false]);
                $kurir->tokens()->delete(); // putuskan sesi APK yang masih aktif
            });
        } catch (AturanBisnisException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Kurir dinonaktifkan.');
    }

    public function aktifkan(int $id)
    {
        $this->cariKurir($id)->update(['aktif' => true]);

        return back()->with('success', 'Kurir diaktifkan kembali.');
    }

    /** Butir 12: reset ke password sementara; kurir wajib menggantinya saat login berikutnya. */
    public function resetPassword(Request $request, int $id)
    {
        $kurir = $this->cariKurir($id);

        $data = $request->validate(['password' => ['required', 'string', 'min:8']]);

        $kurir->update(['password' => $data['password'], 'wajib_ganti_password' => true]);
        $kurir->tokens()->delete();

        return back()->with('success', "Password {$kurir->kode_user} direset. Kurir wajib menggantinya saat login berikutnya.");
    }

    /** Hanya mengambil user berperan kurir, supaya admin tidak bisa "tersasar" ke akun admin/manajer. */
    private function cariKurir(int $id): User
    {
        return User::where('peran', 'kurir')->findOrFail($id);
    }

    private function kodeBerikutnya(): string
    {
        $maks = User::where('peran', 'kurir')->pluck('kode_user')
            ->map(fn ($kode) => (int) preg_replace('/\D/', '', (string) $kode))
            ->max() ?? 0;

        return 'KUR-' . str_pad((string) ($maks + 1), 2, '0', STR_PAD_LEFT);
    }
}
