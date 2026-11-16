<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanBisnisException;
use App\Models\Paket;
use App\Models\PaketRiwayat;
use App\Models\TarifZona;
use App\Models\User;
use App\Services\PaketService;
use App\Services\WilayahService;
use App\Support\Biaya;
use App\Support\Telepon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaketController extends Controller
{
    public function __construct(private PaketService $layanan)
    {
    }

    /** Daftar paket, bisa difilter menurut status dan dicari (resi / nama). */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Paket::ALUR))],
            'cari' => ['nullable', 'string', 'max:50'],
        ]);

        $pakets = Paket::query()
            ->with('kurir:id,name,kode_user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = '%' . $request->query('cari') . '%';
                $q->where(fn ($w) => $w->where('no_resi', 'like', $cari)
                    ->orWhere('nama_penerima', 'like', $cari)
                    ->orWhere('nama_pengirim', 'like', $cari));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.paket.index', compact('pakets'));
    }

    public function create()
    {
        $zonas = TarifZona::orderBy('zona')->get();

        return view('admin.paket.input', compact('zonas'));
    }

    /**
     * Pratinjau zona untuk form (AJAX). Jika API gagal, zona = null dan form menampilkan pilihan manual.
     */
    public function zonaPreview(Request $request, WilayahService $wilayah)
    {
        $request->validate(['kota' => ['required', 'string', 'max:100']]);

        $zona = $wilayah->cariZona($request->query('kota'));

        return response()->json([
            'zona' => $zona?->zona,
            'harga' => $zona?->harga_per_kg,
        ]);
    }

    public function store(Request $request, WilayahService $wilayah)
    {
        $isCod = $request->boolean('is_cod');

        // Toleransi pemisah ribuan ("14.000" -> 14000) agar tidak terbaca sebagai desimal.
        if ($request->has('nilai_cod')) {
            $request->merge([
                'nilai_cod' => preg_replace('/\D+/', '', (string) $request->input('nilai_cod')) ?: null,
            ]);
        }

        $data = $request->validate([
            'nama_pengirim' => ['required', 'string', 'max:255'],
            'telepon_pengirim' => ['required', Telepon::aturan('pengirim')],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'telepon_penerima' => ['required', Telepon::aturan('penerima')],
            'alamat_penerima' => ['required', 'string', 'max:1000'],
            'kota_tujuan' => ['required', 'string', 'max:100'],
            'zona_tujuan' => ['nullable', Rule::exists('tarif_zonas', 'zona')], // terisi hanya saat fallback manual
            'berat_kg' => ['required', 'numeric', 'min:0.1', 'max:1000'],
            'jenis_layanan' => ['required', Rule::in(['Reguler', 'Express'])],
            'nilai_cod' => [Rule::requiredIf($isCod), 'nullable', 'integer', 'min:1'],
        ], [
            'zona_tujuan.exists' => 'Zona tujuan tidak dikenali.',
            'nilai_cod.required' => 'Nilai COD wajib diisi untuk paket COD.',
        ]);

        // Zona: pilihan manual (fallback) jika ada; selain itu server sendiri bertanya ke API wilayah.
        $zonaManual = ! empty($data['zona_tujuan']);

        if ($zonaManual) {
            $zona = TarifZona::findOrFail($data['zona_tujuan']); // paket ditandai "zona manual"
        } else {
            $zona = $wilayah->cariZona($data['kota_tujuan']);

            if (! $zona) {
                return back()
                    ->withInput()
                    ->with('perlu_manual', true)
                    ->withErrors(['zona_tujuan' => 'Zona tidak dapat ditentukan otomatis dari kota tujuan. Silakan pilih zona secara manual.']);
            }
        }

        // Ongkir dihitung HANYA di server; tarif disimpan statis di paket (butir 2).
        $tarifPerKg = (int) $zona->harga_per_kg;
        $beratTagih = Biaya::beratTagih((float) $data['berat_kg']);
        $totalOngkir = Biaya::ongkir($tarifPerKg, $beratTagih, $data['jenis_layanan']);

        $nilaiCod = $isCod ? (int) $data['nilai_cod'] : 0;
        $biayaCod = $isCod ? Biaya::biayaCod($nilaiCod) : 0;

        $paket = $this->simpanDenganResi([
            'nama_pengirim' => $data['nama_pengirim'],
            'telepon_pengirim' => Telepon::normalisasi($data['telepon_pengirim']),
            'nama_penerima' => $data['nama_penerima'],
            'telepon_penerima' => Telepon::normalisasi($data['telepon_penerima']),
            'alamat_penerima' => $data['alamat_penerima'],
            'kota_tujuan' => $data['kota_tujuan'],
            'zona_tujuan' => $zona->zona,
            'zona_manual' => $zonaManual,
            'berat_kg' => $data['berat_kg'],
            'berat_tagih' => $beratTagih,
            'tarif_per_kg' => $tarifPerKg,
            'total_ongkir' => $totalOngkir,
            'jenis_layanan' => $data['jenis_layanan'],
            'status' => Paket::DITERIMA,
            'is_cod' => $isCod,
            'nilai_cod' => $nilaiCod,
            'biaya_cod' => $biayaCod,
            'tanggal_masuk' => Carbon::today()->toDateString(),
            'user_id' => $request->user()->id,
        ], $request->user()->id);

        return redirect('/paket')
            ->with('success', 'Paket berhasil ditambahkan dengan Resi: ' . $paket->no_resi);
    }

    /** Detail paket: data lengkap, riwayat status, dan tombol aksi Admin. */
    public function show(Paket $paket)
    {
        $paket->load([
            'kurir:id,name,kode_user',
            'riwayats' => fn ($q) => $q->with('user:id,name,peran')->orderByDesc('created_at')->orderByDesc('id'),
        ]);

        $kurirs = User::where('peran', 'kurir')
            ->where('aktif', true)
            ->withCount(['paketsDibawa as dibawa' => fn ($q) => $q->where('status', Paket::DIKIRIM)])
            ->orderBy('name')
            ->get();

        return view('admin.paket.show', compact('paket', 'kurirs'));
    }

    public function transit(Request $request, Paket $paket)
    {
        return $this->jalankan(fn () => $this->layanan->keTransit($paket->id, $request->user()), 'Status paket menjadi Transit.');
    }

    public function tugaskan(Request $request, Paket $paket)
    {
        $data = $request->validate(['kurir_id' => ['required', 'integer']]);

        return $this->jalankan(
            fn () => $this->layanan->tugaskan($paket->id, (int) $data['kurir_id'], $request->user()),
            'Paket berhasil ditugaskan. Status menjadi Dikirim.'
        );
    }

    public function retur(Request $request, Paket $paket)
    {
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:255']]);

        return $this->jalankan(
            fn () => $this->layanan->retur($paket->id, $request->user(), $data['catatan'] ?? null),
            'Status paket menjadi Retur.'
        );
    }

    /** Jalankan aksi; jika melanggar aturan bisnis, tampilkan pesannya (bukan error 500). */
    private function jalankan(\Closure $aksi, string $pesanSukses)
    {
        try {
            $aksi();
        } catch (AturanBisnisException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $pesanSukses);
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
                        'keterangan' => 'Paket didaftarkan di loket',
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

    /** Format PKE-YYMMDD-0001, urutan reset tiap hari. */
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
