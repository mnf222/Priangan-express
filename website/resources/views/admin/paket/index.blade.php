@extends('layouts.app')

@section('title', 'Daftar Paket')
@section('page_title', 'Paket')
@section('page_subtitle', 'Kelola dan pantau seluruh resi paket yang terdaftar di sistem')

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
    $daftarStatus = ['Diterima', 'Transit', 'Dikirim', 'Terkirim', 'Gagal Kirim', 'Retur'];
@endphp
<div class="max-w-7xl mx-auto">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <form action="{{ url('/paket') }}" method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari resi / nama"
                class="px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <select name="status" class="px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white">
                <option value="">Semua status</option>
                @foreach($daftarStatus as $s)
                    <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                @endforeach
            </select>
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold px-4 py-2 rounded-lg">Filter</button>
        </form>

        <a href="{{ url('/paket/tambah') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-lg shadow-sm transition-colors text-center">
            + Tambah Paket Baru
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="py-4 px-6">No. Resi</th>
                        <th class="py-4 px-6">Pengirim</th>
                        <th class="py-4 px-6">Penerima</th>
                        <th class="py-4 px-6">Zona &amp; Layanan</th>
                        <th class="py-4 px-6">Berat / Ongkir</th>
                        <th class="py-4 px-6">Status</th>
                        <th class="py-4 px-6">Kurir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
                    @forelse($pakets as $p)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="py-4 px-6 font-mono font-bold">
                                <a href="{{ url('/paket/' . $p->id) }}" class="text-blue-600 hover:underline">{{ $p->no_resi }}</a>
                                @if($p->is_cod)<span class="ml-1 text-xs font-semibold text-orange-600">COD</span>@endif
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-semibold text-gray-900">{{ $p->nama_pengirim }}</div>
                                <div class="text-xs text-gray-500">{{ $p->telepon_pengirim }}</div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-semibold text-gray-900">{{ $p->nama_penerima }}</div>
                                <div class="text-xs text-gray-500 truncate max-w-xs">{{ $p->alamat_penerima }}</div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="inline-block px-2.5 py-1 text-xs font-semibold bg-gray-100 text-gray-800 rounded-md mb-1">{{ $p->zona_tujuan }}</span>
                                @if($p->zona_manual)<span class="text-xs text-orange-600 font-semibold">zona manual</span>@endif
                                <div class="text-xs font-medium text-blue-600">{{ $p->jenis_layanan }}</div>
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-semibold text-gray-900">Rp {{ number_format($p->total_ongkir, 0, ',', '.') }}</div>
                                <div class="text-xs text-gray-500">{{ $p->berat_tagih }} Kg (aktual: {{ $p->berat_kg }} kg)</div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 text-xs font-semibold rounded-full {{ $warnaStatus[$p->status] ?? 'bg-gray-100 text-gray-800' }}">
                                    {{ $p->status }}
                                </span>
                                @if($p->jumlah_gagal > 0)
                                    <div class="text-xs text-gray-500 mt-1">gagal {{ $p->jumlah_gagal }}x</div>
                                @endif
                                @if($p->perlu_verifikasi)
                                    <div class="text-xs text-orange-600 mt-1 font-semibold">perlu verifikasi</div>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-xs text-gray-600">{{ $p->kurir?->kode_user ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-400">
                                <p class="text-base font-medium text-gray-600">Tidak ada paket yang cocok.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $pakets->links() }}</div>
</div>
@endsection
