@extends('layouts.app')

@section('title', 'Daftar Paket')
@section('page_title', 'Paket Masuk (Loket)')
@section('page_subtitle', 'Kelola dan pantau seluruh resi paket yang terdaftar di sistem')

@section('content')
@php
    $warnaStatus = [
        'Diterima' => 'bg-blue-100 text-blue-800',
        'Transit' => 'bg-indigo-100 text-indigo-800',
        'Dikirim' => 'bg-yellow-100 text-yellow-800',
        'Terkirim' => 'bg-green-100 text-green-800',
        'Retur' => 'bg-red-100 text-red-800',
    ];
@endphp
<div class="max-w-7xl mx-auto">
    <div class="flex justify-end mb-6">
        <a href="{{ url('/paket/tambah') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-lg shadow-sm transition-colors">
            + Tambah Paket Baru
        </a>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm">
            <p class="text-sm font-medium text-green-700">{{ session('success') }}</p>
        </div>
    @endif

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
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
                    @forelse($pakets as $p)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="py-4 px-6 font-mono font-bold text-blue-600">
                                {{ $p->no_resi }}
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
                                <div class="text-xs font-medium text-blue-600">{{ $p->jenis_layanan }}</div>
                                @if($p->zona_manual)
                                    <div class="text-xs font-semibold text-orange-600">Zona manual</div>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-semibold text-gray-900">Rp {{ number_format($p->total_ongkir, 0, ',', '.') }}</div>
                                <div class="text-xs text-gray-500">{{ $p->berat_tagih }} Kg (aktual: {{ $p->berat_kg }} kg)</div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-3 py-1 text-xs font-semibold rounded-full {{ $warnaStatus[$p->status] ?? 'bg-gray-100 text-gray-800' }}">
                                    {{ $p->status }}
                                </span>
                                @if($p->perlu_verifikasi)
                                    <div class="text-xs text-orange-600 mt-1">Perlu verifikasi</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-400">
                                <p class="text-base font-medium text-gray-600">Belum ada data paket masuk.</p>
                                <p class="text-sm text-gray-400 mt-1">Klik "Tambah Paket Baru" untuk mendaftarkan paket.</p>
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
