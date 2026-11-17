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

    /** Daftar paket dengan filter: pencarian, status, kurir, rentang tanggal masuk, COD, perlu verifikasi. */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Paket::ALUR))],
            'cari' => ['nullable', 'string', 'max:50'],
            'kurir_id' => ['nullable', 'integer'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ], [
            'sampai.after_or_equal' => 'Tanggal "sampai" tidak boleh sebelum tanggal "dari".',
            'dari.date' => 'Tanggal "dari" tidak valid.',
            'sampai.date' => 'Tanggal "sampai" tidak valid.',
        ]);

        $pakets = Paket::query()
            ->with('kurir:id,name,kode_user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('kurir_id'), fn ($q) => $q->where('kurir_id', (int) $request->query('kurir_id')))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal_masuk', '>=', $request->query('dari')))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal_masuk', '<=', $request->query('sampai')))
            ->when($request->boolean('cod'), fn ($q) => $q->where('is_cod', true))
            ->when($request->boolean('perlu_verifikasi'), fn ($q) => $q->where('perlu_verifikasi', true))
            ->when($request->filled('cari'), function ($q) use ($request) {
                // Karakter % dan _ dianggap huruf biasa, bukan pola LIKE.
                $cari = '%' . addcslashes(trim($request->query('cari')), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('no_resi', 'like', $cari)
                    ->orWhere('nama_penerima', 'like', $cari)
                    ->orWhere('nama_pengirim', 'like', $cari)
                    ->orWhere('telepon_penerima', 'like', $cari)
                    ->orWhere('kota_tujuan', 'like', $cari));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $kurirs = User::where('peran', 'kurir')->orderBy('kode_user')->get(['id', 'name', 'kode_user']);

        return view('admin.paket.index', compact('pakets', 'kurirs'));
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

        $zonas = TarifZona::orderBy('zona')->get();

        return view('admin.paket.show', compact('paket', 'kurirs', 'zonas'));
    }

    /**
     * Edit data paket dari halaman detail.
     * - Data pengirim/penerima: boleh selama paket belum final (atau masih perlu verifikasi).
     * - Berat, zona, layanan, COD: hanya sebelum paket diserahkan ke kurir (Diterima/Transit) atau saat perlu verifikasi.
     * - Tarif/kg paket TETAP (butir 2) kecuali Admin sendiri mengganti zona; ongkir dihitung ulang di server.
     * Perubahan data tidak mengubah status, jadi tidak masuk riwayat status (yang tampil di cek resi publik).
     */
    public function update(Request $request, Paket $paket)
    {
        if (! $paket->bolehDiedit()) {
            return back()->with('error', 'Paket berstatus ' . $paket->status . ' bersifat final dan tidak dapat diedit.');
        }

        $ubahBiaya = $paket->bolehUbahBiaya();
        $ubahCod = $ubahBiaya && ! $paket->codTerkunci();
        $isCod = $request->boolean('is_cod');

        if ($request->has('nilai_cod')) {
            $request->merge([
                'nilai_cod' => preg_replace('/\D+/', '', (string) $request->input('nilai_cod')) ?: null,
            ]);
        }

        $aturan = [
            'nama_pengirim' => ['required', 'string', 'max:255'],
            'nama_penerima' => ['required', 'string', 'max:255'],
            'telepon_penerima' => ['required', Telepon::aturan('penerima')],
            'alamat_penerima' => ['required', 'string', 'max:1000'],
        ];

        if ($ubahBiaya) {
            $aturan += [
                'kota_tujuan' => ['required', 'string', 'max:100'],
                'zona_tujuan' => ['required', Rule::exists('tarif_zonas', 'zona')],
                'berat_kg' => ['required', 'numeric', 'min:0.1', 'max:1000'],
                'jenis_layanan' => ['required', Rule::in(['Reguler', 'Express'])],
            ];
        }

        if ($ubahCod) {
            $aturan['nilai_cod'] = [Rule::requiredIf($isCod), 'nullable', 'integer', 'min:1'];
        }

        $data = $request->validate($aturan, [
            'zona_tujuan.exists' => 'Zona tujuan tidak dikenali.',
            'nilai_cod.required' => 'Nilai COD wajib diisi untuk paket COD.',
        ]);

        return $this->jalankan(function () use ($paket, $data, $ubahBiaya, $ubahCod, $isCod) {
            DB::transaction(function () use ($paket, $data, $ubahBiaya, $ubahCod, $isCod) {
                // Kunci baris: status/COD tidak boleh berubah oleh proses lain saat disimpan.
                $p = Paket::lockForUpdate()->findOrFail($paket->id);

                if (! $p->bolehDiedit() || ($ubahBiaya && ! $p->bolehUbahBiaya()) || ($ubahCod && $p->codTerkunci())) {
                    throw new AturanBisnisException('Status paket baru saja berubah, data tidak dapat disimpan. Muat ulang halaman.');
                }

                $p->fill([
                    'nama_pengirim' => $data['nama_pengirim'],
                    'nama_penerima' => $data['nama_penerima'],
                    'telepon_penerima' => Telepon::normalisasi($data['telepon_penerima']),
                    'alamat_penerima' => $data['alamat_penerima'],
                ]);

                if ($ubahBiaya) {
                    $zona = TarifZona::findOrFail($data['zona_tujuan']);
                    $zonaBerubah = $zona->zona !== $p->zona_tujuan;
                    // Tarif terkunci di paket; baru diambil dari tabel tarif bila zona diganti (atau belum pernah terisi).
                    $tarif = ($zonaBerubah || (int) $p->tarif_per_kg === 0) ? (int) $zona->harga_per_kg : (int) $p->tarif_per_kg;
                    $tagih = Biaya::beratTagih((float) $data['berat_kg']);

                    $p->fill([
                        'kota_tujuan' => $data['kota_tujuan'],
                        'zona_tujuan' => $zona->zona,
                        'zona_manual' => $zonaBerubah ? true : $p->zona_manual,
                        'berat_kg' => $data['berat_kg'],
                        'berat_tagih' => $tagih,
                        'tarif_per_kg' => $tarif,
                        'jenis_layanan' => $data['jenis_layanan'],
                        'total_ongkir' => Biaya::ongkir($tarif, $tagih, $data['jenis_layanan']),
                        'perlu_verifikasi' => false, // berat sudah diisi/dikonfirmasi Admin
                    ]);
                }

                if ($ubahCod) {
                    $nilai = $isCod ? (int) $data['nilai_cod'] : 0;
                    $p->fill([
                        'is_cod' => $isCod,
                        'nilai_cod' => $nilai,
                        'biaya_cod' => $isCod ? Biaya::biayaCod($nilai) : 0,
                    ]);
                }

                $p->save();
            });
        }, 'Data paket berhasil diperbarui.');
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
