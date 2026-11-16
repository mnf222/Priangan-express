@extends('layouts.app')

@php $ubah = $kurir !== null; @endphp

@section('title', $ubah ? 'Ubah Kurir' : 'Tambah Kurir')
@section('page_title', $ubah ? 'Ubah Kurir ' . $kurir->kode_user : 'Tambah Kurir')
@section('page_subtitle', $ubah ? 'Perbarui nama dan telepon kurir' : 'Kode kurir dibuat otomatis (KUR-01, KUR-02, ...)')

@section('content')
@php $input = 'w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 outline-none'; @endphp
<div class="max-w-xl mx-auto">
    <a href="{{ url('/kurir') }}" class="text-blue-600 hover:text-blue-800 font-medium text-sm">&larr; Kembali</a>

    @if($errors->any())
        <div class="mt-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <ul class="list-disc pl-5 text-sm text-red-700">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $ubah ? url('/kurir/' . $kurir->id) : url('/kurir') }}" method="POST" class="mt-4 bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-semibold text-gray-600 mb-1">Nama</label>
            <input type="text" name="name" value="{{ old('name', $kurir->name ?? '') }}" required class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-600 mb-1">No. Telepon</label>
            <input type="text" name="telepon" value="{{ old('telepon', $kurir->telepon ?? '') }}" required class="{{ $input }}">
        </div>
        @unless($ubah)
            <div>
                <label class="block text-sm font-semibold text-gray-600 mb-1">Password Sementara (min. 8 karakter)</label>
                <input type="text" name="password" value="{{ old('password') }}" required minlength="8" class="{{ $input }}">
                <p class="text-xs text-gray-500 mt-1">Kurir wajib menggantinya saat login pertama.</p>
            </div>
        @endunless
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-lg">Simpan</button>
    </form>
</div>
@endsection
