<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\PaketRiwayat;
use App\Models\TarifZona;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaketController extends Controller
{
    public function index()
    {
        $pakets = Paket::latest()->paginate(15);

        return view('admin.paket.index', compact('pakets'));
    }

    public function create()
    {
        $zonas = TarifZona::orderBy('zona')->get();

        return view('admin.paket.input', compact('zonas'));
    }

    public function store(Request $request)
    {
        $isCod = $request->boolean('is_cod');

        $data = $request->validate([
            'nama_pengirim' => ['required', 'string', 'max:255'],
            'telepon_pengirim' => ['required', 'regex:/^[0-9+\-\s]{8,15}$/'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'telepon_penerima' => ['required', 'regex:/^[0-9+\-\s]{8,15}$/'],
            'alamat_penerima' => ['required', 'string', 'max:1000'],
            'zona_tujuan' => ['required', Rule::exists('tarif_zonas', 'zona')],
            'berat_kg' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            'jenis_layanan' => ['required', Rule::in(['Reguler', 'Express'])],
            'nilai_cod' => [Rule::requiredIf($isCod), 'nullable', 'integer', 'min:1'],
        ], [
            'telepon_pengirim.regex' => 'Nomor telepon pengirim tidak valid.',
            'telepon_penerima.regex' => 'Nomor telepon penerima tidak valid.',
            'zona_tujuan.exists' => 'Zona tujuan tidak dikenali.',
            'nilai_cod.required' => 'Nilai COD wajib diisi untuk paket COD.',
        ]);

        // Ongkir dihitung HANYA di server; tarif disimpan statis di paket (butir 2).
        $tarifPerKg = (int) TarifZona::findOrFail($data['zona_tujuan'])->harga_per_kg;
        $beratTagih = max(1, (int) ceil($data['berat_kg']));
        $totalOngkir = Paket::hitungOngkir($tarifPerKg, $beratTagih, $data['jenis_layanan']);

        $nilaiCod = $isCod ? (int) $data['nilai_cod'] : 0;
        $biayaCod = $isCod ? Paket::hitungBiayaCod($nilaiCod) : 0;

        $paket = $this->simpanDenganResi([
            'nama_pengirim' => $data['nama_pengirim'],
            'telepon_pengirim' => $data['telepon_pengirim'],
            'nama_penerima' => $data['nama_penerima'],
            'telepon_penerima' => $data['telepon_penerima'],
            'alamat_penerima' => $data['alamat_penerima'],
            'zona_tujuan' => $data['zona_tujuan'],
            'berat_kg' => $data['berat_kg'],
            'berat_tagih' => $beratTagih,
            'tarif_per_kg' => $tarifPerKg,
            'total_ongkir' => $totalOngkir,
            'jenis_layanan' => $data['jenis_layanan'],
            'status' => Paket::DITERIMA,
            'is_cod' => $isCod,
            'nilai_cod' => $nilaiCod,
            'biaya_cod' => $biayaCod,
            'user_id' => $request->user()->id,
        ], $request->user()->id);

        return redirect('/dashboard/loket')
            ->with('success', 'Paket berhasil ditambahkan dengan Resi: ' . $paket->no_resi);
    }

    /**
     * Buat paket + riwayat awal dalam satu transaksi.
     * Jika dua request menghasilkan resi yang sama, kolom unique menolaknya dan kita coba lagi.
     */
    private function simpanDenganResi(array $atribut, int $userId): Paket
    {
        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            try {
                return DB::transaction(function () use ($atribut, $userId) {
                    $paket = Paket::create($atribut + ['no_resi' => $this->resiBerikutnya()]);

                    PaketRiwayat::create([
                        'paket_id' => $paket->id,
                        'status' => Paket::DITERIMA,
                        'keterangan' => 'Paket didaftarkan oleh Admin Loket',
                        'user_id' => $userId,
                    ]);

                    return $paket;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan === 5) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor resi.');
    }

    private function resiBerikutnya(): string
    {
        $awalan = 'PKE-' . Carbon::now()->format('ymd') . '-';

        $terakhir = Paket::where('no_resi', 'like', $awalan . '%')
            ->orderByDesc('no_resi')
            ->value('no_resi');

        $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }
}
