@extends('layouts.app')

@section('title', 'Detail Paket')
@section('page_title', 'Detail Paket')
@section('page_subtitle', $paket->no_resi)

@section('content')
@php
    $warnaStatus = [
        'Diterima' => 'bg-blue-100 text-blue-800',
        'Transit' => 'bg-indigo-100 text-indigo-800',
        'Dikirim' => 'bg-yellow-100 text-yellow-800',
        'Terkirim' => 'bg-green-100 text-green-800',
        'Gagal Kirim' => 'bg-orange-100 text-orange-800',
        'Retur' => 'bg-red-100 text-red-800',
    ];
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kolom = 'border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white';
@endphp
<div class="max-w-5xl mx-auto space-y-6">
    <a href="{{ url('/paket') }}" class="text-blue-600 hover:text-blue-800 font-medium text-sm">&larr; Kembali ke Daftar Paket</a>

    <!-- Data paket -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-gray-800">Data Paket</h3>
            <span class="px-3 py-1 text-sm font-semibold rounded-full {{ $warnaStatus[$paket->status] ?? 'bg-gray-100 text-gray-800' }}">{{ $paket->status }}</span>
        </div>
        <div class="mb-6">@include('partials.stepper', ['status' => $paket->status])</div>
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3 text-sm">
            <div><dt class="text-gray-500">Pengirim</dt><dd class="font-semibold">{{ $paket->nama_pengirim }}</dd></div>
            <div><dt class="text-gray-500">Penerima</dt><dd class="font-semibold">{{ $paket->nama_penerima }} ({{ $paket->telepon_penerima }})</dd></div>
            <div class="md:col-span-2"><dt class="text-gray-500">Alamat</dt><dd class="font-semibold">{{ $paket->alamat_penerima }}</dd></div>
            <div><dt class="text-gray-500">Kota / Zona</dt><dd class="font-semibold">{{ $paket->kota_tujuan ?? '-' }} / {{ $paket->zona_tujuan }} @if($paket->zona_manual)<span class="text-orange-600">(zona manual)</span>@endif</dd></div>
            <div><dt class="text-gray-500">Layanan</dt><dd class="font-semibold">{{ $paket->jenis_layanan }}</dd></div>
            <div><dt class="text-gray-500">Berat</dt><dd class="font-semibold">{{ $paket->berat_kg }} kg (ditagih {{ $paket->berat_tagih }} kg)</dd></div>
            <div><dt class="text-gray-500">Tarif/kg saat dibuat</dt><dd class="font-semibold">{{ $rp($paket->tarif_per_kg) }}</dd></div>
            <div><dt class="text-gray-500">Ongkos kirim</dt><dd class="font-semibold">{{ $rp($paket->total_ongkir) }}</dd></div>
            <div><dt class="text-gray-500">Kurir</dt><dd class="font-semibold">{{ $paket->kurir ? $paket->kurir->name . ' (' . $paket->kurir->kode_user . ')' : '-' }}</dd></div>
            <div><dt class="text-gray-500">Gagal kirim</dt><dd class="font-semibold">{{ $paket->jumlah_gagal }} kali</dd></div>
            @if($paket->is_cod)
                <div><dt class="text-gray-500">Nilai COD</dt><dd class="font-semibold">{{ $rp($paket->nilai_cod) }}</dd></div>
                <div><dt class="text-gray-500">Biaya COD (dibayar pengirim)</dt><dd class="font-semibold">{{ $rp($paket->biaya_cod) }}</dd></div>
                <div><dt class="text-gray-500">Setoran COD</dt><dd class="font-semibold">{{ $paket->cod_disetor_at ? 'Sudah disetor ' . $paket->cod_disetor_at->format('d M Y H:i') : 'Belum disetor' }}</dd></div>
            @endif
        </dl>
        @if($paket->perlu_verifikasi)
            <p class="mt-4 text-sm font-semibold text-orange-600">Perlu verifikasi: data berat atau zona dari impor belum lengkap.</p>
        @endif
    </div>

    <!-- Aksi Admin -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-bold text-gray-800 mb-4">Aksi</h3>

        @if($paket->status === 'Diterima')
            <form action="{{ url('/paket/' . $paket->id . '/transit') }}" method="POST">
                @csrf
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2 rounded-lg">Teruskan ke Transit</button>
            </form>

        @elseif($paket->bolehKe('Dikirim'))
            <form action="{{ url('/paket/' . $paket->id . '/tugaskan') }}" method="POST" class="flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-gray-600 mb-1">
                        {{ $paket->status === 'Gagal Kirim' ? 'Kirim ulang ke kurir' : 'Tugaskan ke kurir' }}
                    </label>
                    <select name="kurir_id" required class="{{ $kolom }} min-w-[16rem]">
                        <option value="">-- Pilih kurir aktif --</option>
                        @foreach($kurirs as $k)
                            <option value="{{ $k->id }}" @disabled($k->dibawa >= 20)>
                                {{ $k->kode_user }} - {{ $k->name }} ({{ $k->dibawa }}/20 paket){{ $k->dibawa >= 20 ? ' - PENUH' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2 rounded-lg">Tugaskan</button>
            </form>
            <p class="text-xs text-gray-500 mt-2">Satu kurir maksimal membawa 20 paket berstatus Dikirim. Server menolak penugasan yang melebihi batas.</p>

        @elseif($paket->status === 'Gagal Kirim')
            <p class="text-sm text-orange-700 mb-3 font-medium">Paket sudah gagal kirim {{ $paket->jumlah_gagal }} kali, tidak boleh dikirim ulang. Status berikutnya hanya Retur.</p>
            <form action="{{ url('/paket/' . $paket->id . '/retur') }}" method="POST" class="flex flex-wrap items-end gap-3">
                @csrf
                <input type="text" name="catatan" maxlength="255" placeholder="Catatan (opsional)" class="{{ $kolom }} min-w-[16rem]">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-semibold px-5 py-2 rounded-lg">Ubah ke Retur</button>
            </form>

        @elseif($paket->status === 'Dikirim')
            <p class="text-sm text-gray-600">Paket sedang dibawa kurir. Hasil pengantaran (Terkirim atau Gagal Kirim) dilaporkan kurir lewat aplikasi.</p>

        @else
            <p class="text-sm text-gray-600">Status {{ $paket->status }} bersifat final dan tidak dapat diubah lagi.</p>
        @endif
    </div>

    <!-- Edit data paket -->
    @php
        $bolehEdit = $paket->bolehDiedit();
        $ubahBiaya = $paket->bolehUbahBiaya();
        $codKunci = $paket->codTerkunci();
        $in = 'w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none';
    @endphp
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <details @if($errors->any()) open @endif>
            <summary class="font-bold text-gray-800 cursor-pointer">Edit Data Paket</summary>

            @if(! $bolehEdit)
                <p class="mt-4 text-sm text-gray-600">Paket berstatus {{ $paket->status }} bersifat final, datanya tidak dapat diedit.</p>
            @else
                @if($errors->any())
                    <div class="mt-4 bg-red-50 border-l-4 border-red-500 p-3 rounded-r-lg">
                        <ul class="text-sm font-medium text-red-700 list-disc pl-5">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ url('/paket/' . $paket->id . '/update') }}" method="POST" class="mt-4 space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Nama pengirim</label>
                            <input type="text" name="nama_pengirim" value="{{ old('nama_pengirim', $paket->nama_pengirim) }}" required maxlength="255" class="{{ $in }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Nama penerima</label>
                            <input type="text" name="nama_penerima" value="{{ old('nama_penerima', $paket->nama_penerima) }}" required maxlength="255" class="{{ $in }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Telepon penerima</label>
                            <input type="text" name="telepon_penerima" value="{{ old('telepon_penerima', $paket->telepon_penerima) }}" required class="{{ $in }}">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Alamat penerima</label>
                            <textarea name="alamat_penerima" rows="2" required maxlength="1000" class="{{ $in }}">{{ old('alamat_penerima', $paket->alamat_penerima) }}</textarea>
                        </div>
                    </div>

                    @if($ubahBiaya)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Kota tujuan</label>
                                <input type="text" name="kota_tujuan" value="{{ old('kota_tujuan', $paket->kota_tujuan) }}" required maxlength="100" class="{{ $in }}">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Zona tujuan</label>
                                <select name="zona_tujuan" required class="{{ $in }}">
                                    @foreach($zonas as $z)
                                        <option value="{{ $z->zona }}" @selected(old('zona_tujuan', $paket->zona_tujuan) === $z->zona)>{{ $z->zona }} (Rp {{ number_format($z->harga_per_kg, 0, ',', '.') }}/kg)</option>
                                    @endforeach
                                </select>
                                <p class="text-xs text-gray-500 mt-1">Tarif paket ini tetap Rp {{ number_format($paket->tarif_per_kg, 0, ',', '.') }}/kg selama zona tidak diganti. Jika zona diganti, tarif zona baru yang berlaku saat ini dipakai.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Berat aktual (kg)</label>
                                <input type="number" name="berat_kg" step="0.01" min="0.1" max="1000" required value="{{ old('berat_kg', (float) $paket->berat_kg ?: '') }}" class="{{ $in }}">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Layanan</label>
                                <select name="jenis_layanan" required class="{{ $in }}">
                                    @foreach(['Reguler', 'Express'] as $l)
                                        <option value="{{ $l }}" @selected(old('jenis_layanan', $paket->jenis_layanan) === $l)>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>

                            @if(! $codKunci)
                                <div class="md:col-span-2 flex flex-wrap items-end gap-4">
                                    <label class="flex items-center gap-2 text-sm text-gray-700 pb-2">
                                        <input type="checkbox" name="is_cod" value="1" @checked(old('is_cod', $paket->is_cod))> Paket COD
                                    </label>
                                    <div class="flex-1 min-w-[12rem]">
                                        <label class="block text-xs font-semibold text-gray-500 mb-1">Nilai COD (Rp)</label>
                                        <input type="text" inputmode="numeric" name="nilai_cod" value="{{ old('nilai_cod', $paket->nilai_cod ?: '') }}" class="{{ $in }}">
                                    </div>
                                </div>
                            @else
                                <p class="md:col-span-2 text-xs text-gray-500">Nilai COD terkunci karena uang COD sudah disetor.</p>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500">Ongkos kirim dan biaya COD dihitung ulang otomatis oleh server saat disimpan.</p>
                    @else
                        <p class="text-xs text-gray-500 pt-4 border-t border-gray-100">Berat, zona, layanan, dan COD terkunci karena paket sudah diserahkan ke kurir. Hanya data pengirim dan penerima yang dapat diedit.</p>
                    @endif

                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2 rounded-lg">Simpan Perubahan</button>
                </form>
            @endif
        </details>
    </div>

    <!-- Riwayat -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-bold text-gray-800 mb-4">Riwayat Status</h3>
        <ol class="relative border-l-2 border-gray-200 ml-2 space-y-5">
            @foreach($paket->riwayats as $r)
                <li class="ml-5">
                    <span style="left:-7px;" class="absolute mt-1.5 w-3 h-3 rounded-full {{ $loop->first ? 'bg-blue-500' : 'bg-gray-300' }}"></span>
                    <p class="font-semibold text-gray-900">{{ $r->status }}</p>
                    @if($r->keterangan)<p class="text-sm text-gray-600">{{ $r->keterangan }}</p>@endif
                    <p class="text-xs text-gray-400 mt-0.5">
                        {{ $r->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                        &middot; oleh {{ $r->user?->name ?? '-' }} ({{ ucfirst($r->user?->peran ?? '-') }})
                    </p>
                </li>
            @endforeach
        </ol>
    </div>
</div>
@endsection
