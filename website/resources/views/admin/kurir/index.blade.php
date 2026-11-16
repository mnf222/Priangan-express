@extends('layouts.app')

@section('title', 'Data Kurir')
@section('page_title', 'Data Kurir')
@section('page_subtitle', auth()->user()->peran === 'admin' ? 'Kelola akun kurir' : 'Daftar kurir (hanya lihat)')

@section('content')
@php $adalahAdmin = auth()->user()->peran === 'admin'; @endphp
<div class="max-w-6xl mx-auto">
    @if($adalahAdmin)
        <div class="flex justify-end mb-6">
            <a href="{{ url('/kurir/tambah') }}" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2.5 rounded-lg shadow-sm">+ Tambah Kurir</a>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase">
                <tr>
                    <th class="py-3 px-6">Kode</th>
                    <th class="py-3 px-6">Nama</th>
                    <th class="py-3 px-6">Telepon</th>
                    <th class="py-3 px-6">Status</th>
                    <th class="py-3 px-6">Paket Dikirim</th>
                    @if($adalahAdmin)<th class="py-3 px-6">Aksi</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($kurirs as $k)
                    <tr>
                        <td class="py-3 px-6 font-mono font-semibold">{{ $k->kode_user }}</td>
                        <td class="py-3 px-6">{{ $k->name }}</td>
                        <td class="py-3 px-6">{{ $k->telepon ?? '-' }}</td>
                        <td class="py-3 px-6">
                            @if($k->aktif)
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Nonaktif</span>
                            @endif
                            @if($k->wajib_ganti_password)
                                <div class="text-xs text-orange-600 mt-1">wajib ganti password</div>
                            @endif
                        </td>
                        <td class="py-3 px-6">{{ $k->dibawa }} / 20</td>
                        @if($adalahAdmin)
                            <td class="py-3 px-6">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ url('/kurir/' . $k->id . '/edit') }}" class="text-blue-600 hover:underline text-xs font-semibold">Ubah</a>

                                    @if($k->aktif)
                                        <form action="{{ url('/kurir/' . $k->id . '/nonaktifkan') }}" method="POST" onsubmit="return confirm('Nonaktifkan kurir {{ $k->kode_user }}?')">
                                            @csrf
                                            <button type="submit" class="text-red-600 hover:underline text-xs font-semibold">Nonaktifkan</button>
                                        </form>
                                    @else
                                        <form action="{{ url('/kurir/' . $k->id . '/aktifkan') }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-green-700 hover:underline text-xs font-semibold">Aktifkan</button>
                                        </form>
                                    @endif

                                    <form action="{{ url('/kurir/' . $k->id . '/reset-password') }}" method="POST" class="flex items-center gap-1">
                                        @csrf
                                        <input type="text" name="password" required minlength="8" placeholder="Password sementara"
                                            class="border border-gray-300 rounded px-2 py-1 text-xs w-36">
                                        <button type="submit" class="text-orange-600 hover:underline text-xs font-semibold">Reset</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-gray-400">Belum ada data kurir.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($errors->any())
        <p class="mt-4 text-sm text-red-600">{{ $errors->first() }}</p>
    @endif

    <div class="mt-4">{{ $kurirs->links() }}</div>
</div>
@endsection
