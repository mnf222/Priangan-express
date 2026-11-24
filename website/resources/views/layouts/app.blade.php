<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - Priangan Kilat Express</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        /* Cetak laporan: sembunyikan menu, tampilkan isi saja */
        @media print {
            aside, header, .no-print { display: none !important; }
            html, body, .h-screen { height: auto !important; overflow: visible !important; display: block !important; }
            .overflow-hidden, .overflow-y-auto { overflow: visible !important; }
            .ml-64 { margin-left: 0 !important; }
            main { padding: 0 !important; }
        }
    </style>
</head>
@php
    $user = auth()->user();
    $inisial = strtoupper(\Illuminate\Support\Str::substr($user->name, 0, 2));
    $labelPeran = ['admin' => 'Admin Loket', 'manajer' => 'Manajer', 'kurir' => 'Kurir'][$user->peran] ?? $user->peran;
    $aktif = 'flex items-center px-3 py-2.5 bg-gray-800/60 text-blue-400 rounded-lg';
    $biasa = 'flex items-center px-3 py-2.5 text-gray-400 hover:text-white hover:bg-gray-800/40 rounded-lg transition-colors';
    $judulMenu = 'px-3 mt-6 mb-2 text-xs font-semibold text-gray-500 uppercase tracking-wider';
@endphp
<body class="bg-[#F4F6F9] flex h-screen overflow-hidden">

    <!-- SIDEBAR -->
    <aside class="w-64 bg-[#161E2D] h-full flex flex-col shadow-xl z-20 fixed">
        <div class="flex items-center justify-center h-20 border-b border-gray-700/50 px-4">
            <div class="flex items-center space-x-3">
                <img src="{{ asset('Images/Logo-priangan-kilat.png') }}" alt="Logo" style="width:56px; height:58px; object-fit:contain; flex-shrink:0;">
                <div>
                    <h1 class="text-white font-bold text-lg leading-tight tracking-wide">Priangan Kilat</h1>
                    <p class="text-gray-400 text-xs font-medium">EXPRESS</p>
                </div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-1">
            @if($user->peran === 'admin')
                <div class="px-3 mb-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Transaksi</div>
                <a href="{{ url('/paket') }}" class="{{ request()->is('paket', 'paket/*', 'dashboard/loket') && request('status') !== 'Transit' ? $aktif : $biasa }}">
                    <span class="text-sm font-medium">Paket</span>
                </a>
                <a href="{{ url('/paket?status=Transit') }}" class="{{ request()->is('paket') && request('status') === 'Transit' ? $aktif : $biasa }}">
                    <span class="text-sm font-medium">Penugasan Kurir</span>
                </a>
                <a href="{{ url('/setoran-cod') }}" class="{{ request()->is('setoran-cod') ? $aktif : $biasa }}">
                    <span class="text-sm font-medium">Setoran COD</span>
                </a>

                <div class="{{ $judulMenu }}">Master Data</div>
                <a href="{{ url('/kurir') }}" class="{{ request()->is('kurir*') ? $aktif : $biasa }}"><span class="text-sm font-medium">Data Kurir</span></a>
                <a href="{{ url('/pelanggan') }}" class="{{ request()->is('pelanggan*') ? $aktif : $biasa }}"><span class="text-sm font-medium">Data Pelanggan</span></a>
                <a href="{{ url('/tarif') }}" class="{{ request()->is('tarif') ? $aktif : $biasa }}"><span class="text-sm font-medium">Lihat Tarif</span></a>
                <a href="{{ url('/impor-csv') }}" class="{{ request()->is('impor-csv') ? $aktif : $biasa }}"><span class="text-sm font-medium">Impor Data CSV</span></a>
            @endif

            @if($user->peran === 'manajer')
                <div class="px-3 mb-2 text-xs font-semibold text-gray-500 uppercase tracking-wider">Manajer</div>
                <a href="{{ url('/dashboard/manajer') }}" class="{{ request()->is('dashboard/manajer') ? $aktif : $biasa }}"><span class="text-sm font-medium">Dashboard</span></a>
                <a href="{{ url('/tarif') }}" class="{{ request()->is('tarif') ? $aktif : $biasa }}"><span class="text-sm font-medium">Tarif &amp; Zona</span></a>
                <a href="{{ url('/laporan') }}" class="{{ request()->is('laporan') ? $aktif : $biasa }}"><span class="text-sm font-medium">Laporan</span></a>

                <div class="{{ $judulMenu }}">Data (hanya lihat)</div>
                <a href="{{ url('/kurir') }}" class="{{ request()->is('kurir*') ? $aktif : $biasa }}"><span class="text-sm font-medium">Data Kurir</span></a>
                <a href="{{ url('/pelanggan') }}" class="{{ request()->is('pelanggan*') ? $aktif : $biasa }}"><span class="text-sm font-medium">Data Pelanggan</span></a>
            @endif

            <div class="{{ $judulMenu }}">Akun</div>
            <a href="{{ route('password.ganti') }}" class="{{ request()->is('ganti-password') ? $aktif : $biasa }}"><span class="text-sm font-medium">Ganti Password</span></a>
        </nav>

        <!-- Logout (POST + CSRF) -->
        <div class="p-4 border-t border-gray-700/50">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center px-3 py-2 text-red-400 hover:text-red-300 hover:bg-red-400/10 rounded-lg transition-colors">
                    <span class="text-sm font-medium">Keluar Sistem</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- KONTEN -->
    <div class="flex-1 flex flex-col h-full overflow-hidden ml-64">
        <header class="h-20 bg-white shadow-sm flex items-center justify-between px-8 z-10 shrink-0 border-b border-gray-100">
            <div>
                <h2 class="text-xl font-bold text-gray-800">@yield('page_title', 'Dashboard')</h2>
                <p class="text-sm text-gray-500">@yield('page_subtitle')</p>
            </div>

            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold mr-3 border border-blue-200">
                    {{ $inisial }}
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-700">{{ $user->name }}</p>
                    <p class="text-xs text-gray-500 font-medium">{{ $labelPeran }}</p>
                </div>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-8">
            @if(session('success'))
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm no-print">
                    <p class="text-sm font-medium text-green-700">{{ session('success') }}</p>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm no-print">
                    <p class="text-sm font-medium text-red-700">{{ session('error') }}</p>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
