<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\User;
use App\Services\ImporCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Impor data awal CSV lewat dashboard Admin.
 * Logika pembersihan data ada di App\Services\ImporCsv (sama dengan perintah `php artisan impor:csv`).
 */
class ImporCsvController extends Controller
{
    public function index()
    {
        return view('admin.impor.index', [
            'jumlahKurir' => User::where('peran', 'kurir')->count(),
            'jumlahPelanggan' => Pelanggan::count(),
            'jumlahPaket' => Paket::count(),
            'perluVerifikasi' => Paket::where('perlu_verifikasi', true)->count(),
        ]);
    }

    public function store(Request $request, ImporCsv $impor)
    {
        $request->validate([
            'jenis' => ['required', 'in:kurir,pelanggan,paket'],
            'file' => ['required', 'file', 'extensions:csv,txt', 'max:2048'],
        ], [
            'jenis.required' => 'Jenis data belum dipilih.',
            'jenis.in' => 'Jenis data tidak dikenal.',
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.uploaded' => 'File gagal diunggah (folder sementara PHP bermasalah). Gunakan tombol "Impor data awal klien" di bagian atas.',
            'file.extensions' => 'File harus berformat .csv.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        // Impor paket memanggil layanan Pusat Wilayah per kota; beri waktu cukup agar tidak terpotong.
        set_time_limit(0);

        $path = $request->file('file')->getRealPath();
        $jenis = $request->input('jenis');

        try {
            // Satu transaksi: bila ada error di tengah file, tidak ada data setengah jadi.
            $hasil = DB::transaction(fn () => match ($jenis) {
                'kurir' => $impor->kurir($path),
                'pelanggan' => $impor->pelanggan($path),
                'paket' => $impor->paket($path),
            });
        } catch (RuntimeException $e) {
            return redirect('/impor-csv')->with('error', $e->getMessage());
        }

        return redirect('/impor-csv')
            ->with('success', 'Impor data ' . $jenis . ' selesai.')
            ->with('hasil', [['jenis' => $jenis, 'angka' => $hasil]]);
    }

    /**
     * Impor ketiga CSV klien yang ada di database/data, berurutan (kurir, pelanggan, paket).
     * Tanpa unggah file, jadi tidak bergantung pada pengaturan folder sementara PHP.
     */
    public function bawaan(ImporCsv $impor)
    {
        $berkas = [
            'kurir' => database_path('data/kurir.csv'),
            'pelanggan' => database_path('data/pelanggan.csv'),
            'paket' => database_path('data/paket_historis.csv'),
        ];

        foreach ($berkas as $path) {
            if (! is_file($path)) {
                return redirect('/impor-csv')->with('error', 'File tidak ditemukan: ' . $path);
            }
        }

        set_time_limit(0);

        try {
            $hasil = DB::transaction(fn () => [
                ['jenis' => 'kurir', 'angka' => $impor->kurir($berkas['kurir'])],
                ['jenis' => 'pelanggan', 'angka' => $impor->pelanggan($berkas['pelanggan'])],
                ['jenis' => 'paket', 'angka' => $impor->paket($berkas['paket'])],
            ]);
        } catch (RuntimeException $e) {
            return redirect('/impor-csv')->with('error', $e->getMessage());
        }

        return redirect('/impor-csv')
            ->with('success', 'Impor data awal klien selesai (kurir, pelanggan, paket historis).')
            ->with('hasil', $hasil);
    }
}
