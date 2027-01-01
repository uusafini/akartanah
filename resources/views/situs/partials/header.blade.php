@php use App\Support\Situs; @endphp
<header class="fixed top-0 sm:top-4 left-1/2 -translate-x-1/2 z-40 w-full max-w-[480px] h-[64px] px-4 max-[380px]:px-3 bg-[#1E3D22] border-b border-x border-[#FAF8EF]/15 sm:rounded-t-[34px] flex items-center justify-between gap-2 box-border">
    <a href="{{ route('beranda') }}" class="flex items-center gap-2 text-left min-w-0 shrink at-hit" aria-label="{{ Situs::cfg('nama', 'AkarTanah') }}, ke beranda">
        <span class="w-10 h-10 rounded-full bg-[#FAF8EF] flex items-center justify-center shrink-0 shadow-[0_0_0_2px_rgba(250,248,239,0.25)]">
            <img src="{{ Situs::aset('0c126dc78617.webp') }}" alt="" aria-hidden="true" width="29" height="29" class="w-[29px] h-[29px] block">
        </span>
        <div class="min-w-0 overflow-hidden">
            <span class="font-bold text-[18px] tracking-tight text-[#FAF8EF] whitespace-nowrap block leading-none">{{ Situs::cfg('nama', 'AkarTanah') }}</span>
            <span class="text-[11px] font-medium text-[#DFD4BD] uppercase whitespace-nowrap block mt-1 leading-none">Cisaga • Ciamis</span>
        </div>
    </a>
    <div class="flex items-center gap-1.5 max-[380px]:gap-1 shrink-0">
        <a href="{{ route('cari') }}" aria-label="Cari panduan atau katalog" class="tap-target relative w-9 h-9 rounded-full bg-[#2A522F] hover:bg-[#34643A] border border-[#FAF8EF]/20 flex items-center justify-center text-[#FAF8EF] transition at-hitb">
            <x-ikon nama="search" class="w-[18px] h-[18px]" />
        </a>
        <a href="{{ route('keranjang') }}" aria-label="Keranjang belanja" class="tap-target relative w-9 h-9 rounded-full bg-[#2A522F] hover:bg-[#34643A] border border-[#FAF8EF]/20 flex items-center justify-center text-[#FAF8EF] transition at-hitb">
            <svg class="w-[18px] h-[18px]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4.2h1.6a1.6 1.6 0 0 1 1.5 1.1L8.6 15.4"></path><path d="M5.9 7.6h14.7a.6.6 0 0 1 .6.8l-2 6.1a1.5 1.5 0 0 1-1.4 1H8.6"></path><path d="M8.6 15.4a1.6 1.6 0 0 0 0 3.2h10.9" style="stroke:#B5532E"></path><circle cx="9.8" cy="21" r="1.3" style="stroke:#B5532E"></circle><circle cx="17.6" cy="21" r="1.3" style="stroke:#B5532E"></circle></svg>
            <span data-keranjang-n hidden class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#BA532D] text-white text-[11px] font-bold flex items-center justify-center border border-[#1E3D22]">0</span>
        </a>
        <a href="{{ Situs::wa('Halo AkarTanah, saya mau bertanya.') }}" target="_blank" rel="noopener" class="h-9 pl-2.5 pr-3 rounded-full text-[12px] font-semibold inline-flex items-center gap-1 transition-colors duration-200 shadow-xs active:scale-95 bg-[#FAF8EF] hover:bg-white text-[#1E3D22] at-hit">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h7a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3H8.4L5 16.2V13a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3z"></path><path d="M15 8h4a3 3 0 0 1 3 3v4a3 3 0 0 1-3 3v3.2L15.6 18H13a3 3 0 0 1-3-3v-2" style="stroke:#B5532E"></path><circle cx="6.2" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle><circle cx="8.5" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle><circle cx="10.8" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle></svg>
            <span>Tanya WA</span>
        </a>
    </div>
</header>
