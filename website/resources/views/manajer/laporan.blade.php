@extends('layouts.app')

@section('title', 'Laporan')
@section('page_title', 'Laporan')
@section('page_subtitle', 'Periode ' . \Illuminate\Support\Carbon::parse($mulai)->format('d M Y') . ' s/d ' . \Illuminate\Support\Carbon::parse($akhir)->format('d M Y'))

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kartu = 'bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden';
    $th = 'py-3 px-6 text-xs font-semibold text-gray-500 uppercase bg-gray-50';
@endphp
<div class="max-w-5xl mx-auto space-y-8">

    <form action="{{ url('/laporan') }}" method="GET" class="no-print flex flex-wrap items-end gap-3 bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal masuk dari</label>
            <input type="date" name="mulai" value="{{ $mulai }}" required class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">sampai</label>
            <input type="date" name="akhir" value="{{ $akhir }}" required class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2 rounded-lg text-sm">Tampilkan</button>
        <button type="button" onclick="window.print()" class="bg-gray-800 hover:bg-gray-900 text-white font-semibold px-5 py-2 rounded-lg text-sm">Cetak</button>
    </form>

    @if($errors->any())
        <p class="text-sm text-red-600">{{ $errors->first() }}</p>
    @endif

    <!-- 1. Laporan pengiriman -->
    <section class="{{ $kartu }}">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-bold text-gray-800">1. Laporan Pengiriman</h3>
            <p class="text-xs text-gray-500">Jumlah paket yang masuk pada periode, menurut status saat ini.</p>
        </div>
        <table class="w-full text-sm">
            <thead><tr><th class="{{ $th }} text-left">Status</th><th class="{{ $th }} text-right">Jumlah paket</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($pengiriman as $status => $jumlah)
                    <tr><td class="py-3 px-6">{{ $status }}</td><td class="py-3 px-6 text-right font-semibold">{{ number_format($jumlah, 0, ',', '.') }}</td></tr>
                @endforeach
                <tr class="bg-gray-50 font-bold">
                    <td class="py-3 px-6">Total</td>
                    <td class="py-3 px-6 text-right">{{ number_format($pengiriman->sum(), 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <!-- 2. Laporan pendapatan -->
    <section class="{{ $kartu }}">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-bold text-gray-800">2. Laporan Pendapatan per Zona</h3>
            <p class="text-xs text-gray-500">Ongkos kirim dan biaya COD dari paket yang masuk pada periode.</p>
        </div>
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="{{ $th }} text-left">Zona</th>
                    <th class="{{ $th }} text-right">Paket</th>
                    <th class="{{ $th }} text-right">Ongkos kirim</th>
                    <th class="{{ $th }} text-right">Biaya COD</th>
                    <th class="{{ $th }} text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($pendapatan as $b)
                    <tr>
                        <td class="py-3 px-6">{{ $b['zona'] }}</td>
                        <td class="py-3 px-6 text-right">{{ $b['jumlah'] }}</td>
                        <td class="py-3 px-6 text-right">{{ $rp($b['ongkir']) }}</td>
                        <td class="py-3 px-6 text-right">{{ $rp($b['biaya_cod']) }}</td>
                        <td class="py-3 px-6 text-right font-semibold">{{ $rp($b['ongkir'] + $b['biaya_cod']) }}</td>
                    </tr>
                @endforeach
                <tr class="bg-gray-50 font-bold">
                    <td class="py-3 px-6">Total</td>
                    <td class="py-3 px-6 text-right">{{ $pendapatan->sum('jumlah') }}</td>
                    <td class="py-3 px-6 text-right">{{ $rp($pendapatan->sum('ongkir')) }}</td>
                    <td class="py-3 px-6 text-right">{{ $rp($pendapatan->sum('biaya_cod')) }}</td>
                    <td class="py-3 px-6 text-right">{{ $rp($pendapatan->sum('ongkir') + $pendapatan->sum('biaya_cod')) }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <!-- 3. Rekap COD -->
    <section class="{{ $kartu }}">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-bold text-gray-800">3. Rekap COD per Kurir</h3>
            <p class="text-xs text-gray-500">Seluruh paket COD berstatus Terkirim sampai hari ini (tidak dibatasi periode).</p>
        </div>
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <th class="{{ $th }} text-left">Kurir</th>
                    <th class="{{ $th }} text-right">Paket COD</th>
                    <th class="{{ $th }} text-right">Belum disetor</th>
                    <th class="{{ $th }} text-right">Sudah disetor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($rekapCod as $r)
                    <tr>
                        <td class="py-3 px-6">
                            {{ $r->kurir ? $r->kurir->kode_user . ' - ' . $r->kurir->name : 'Data historis (tanpa kurir)' }}
                            @if($r->kurir && ! $r->kurir->aktif)<span class="text-xs text-gray-500">(nonaktif)</span>@endif
                        </td>
                        <td class="py-3 px-6 text-right">{{ $r->jumlah }}</td>
                        <td class="py-3 px-6 text-right font-semibold text-orange-600">{{ $rp($r->belum_disetor) }}</td>
                        <td class="py-3 px-6 text-right">{{ $rp($r->sudah_disetor) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-gray-400">Belum ada paket COD yang terkirim.</td></tr>
                @endforelse
                @if($rekapCod->isNotEmpty())
                    <tr class="bg-gray-50 font-bold">
                        <td class="py-3 px-6">Total</td>
                        <td class="py-3 px-6 text-right">{{ $rekapCod->sum('jumlah') }}</td>
                        <td class="py-3 px-6 text-right">{{ $rp($rekapCod->sum('belum_disetor')) }}</td>
                        <td class="py-3 px-6 text-right">{{ $rp($rekapCod->sum('sudah_disetor')) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </section>
</div>
@endsection
