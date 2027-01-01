@php
    $menu = [
        ['beranda', 'Beranda', route('beranda'), '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline>'],
        ['panduan', 'Panduan', route('panduan.index'), '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>'],
        ['katalog', 'Katalog', route('katalog'), '<rect height="7" rx="1" width="7" x="3" y="3"></rect><rect height="7" rx="1" width="7" x="14" y="3"></rect><rect height="7" rx="1" width="7" x="14" y="14"></rect><rect height="7" rx="1" width="7" x="3" y="14"></rect>'],
        ['layanan', 'Layanan', route('layanan'), '<path d="M2 22v-5l5-5 5 5-5 5z"></path><path d="M9.5 14.5 16 8"></path><path d="m17 2 5 5-.5.5a3.53 3.53 0 0 1-5 0s0 0 0 0a3.53 3.53 0 0 1 0-5L17 2"></path>'],
        ['profil', 'Profil', route('profil'), '<path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"></path><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"></path><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"></path><path d="M10 6h4"></path><path d="M10 10h4"></path><path d="M10 14h4"></path><path d="M10 18h4"></path>'],
    ];
@endphp
<nav aria-label="Navigasi Utama" class="fixed bottom-0 sm:bottom-4 left-1/2 -translate-x-1/2 z-40 w-full max-w-[480px] h-[74px] px-2 bg-[#1E3D22] border-t border-x border-[#FAF8EF]/15 sm:rounded-b-[34px] grid grid-cols-5 items-center box-border">
    @foreach ($menu as [$kunci, $label, $url, $ikon])
        @php $on = ($aktif ?? null) === $kunci; @endphp
        <a href="{{ $url }}" @if ($on) aria-current="page" @endif class="flex flex-col items-center justify-center gap-1 py-1">
            <div @class(['px-3.5 py-1 rounded-full transition', 'bg-[#B5DC7C] text-[#1E3D22]' => $on, 'text-[#FAF8EF]/75 hover:text-[#FAF8EF]' => ! $on])>
                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $on ? '2.2' : '1.75' }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon !!}</svg>
            </div>
            <span @class(['text-[12px] leading-none font-semibold', 'text-[#FAF8EF]' => $on, 'text-[#FAF8EF]/75' => ! $on])>{{ $label }}</span>
        </a>
    @endforeach
</nav>
