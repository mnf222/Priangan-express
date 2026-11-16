@extends('layouts.app')

@section('title', 'Dashboard Manajer')
@section('page_title', 'Dashboard Manajer')
@section('page_subtitle', 'Ringkasan seluruh paket')

@section('content')
@php
    $daftarStatus = ['Diterima', 'Transit', 'Dikirim', 'Terkirim', 'Gagal Kirim', 'Retur'];
    $kartu = 'bg-white rounded-xl shadow-sm border border-gray-100 p-5';
@endphp
<div class="max-w-5xl mx-auto space-y-6">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="{{ $kartu }}">
            <p class="text-xs text-gray-500 uppercase tracking-wider">Total paket</p>
            <p class="text-3xl font-bold text-gray-800 mt-1">{{ number_format($total, 0, ',', '.') }}</p>
        </div>
        @foreach($daftarStatus as $s)
            <div class="{{ $kartu }}">
                <p class="text-xs text-gray-500 uppercase tracking-wider">{{ $s }}</p>
                <p class="text-3xl font-bold text-gray-800 mt-1">{{ number_format($perStatus[$s] ?? 0, 0, ',', '.') }}</p>
            </div>
        @endforeach
        <div class="{{ $kartu }} md:col-span-1 col-span-2">
            <p class="text-xs text-gray-500 uppercase tracking-wider">COD belum disetor</p>
            <p class="text-2xl font-bold text-orange-600 mt-1">Rp {{ number_format($codBelumDisetor, 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        <a href="{{ url('/laporan') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-lg">Buka Laporan</a>
        <a href="{{ url('/tarif') }}" class="bg-gray-800 hover:bg-gray-900 text-white font-semibold px-5 py-2.5 rounded-lg">Atur Tarif</a>
    </div>
</div>
@endsection
