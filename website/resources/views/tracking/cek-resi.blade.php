<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Resi - Priangan Kilat Express</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
@php
    $warna = [
        'Diterima' => 'bg-blue-500',
        'Transit' => 'bg-indigo-500',
        'Dikirim' => 'bg-yellow-500',
        'Terkirim' => 'bg-green-500',
        'Retur' => 'bg-red-500',
    ];
@endphp
<body class="bg-[#F4F6F9] min-h-screen">
    <header class="bg-[#161E2D] py-6">
        <div class="max-w-2xl mx-auto px-4 text-center">
            <h1 class="text-white text-xl font-bold tracking-wide">Priangan Kilat Express</h1>
            <p class="text-gray-400 text-sm mt-1">Lacak kiriman Anda</p>
            <a href="{{ url('/login') }}" class="inline-block mt-3 text-xs text-gray-300 hover:text-white underline">Login Staf</a>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 py-8">
        <form action="{{ url('/') }}" method="GET" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
            <label for="resi" class="block text-sm font-semibold text-gray-600 mb-2">Nomor Resi</label>
            <div class="flex flex-col sm:flex-row gap-3">
                <input type="text" id="resi" name="resi" value="{{ $resi ?? old('resi') }}" required maxlength="30"
                    placeholder="Contoh: PKE-261115-0001"
                    class="flex-1 px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none uppercase">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-3 rounded-lg transition-colors">
                    Lacak
                </button>
            </div>
            @error('resi')
                <p class="text-sm text-red-600 mt-2">{{ $message }}</p>
            @enderror
        </form>

        @if($dicari && ! $errors->any())
            @if($hasil)
                <section class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-4 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-gray-100">
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wider">No. Resi</p>
                            <p class="font-mono font-bold text-lg text-blue-600">{{ $hasil['no_resi'] }}</p>
                        </div>
                        <span class="self-start sm:self-auto px-3 py-1 text-sm font-semibold rounded-full text-white {{ $warna[$hasil['status']] ?? 'bg-gray-500' }}">
                            {{ $hasil['status'] }}
                        </span>
                    </div>

                    <div class="py-6 border-b border-gray-100">
                        @include('partials.stepper', ['status' => $hasil['status']])
                    </div>

                    <div class="py-4 border-b border-gray-100">
                        <p class="text-xs text-gray-500 uppercase tracking-wider">Telepon Penerima</p>
                        <p class="font-semibold text-gray-800">{{ $hasil['telepon_penerima'] }}</p>
                    </div>

                    <h2 class="text-sm font-bold text-gray-800 mt-5 mb-4">Riwayat Pengiriman</h2>
                    <ol class="relative border-l-2 border-gray-200 ml-2 space-y-6">
                        @foreach($hasil['riwayat'] as $r)
                            <li class="ml-5">
                                <span style="left:-7px;" class="absolute mt-1.5 w-3 h-3 rounded-full {{ $loop->first ? ($warna[$r['status']] ?? 'bg-gray-500') : 'bg-gray-300' }}"></span>
                                <p class="font-semibold {{ $loop->first ? 'text-gray-900' : 'text-gray-600' }}">{{ $r['status'] }}</p>
                                @if($r['catatan'])
                                    <p class="text-sm text-gray-600">{{ $r['catatan'] }}</p>
                                @endif
                                <p class="text-xs text-gray-400 mt-0.5">{{ $r['waktu'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @else
                <div class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r-lg">
                    <p class="text-sm font-medium text-yellow-800">Nomor resi <span class="font-mono">{{ $resi }}</span> tidak ditemukan. Periksa kembali nomor resi Anda.</p>
                </div>
            @endif
        @endif
    </main>
</body>
</html>
