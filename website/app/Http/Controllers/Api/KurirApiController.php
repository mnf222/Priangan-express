<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Models\Paket;
use App\Models\User;
use App\Services\PaketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * REST API untuk APK Kurir. Semua jawaban berbentuk JSON dengan kunci "message".
 * Hak akses diperiksa di server: kurir hanya melihat dan mengubah paket miliknya sendiri.
 */
class KurirApiController extends Controller
{
    public function __construct(private PaketService $layanan)
    {
    }

    /** POST /api/kurir/login  { kode_kurir, password } */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode_kurir' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ]);

        $kurir = User::where('peran', 'kurir')
            ->where('kode_user', strtoupper(trim($data['kode_kurir'])))
            ->first();

        if (! $kurir || ! Hash::check($data['password'], $kurir->password)) {
            return response()->json(['message' => 'Kode kurir atau password salah.'], 422);
        }

        if (! $kurir->aktif) {
            return response()->json(['message' => 'Akun kurir nonaktif. Hubungi Admin.'], 403);
        }

        $kurir->tokens()->delete(); // satu sesi aktif per kurir
        $token = $kurir->createToken('apk-kurir')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'must_change_password' => (bool) $kurir->wajib_ganti_password,
            'kurir' => ['kode' => $kurir->kode_user, 'nama' => $kurir->name],
        ]);
    }

    /** POST /api/kurir/ganti-password  { password_lama, password, password_confirmation } */
    public function gantiPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $kurir = $request->user();

        if (! Hash::check($data['password_lama'], $kurir->password)) {
            return response()->json(['message' => 'Password lama tidak sesuai.'], 422);
        }

        $kurir->update(['password' => $data['password'], 'wajib_ganti_password' => false]);

        return response()->json(['message' => 'Password berhasil diganti.', 'must_change_password' => false]);
    }

    /** POST /api/kurir/logout */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    /** GET /api/kurir/tugas : paket berstatus Dikirim milik kurir yang login. */
    public function tugas(Request $request): JsonResponse
    {
        $pakets = Paket::where('kurir_id', $request->user()->id)
            ->where('status', Paket::DIKIRIM)
            ->orderBy('id')
            ->get()
            ->map(fn (Paket $p) => [
                'id' => $p->id,
                'no_resi' => $p->no_resi,
                'nama_penerima' => $p->nama_penerima,
                'telepon_penerima' => $p->telepon_penerima,
                'alamat_penerima' => $p->alamat_penerima,
                'kota_tujuan' => $p->kota_tujuan,
                'jenis_layanan' => $p->jenis_layanan,
                'is_cod' => $p->is_cod,
                'nilai_cod' => $p->is_cod ? $p->nilai_cod : 0, // nominal yang harus ditagih
                'jumlah_gagal' => $p->jumlah_gagal,
            ]);

        return response()->json(['message' => 'OK', 'data' => $pakets]);
    }

    /** POST /api/kurir/paket/{id}/status  { status: Terkirim|Gagal Kirim, catatan } */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Paket::TERKIRIM, Paket::GAGAL_KIRIM])],
            // Catatan wajib hanya untuk Gagal Kirim
            'catatan' => [Rule::requiredIf($request->input('status') === Paket::GAGAL_KIRIM), 'nullable', 'string', 'max:255'],
        ], [
            'catatan.required' => 'Alasan gagal kirim wajib diisi.',
        ]);

        try {
            $paket = $this->layanan->selesaikanOlehKurir($id, $request->user(), $data['status'], $data['catatan'] ?? null);
        } catch (AturanBisnisException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json([
            'message' => "Status paket {$paket->no_resi} menjadi {$paket->status}.",
            'data' => ['id' => $paket->id, 'status' => $paket->status, 'jumlah_gagal' => $paket->jumlah_gagal],
        ]);
    }

    /** GET /api/kurir/cod-info : paket COD Terkirim yang diantar kurir + total yang belum disetor. */
    public function codInfo(Request $request): JsonResponse
    {
        $pakets = Paket::where('kurir_id', $request->user()->id)
            ->where('is_cod', true)
            ->where('status', Paket::TERKIRIM)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'message' => 'OK',
            'total_belum_disetor' => (int) $pakets->whereNull('cod_disetor_at')->sum('nilai_cod'),
            'data' => $pakets->map(fn (Paket $p) => [
                'no_resi' => $p->no_resi,
                'nama_penerima' => $p->nama_penerima,
                'nilai_cod' => $p->nilai_cod,
                'sudah_disetor' => $p->cod_disetor_at !== null,
            ])->values(),
        ]);
    }
}
