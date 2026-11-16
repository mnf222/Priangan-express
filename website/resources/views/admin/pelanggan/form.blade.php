@extends('layouts.app')

@php $ubah = $pelanggan !== null; @endphp

@section('title', $ubah ? 'Ubah Pelanggan' : 'Tambah Pelanggan')
@section('page_title', $ubah ? 'Ubah Pelanggan' : 'Tambah Pelanggan')
@section('page_subtitle', 'Nomor telepon disimpan dalam format 08xxxxxxxxxx')

@section('content')
@php $input = 'w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 outline-none'; @endphp
<div class="max-w-xl mx-auto">
    <a href="{{ url('/pelanggan') }}" class="text-blue-600 hover:text-blue-800 font-medium text-sm">&larr; Kembali</a>

    @if($errors->any())
        <div class="mt-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <ul class="list-disc pl-5 text-sm text-red-700">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $ubah ? url('/pelanggan/' . $pelanggan->id) : url('/pelanggan') }}" method="POST" class="mt-4 bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-semibold text-gray-600 mb-1">Nama</label>
            <input type="text" name="nama" value="{{ old('nama', $pelanggan->nama ?? '') }}" required class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-600 mb-1">No. Telepon</label>
            <input type="text" name="telepon" value="{{ old('telepon', $pelanggan->telepon ?? '') }}" required class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-600 mb-1">Kota</label>
            <input type="text" name="kota" value="{{ old('kota', $pelanggan->kota ?? '') }}" class="{{ $input }}">
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-600 mb-1">Alamat</label>
            <textarea name="alamat" rows="3" class="{{ $input }}">{{ old('alamat', $pelanggan->alamat ?? '') }}</textarea>
        </div>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-lg">Simpan</button>
    </form>
</div>
@endsection
