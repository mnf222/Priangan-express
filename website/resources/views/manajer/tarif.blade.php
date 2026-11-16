@extends('layouts.app')

@section('title', 'Tarif & Zona')
@section('page_title', 'Tarif & Zona')
@section('page_subtitle', 'Tarif per kg untuk setiap zona')

@section('content')
@php $bisaUbah = auth()->user()->peran === 'manajer'; @endphp
<div class="max-w-xl mx-auto">
    @if($errors->any())
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <ul class="list-disc pl-5 text-sm text-red-700">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ url('/tarif') }}" method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        @csrf

        @foreach($zonas as $z)
            <div class="flex items-center justify-between gap-4">
                <label class="font-semibold text-gray-700">{{ $z->zona }}</label>
                @if($bisaUbah)
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-gray-500">Rp</span>
                        <input type="number" name="harga[{{ $z->zona }}]" value="{{ old('harga.' . $z->zona, $z->harga_per_kg) }}" min="1" required
                            class="w-36 px-3 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 outline-none">
                        <span class="text-sm text-gray-500">/kg</span>
                    </div>
                @else
                    <span class="font-semibold">Rp {{ number_format($z->harga_per_kg, 0, ',', '.') }} /kg</span>
                @endif
            </div>
        @endforeach

        @if($bisaUbah)
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-lg">Simpan Tarif</button>
            <p class="text-xs text-gray-500">Tarif baru hanya berlaku untuk paket yang dibuat sesudahnya. Ongkos kirim paket lama tidak berubah.</p>
        @else
            <p class="text-xs text-gray-500">Hanya Manajer yang dapat mengubah tarif.</p>
        @endif
    </form>
</div>
@endsection
