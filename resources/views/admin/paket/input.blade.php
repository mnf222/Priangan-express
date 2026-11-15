@extends('layouts.app')

@section('title', 'Input Paket')
@section('page_title', 'Input Paket Baru')
@section('page_subtitle', 'Formulir pendaftaran paket dan perhitungan ongkos kirim')

@section('content')
@php
    $input = 'w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all';
@endphp
<div class="max-w-5xl mx-auto">
    <div class="flex justify-end mb-4">
        <a href="{{ url('/dashboard/loket') }}" class="text-blue-600 hover:text-blue-800 font-medium text-sm">&larr; Kembali ke Daftar Paket</a>
    </div>

    @if($errors->any())
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <p class="text-sm font-semibold text-red-700 mb-1">Periksa kembali isian Anda:</p>
            <ul class="list-disc pl-5 text-sm text-red-700">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ url('/paket/store') }}" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-6">
                <div>
                    <h3 class="text-lg font-bold text-gray-800 border-b border-gray-200 pb-2 mb-4">1. Data Pengirim</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Nama Pengirim</label>
                            <input type="text" name="nama_pengirim" value="{{ old('nama_pengirim') }}" required class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">No. Telepon / WhatsApp</label>
                            <input type="text" name="telepon_pengirim" value="{{ old('telepon_pengirim') }}" required class="{{ $input }}">
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-lg font-bold text-gray-800 border-b border-gray-200 pb-2 mb-4">2. Data Penerima</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Nama Penerima</label>
                            <input type="text" name="nama_penerima" value="{{ old('nama_penerima') }}" required class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">No. Telepon</label>
                            <input type="text" name="telepon_penerima" value="{{ old('telepon_penerima') }}" required class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Alamat Lengkap</label>
                            <textarea name="alamat_penerima" rows="3" required class="{{ $input }}">{{ old('alamat_penerima') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6 bg-gray-50 p-6 rounded-xl border border-gray-200">
                <h3 class="text-lg font-bold text-gray-800 border-b border-gray-300 pb-2 mb-4">3. Detail Paket &amp; Tarif</h3>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-600 mb-1">Zona Tujuan</label>
                        <select name="zona_tujuan" id="zona_tujuan" class="{{ $input }} bg-white">
                            @foreach($zonas as $z)
                                <option value="{{ $z->zona }}" data-harga="{{ $z->harga_per_kg }}" @selected(old('zona_tujuan') === $z->zona)>
                                    {{ $z->zona }} (Rp {{ number_format($z->harga_per_kg, 0, ',', '.') }}/kg)
                                </option>
                            @endforeach
                        </select>
                        @if($zonas->isEmpty())
                            <p class="text-xs text-red-600 mt-1">Belum ada data tarif zona. Isi tabel tarif_zonas terlebih dahulu.</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Berat Aktual (Kg)</label>
                            <input type="number" step="0.1" name="berat_kg" id="berat_kg" value="{{ old('berat_kg', 1) }}" min="0.1" required class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-600 mb-1">Layanan</label>
                            <select name="jenis_layanan" id="jenis_layanan" class="{{ $input }} bg-white">
                                <option value="Reguler" @selected(old('jenis_layanan') === 'Reguler')>Reguler</option>
                                <option value="Express" @selected(old('jenis_layanan') === 'Express')>Express (+Rp 5.000)</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center space-x-3 pt-2">
                        <input type="checkbox" name="is_cod" id="is_cod" value="1" @checked(old('is_cod')) class="w-5 h-5 text-blue-600 rounded border-gray-300 focus:ring-blue-500">
                        <label for="is_cod" class="text-sm font-semibold text-gray-700 cursor-pointer">Paket ini adalah COD (Cash on Delivery)</label>
                    </div>

                    <div id="cod_input" class="{{ old('is_cod') ? '' : 'hidden' }}">
                        <label class="block text-sm font-semibold text-gray-600 mb-1">Nilai Tagihan COD (Rp)</label>
                        <input type="number" name="nilai_cod" id="nilai_cod" min="1" value="{{ old('nilai_cod') }}" placeholder="Misal: 150000" class="{{ $input }}">
                    </div>

                    <div class="mt-6 pt-6 border-t border-gray-300 space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600 font-medium">Berat Ditagihkan:</span>
                            <span id="label_berat_tagih" class="font-bold text-gray-800">1 Kg</span>
                        </div>
                        <div id="baris_biaya_cod" class="flex justify-between items-center hidden">
                            <span class="text-gray-600 font-medium">Biaya COD (2%, dibayar pengirim):</span>
                            <span id="label_biaya_cod" class="font-bold text-gray-800">Rp 0</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600 font-medium text-lg">Total Ongkos Kirim:</span>
                            <span id="label_total_ongkir" class="font-bold text-3xl text-blue-600">Rp 0</span>
                        </div>
                        <p class="text-xs text-gray-400">Perkiraan tampilan saja. Nilai final dihitung ulang oleh server saat disimpan.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 flex justify-end">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg shadow-lg shadow-blue-500/30 transition-colors">
                Proses &amp; Simpan Paket
            </button>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const BIAYA_EXPRESS = 5000;
        const PERSEN_COD = 2;

        const zona = document.getElementById('zona_tujuan');
        const berat = document.getElementById('berat_kg');
        const layanan = document.getElementById('jenis_layanan');
        const cek = document.getElementById('is_cod');
        const nilaiCod = document.getElementById('nilai_cod');
        const rupiah = n => 'Rp ' + n.toLocaleString('id-ID');

        function hitung() {
            const opsi = zona.options[zona.selectedIndex];
            const harga = opsi ? (parseInt(opsi.dataset.harga) || 0) : 0;
            const tagih = Math.max(1, Math.ceil(parseFloat(berat.value) || 0));
            let total = harga * tagih + (layanan.value === 'Express' ? BIAYA_EXPRESS : 0);

            document.getElementById('label_berat_tagih').innerText = tagih + ' Kg';
            document.getElementById('label_total_ongkir').innerText = rupiah(total);

            const baris = document.getElementById('baris_biaya_cod');
            baris.classList.toggle('hidden', !cek.checked);
            document.getElementById('label_biaya_cod').innerText =
                rupiah(Math.round((parseInt(nilaiCod.value) || 0) * PERSEN_COD / 100));
        }

        cek.addEventListener('change', function () {
            document.getElementById('cod_input').classList.toggle('hidden', !this.checked);
            nilaiCod.required = this.checked;
            hitung();
        });
        [zona, berat, layanan].forEach(el => el.addEventListener('input', hitung));
        nilaiCod.addEventListener('input', hitung);

        nilaiCod.required = cek.checked;
        hitung();
    });
</script>
@endsection
