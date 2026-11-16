@extends('layouts.app')

@section('title', 'Setoran COD')
@section('page_title', 'Setoran COD')
@section('page_subtitle', 'Catat uang COD yang disetor kurir ke loket (per paket, satu kali)')

@section('content')
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<div class="max-w-6xl mx-auto space-y-8">

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-800">Belum disetor</h3>
            <span class="text-sm font-semibold text-orange-600">Total {{ $rp($belum->sum('nilai_cod')) }}</span>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase">
                <tr>
                    <th class="py-3 px-6">Resi</th>
                    <th class="py-3 px-6">Kurir</th>
                    <th class="py-3 px-6">Penerima</th>
                    <th class="py-3 px-6">Nilai COD</th>
                    <th class="py-3 px-6"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($belum as $p)
                    <tr>
                        <td class="py-3 px-6 font-mono font-semibold text-blue-600">{{ $p->no_resi }}</td>
                        <td class="py-3 px-6">{{ $p->kurir ? $p->kurir->kode_user . ' - ' . $p->kurir->name : '-' }}</td>
                        <td class="py-3 px-6">{{ $p->nama_penerima }}</td>
                        <td class="py-3 px-6 font-semibold">{{ $rp($p->nilai_cod) }}</td>
                        <td class="py-3 px-6 text-right">
                            <form action="{{ url('/setoran-cod/' . $p->id) }}" method="POST"
                                  onsubmit="this.querySelector('button').disabled = true;">
                                @csrf
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">Catat setoran</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-gray-400">Tidak ada COD yang menunggu setoran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100"><h3 class="font-bold text-gray-800">Sudah disetor (20 terakhir)</h3></div>
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase">
                <tr>
                    <th class="py-3 px-6">Resi</th>
                    <th class="py-3 px-6">Kurir</th>
                    <th class="py-3 px-6">Nilai COD</th>
                    <th class="py-3 px-6">Disetor pada</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($sudah as $p)
                    <tr>
                        <td class="py-3 px-6 font-mono">{{ $p->no_resi }}</td>
                        <td class="py-3 px-6">{{ $p->kurir ? $p->kurir->kode_user : '-' }}</td>
                        <td class="py-3 px-6">{{ $rp($p->nilai_cod) }}</td>
                        <td class="py-3 px-6 text-gray-600">{{ $p->cod_disetor_at->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-gray-400">Belum ada setoran tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
