@extends('layouts.app')

@section('title', 'Data Pelanggan')
@section('page_title', 'Data Pelanggan')
@section('page_subtitle', auth()->user()->peran === 'admin' ? 'Kelola data pelanggan' : 'Daftar pelanggan (hanya lihat)')

@section('content')
@php $adalahAdmin = auth()->user()->peran === 'admin'; @endphp
<div class="max-w-6xl mx-auto">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <form action="{{ url('/pelanggan') }}" method="GET" class="flex gap-2">
            <input type="text" name="cari" value="{{ request('cari') }}" placeholder="Cari nama / telepon"
                class="px-3 py-2 rounded-lg border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
            <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold px-4 py-2 rounded-lg">Cari</button>
        </form>
        @if($adalahAdmin)
            <a href="{{ url('/pelanggan/tambah') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-lg shadow-sm text-center">+ Tambah Pelanggan</a>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase">
                <tr>
                    <th class="py-3 px-6">Nama</th>
                    <th class="py-3 px-6">Telepon</th>
                    <th class="py-3 px-6">Kota</th>
                    <th class="py-3 px-6">Alamat</th>
                    @if($adalahAdmin)<th class="py-3 px-6"></th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($pelanggans as $p)
                    <tr>
                        <td class="py-3 px-6 font-semibold">{{ $p->nama }}</td>
                        <td class="py-3 px-6">{{ $p->telepon ?? '-' }}</td>
                        <td class="py-3 px-6">{{ $p->kota ?? '-' }}</td>
                        <td class="py-3 px-6 text-gray-600">{{ $p->alamat ?? '-' }}</td>
                        @if($adalahAdmin)
                            <td class="py-3 px-6 text-right">
                                <a href="{{ url('/pelanggan/' . $p->id . '/edit') }}" class="text-blue-600 hover:underline text-xs font-semibold">Ubah</a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-gray-400">Belum ada data pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $pelanggans->links() }}</div>
</div>
@endsection
