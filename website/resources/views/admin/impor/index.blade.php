@extends('layouts.app')

@section('title', 'Impor Data CSV')
@section('page_title', 'Impor Data CSV')
@section('page_subtitle', 'Impor data awal dari klien (kurir, pelanggan, lalu paket historis)')

@section('content')
@php
    $judul = ['kurir' => 'Kurir', 'pelanggan' => 'Pelanggan', 'paket' => 'Paket historis'];
    $label = [
        'dibaca' => 'Baris dibaca',
        'baru' => 'Data baru',
        'paket' => 'Paket tersimpan',
        'digabung' => 'Digabung (duplikat)',
        'perlu_verifikasi' => 'Perlu verifikasi',
        'zona_manual' => 'Zona manual',
        'dilewati' => 'Baris dilewati',
    ];
@endphp
<div class="max-w-5xl mx-auto space-y-8">

    @if($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm">
            <ul class="text-sm font-medium text-red-700 list-disc pl-5">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    @if(session('hasil'))
        @foreach(session('hasil') as $h)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-800 mb-4">Hasil impor: {{ $judul[$h['jenis']] ?? $h['jenis'] }}</h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    @foreach($h['angka'] as $kunci => $nilai)
                        <div class="bg-gray-50 rounded-lg p-4">
                            <p class="text-xs text-gray-500 font-semibold uppercase">{{ $label[$kunci] ?? $kunci }}</p>
                            <p class="text-2xl font-bold text-gray-800">{{ $nilai }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif

    <form action="{{ url('/impor-csv/bawaan') }}" method="POST"
          class="bg-blue-50 border border-blue-200 rounded-xl p-6 flex items-center justify-between gap-4"
          onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Memproses...';">
        @csrf
        <div>
            <h3 class="font-bold text-gray-800">Impor data awal klien (satu klik)</h3>
            <p class="text-sm text-gray-600">Membaca kurir.csv, pelanggan.csv, dan paket_historis.csv dari folder database/data di server, berurutan.</p>
        </div>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-5 py-3 rounded-lg whitespace-nowrap">Impor data awal klien</button>
    </form>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 p-4"><p class="text-xs text-gray-500 font-semibold uppercase">Kurir</p><p class="text-2xl font-bold">{{ $jumlahKurir }}</p></div>
        <div class="bg-white rounded-xl border border-gray-100 p-4"><p class="text-xs text-gray-500 font-semibold uppercase">Pelanggan</p><p class="text-2xl font-bold">{{ $jumlahPelanggan }}</p></div>
        <div class="bg-white rounded-xl border border-gray-100 p-4"><p class="text-xs text-gray-500 font-semibold uppercase">Paket</p><p class="text-2xl font-bold">{{ $jumlahPaket }}</p></div>
        <div class="bg-white rounded-xl border border-gray-100 p-4"><p class="text-xs text-gray-500 font-semibold uppercase">Perlu verifikasi</p><p class="text-2xl font-bold text-orange-600">{{ $perluVerifikasi }}</p></div>
    </div>

    <p class="text-xs text-gray-500">
        Impor aman diulang: data yang sama tidak digandakan (kurir dicari dari kode, pelanggan dari telepon, paket dari nomor resi).
    </p>
</div>
@endsection
