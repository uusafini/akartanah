@php
    use App\Support\Situs;
    $galuh = in_array('seri-galuh', (array) $p->collections);
    $label = $galuh ? 'Seri Galuh' : ($p->badge ?: \Illuminate\Support\Str::after((string) $p->line, 'AkarTanah '));
    $harga = $p->variants_min_price ?? $p->variants->min('price');
    $coret = $p->relationLoaded('variants') ? optional($p->variants->firstWhere('price', $harga))->compare_price : null;
    $habis = \App\Support\Ketersediaan::produkHabis($p);
@endphp
<article class="rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] overflow-hidden flex flex-col shadow-2xs hover:border-[#2D4F3E] transition">
    <a href="{{ route('produk', $p->slug) }}" class="text-left flex-1 flex flex-col">
        <div class="relative aspect-square w-full bg-[#ECE7DC]">
            @if ($p->image)
                <img src="{{ Situs::gambar($p->image) }}" alt="{{ $p->name }} — AkarTanah" width="240" height="240" class="w-full h-full object-cover" @if (($lazy ?? true)) loading="lazy" @endif decoding="async">
            @endif
            @if ($habis)<span class="at-kartu-habis">Stok habis</span>@endif
            @if ($label)
                <span @class(['absolute top-2 left-2 px-2 py-0.5 rounded-md text-[12px] font-semibold bg-[#2D4F3E] text-[#FAF8EF]', 'at-gl-badge' => $galuh])>
                    @if ($galuh)<img src="{{ Situs::aset('d49e35da2254.webp') }}" alt="" aria-hidden="true" class="at-gl-ic">@endif{{ $label }}
                </span>
            @endif
        </div>
        <div class="px-3 pt-2.5 space-y-1">
            <span class="text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5C635E] block truncate">{{ $p->subcategory ?: $p->category?->name }}</span>
            <h3 class="text-[14px] font-semibold text-[#242926] leading-snug line-clamp-2 min-h-[39px]">{{ $p->name }}</h3>
            <span class="flex items-center gap-1.5 flex-wrap">
                @if (($p->variants_count ?? 0) > 1)
                    <span class="inline-block px-1.5 py-0.5 rounded bg-[#F6F4EE] text-[11px] text-[#5C635E]">{{ $p->variants_count }} varian</span>
                @endif
                @if ($p->status === 'Uji pasar')
                    <span class="inline-block px-1.5 py-0.5 rounded bg-[#FBEDE6] text-[11px] text-[#A4543B]">Stok terbatas</span>
                @endif
            </span>
        </div>
    </a>
    <div class="px-3 pb-3 pt-1.5 flex items-center justify-between gap-2">
        @if ($harga !== null)
            <p class="text-[16px] font-bold text-[#BA532D] at-pricetag">@if (($p->variants_count ?? 1) > 1)<span class="sr-only">Mulai </span>@endif @include('situs.partials.harga', ['n' => $harga])</p>
        @endif
        @if ($coret)<s class="at-old">{{ Situs::rupiah($coret) }}</s>@endif
        @php $satu = ($p->variants_count ?? 0) === 1 && $p->relationLoaded('variants') ? $p->variants->first() : null; @endphp
        <a href="{{ route('produk', $p->slug) }}" @if ($satu && ! $habis) data-tambah="{{ $satu->id }}" aria-label="Tambah {{ $p->name }} ke keranjang" @else aria-label="Pilih varian {{ $p->name }}" @endif class="tap-target relative w-9 h-9 rounded-full bg-[#2D4F3E] hover:bg-[#1E3D22] text-[#FAF8EF] flex items-center justify-center shrink-0 transition at-hitb"><x-ikon nama="plus" class="w-4 h-4" /></a>
    </div>
</article>
