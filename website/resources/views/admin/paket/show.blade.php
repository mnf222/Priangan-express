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
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3 text-sm">
            <div><dt class="text-gray-500">Pengirim</dt><dd class="font-semibold">{{ $paket->nama_pengirim }} ({{ $paket->telepon_pengirim }})</dd></div>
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

    <!-- Riwayat -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-bold text-gray-800 mb-4">Riwayat Status</h3>
        <ol class="relative border-l-2 border-gray-200 ml-2 space-y-5">
            @foreach($paket->riwayats as $r)
                <li class="ml-5">
                    <span class="absolute -left-[7px] mt-1.5 w-3 h-3 rounded-full {{ $loop->first ? 'bg-blue-500' : 'bg-gray-300' }}"></span>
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
