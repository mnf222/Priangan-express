{{-- Indikator posisi paket: Diterima > Transit > Dikirim > Terkirim (atau Retur). Pakai: @include('partials.stepper', ['status' => ...]) --}}
@php
    $langkah = ['Diterima', 'Transit', 'Dikirim', $status === 'Retur' ? 'Retur' : 'Terkirim'];
    $posisi = match ($status) {
        'Transit' => 1,
        'Dikirim', 'Gagal Kirim' => 2,
        'Terkirim', 'Retur' => 3,
        default => 0,
    };
    $warnaKini = match ($status) {
        'Terkirim' => 'bg-green-500',
        'Retur' => 'bg-red-500',
        'Gagal Kirim' => 'bg-orange-500',
        default => 'bg-blue-600',
    };
@endphp
<ol class="flex w-full" aria-label="Posisi paket">
    @foreach($langkah as $i => $nama)
        @php
            $lewat = $i < $posisi;
            $kini = $i === $posisi;
            $namaTampil = ($kini && $status === 'Gagal Kirim') ? 'Gagal Kirim' : $nama;
        @endphp
        <li class="flex-1 flex flex-col items-center relative">
            @if($i > 0)
                <span class="absolute h-1 {{ $i <= $posisi ? 'bg-blue-600' : 'bg-gray-200' }}" style="top:14px; left:-50%; width:100%;"></span>
            @endif
            <span class="relative flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold text-white {{ $lewat ? 'bg-blue-600' : ($kini ? $warnaKini : 'bg-gray-300') }}" style="z-index:1;">
                {{ ($lewat || ($kini && $status === 'Terkirim')) ? '✓' : $i + 1 }}
            </span>
            <span class="mt-2 text-xs text-center font-semibold {{ ($lewat || $kini) ? 'text-gray-800' : 'text-gray-400' }}">{{ $namaTampil }}</span>
        </li>
    @endforeach
</ol>
