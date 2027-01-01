@extends('situs.layout')
@php
    use App\Support\Situs;
    use Illuminate\Support\Str;
    $p = $produk;
    $galuh = in_array('seri-galuh', (array) $p->collections);
    $v1 = $p->variants->first();
    $harga = $p->variants->pluck('price');
    $gambar = collect([$p->image])->merge($p->variants->pluck('image'))->merge((array) $p->gallery)->filter()->unique()->values();
    $judul = $p->seo_title ?: $p->name;
    $deskripsi = $p->seo_description ?: ($p->short_description ?: Str::limit(strip_tags((string) $p->description), 155));
    $gambarOg = $p->image ? Situs::gambar($p->image) : null;
    $ogTipe = 'product';
    $kategori = $p->category;
    $label = $galuh ? 'Seri Galuh' : Str::after((string) $p->line, 'AkarTanah ');
    $pesanWa = fn ($v, $q = 1) => Situs::wa("Halo AkarTanah, saya mau pesan:\n{$p->name} – {$v->name}\nJumlah: {$q}\nHarga: ".Situs::rupiah($v->price)."\n".route('produk', $p->slug));
@endphp
@push('head')
    <meta property="product:price:amount" content="{{ $v1?->price }}">
    <meta property="product:price:currency" content="IDR">
@endpush
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $p->name,
    'description' => $p->short_description ?: Str::limit(strip_tags((string) $p->description), 300),
    'image' => $gambar->map(fn ($g) => Situs::gambar($g))->all(),
    'sku' => $v1?->sku,
    'brand' => ['@type' => 'Brand', 'name' => 'AkarTanah'],
    'category' => $kategori?->name,
    'offers' => $p->variants->count() > 1 ? [
        '@type' => 'AggregateOffer', 'priceCurrency' => 'IDR', 'lowPrice' => $harga->min(), 'highPrice' => $harga->max(),
        'offerCount' => $p->variants->count(), 'availability' => 'https://schema.org/InStock', 'url' => route('produk', $p->slug),
    ] : ($v1 ? [
        '@type' => 'Offer', 'priceCurrency' => 'IDR', 'price' => $v1->price, 'availability' => 'https://schema.org/InStock', 'url' => route('produk', $p->slug),
        'seller' => ['@type' => 'Organization', 'name' => 'AkarTanah'],
    ] : null),
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => array_values(array_filter([
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Katalog', 'item' => route('katalog')],
        $kategori?->menu ? ['@type' => 'ListItem', 'position' => 2, 'name' => $kategori->menu, 'item' => route('katalog', ['menu' => $kategori->menu])] : null,
        ['@type' => 'ListItem', 'position' => $kategori?->menu ? 3 : 2, 'name' => $p->name, 'item' => route('produk', $p->slug)],
    ])),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] bg-[#F6F4EE] flex flex-col relative box-border">
    <div class="sticky top-0 sm:top-4 inset-x-0 z-30 h-[64px] px-3.5 flex items-center justify-between gap-3 pointer-events-none bg-transparent border-b border-transparent">
        <a href="{{ url()->previous() !== url()->current() && str_starts_with(url()->previous(), url('/')) ? url()->previous() : route('katalog') }}" aria-label="Kembali" class="tap-target relative pointer-events-auto w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition bg-black/50 hover:bg-black/70 text-white shadow-sm at-hitb"><x-ikon nama="arrow-left" class="w-[18px] h-[18px]" /></a>
        <span class="flex-1"></span>
        <button type="button" data-bagikan="{{ route('produk', $p->slug) }}" data-judul="{{ $p->name }}" data-jenis="Produk" data-gambar="{{ $gambarOg }}" aria-label="Bagikan produk" class="tap-target pointer-events-auto relative w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition bg-black/50 hover:bg-black/70 text-white shadow-sm at-hitb"><x-ikon nama="share2" class="w-[18px] h-[18px]" /></button>
        <a href="{{ route('keranjang') }}" aria-label="Buka keranjang belanja" class="tap-target pointer-events-auto relative w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition bg-black/50 hover:bg-black/70 text-white shadow-sm at-hitb"><x-ikon nama="shopping-cart" class="w-[18px] h-[18px]" /><span data-keranjang-n hidden class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#BA532D] text-white text-[11px] font-bold flex items-center justify-center border border-white">0</span></a>
    </div>

    <div class="flex-1 -mt-[64px] pb-6">
        {{-- Galeri foto; thumbnail di bawahnya --}}
        <div class="relative w-full aspect-square bg-[#ECE7DC]">
            <div class="w-full h-full flex overflow-x-auto snap-x snap-mandatory no-scrollbar [scrollbar-width:none]" aria-label="Galeri foto produk" data-galeri>
                @foreach ($gambar as $g)
                    <div class="relative w-full h-full shrink-0 snap-center" data-slide="{{ Situs::gambar($g) }}">
                        <img src="{{ Situs::gambar($g) }}" alt="{{ $loop->first ? $p->name : $p->name.' foto '.$loop->iteration }}" width="480" height="480" class="w-full h-full object-cover" @if ($loop->first) fetchpriority="high" data-gambar-utama @else loading="lazy" @endif decoding="async">
                        @if ($loop->first)
                            <span @class(['absolute bottom-3 left-3 max-w-[75%] px-2.5 py-1 rounded-full bg-[#2D4F3E]/95 text-[#FAF8EF] text-[12px] font-semibold truncate', 'at-gl-cap' => $galuh])>
                                @if ($galuh)<img src="{{ Situs::aset('d49e35da2254.webp') }}" alt="" aria-hidden="true" class="at-gl-ic">@endif{{ collect([$kategori?->menu, $label])->filter()->unique()->join(' • ') }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($gambar->count() > 1)
                <span class="absolute right-3 bottom-3 px-2.5 py-1 rounded-full bg-black/55 text-white text-[12px] font-medium tabular-nums"><span data-galeri-n>1</span>/{{ $gambar->count() }}</span>
            @endif
        </div>
        @if ($gambar->count() > 1)
            {{-- Thumbnail: satu baris, 5 terlihat, sisanya digeser --}}
            <div class="at-thumb" role="group" aria-label="Pilih foto produk" data-galeri-thumb>
                @foreach ($gambar as $g)
                    <button type="button" class="at-thumb-i" data-ke="{{ $loop->index }}" aria-label="Lihat foto {{ $loop->iteration }} dari {{ $gambar->count() }}" @if ($loop->first) aria-current="true" @endif>
                        <img src="{{ Situs::gambar($g) }}" alt="" width="72" height="72" loading="lazy" decoding="async">
                    </button>
                @endforeach
            </div>
        @endif

        <div class="relative z-10 bg-[#F6F4EE] space-y-2.5">
            {{-- Harga & judul --}}
            <div class="bg-[#F6F4EE] px-4 py-3.5 border-y border-[#E4DDCF] space-y-2">
                <div class="flex items-baseline justify-between gap-2">
                    <div class="flex items-baseline gap-2 flex-wrap">
                        @if ($v1)
                            <span class="text-[22px] font-bold text-[#BA532D] leading-none" data-harga>{{ Situs::rupiah($v1->price) }}</span>
                            <span class="at-oldwrap" data-coret-wrap @if (! $v1->compare_price) hidden @endif><s class="at-old" data-coret>{{ $v1->compare_price ? Situs::rupiah($v1->compare_price) : '' }}</s></span>
                        @endif
                        @if ($batch)
                            <a href="{{ route('batch', $batch->code) }}" class="atp-kmchip at-hitb">Kartu Mutu ✓</a>
                        @endif
                    </div>
                    @php $asalStok = $p->status === 'Uji pasar' ? 'Stok terbatas' : 'Tersedia'; @endphp
                    <span class="text-[12px] font-medium text-[#2D4F3E]" data-stok-teks data-asal="{{ $asalStok }}">{{ ($v1 ? \App\Support\Ketersediaan::status($v1) : null) ?? $asalStok }}</span>
                </div>
                <nav aria-label="Jalur kategori" class="flex items-center flex-wrap gap-x-1 gap-y-0.5 text-[12px] text-[#5C635E]">
                    <a href="{{ route('katalog') }}" class="hover:text-[#2D4F3E] hover:underline at-hitb">Katalog</a>
                    @if ($kategori?->menu)
                        <x-ikon nama="chevron-right" class="w-3 h-3" />
                        <a href="{{ route('katalog', ['menu' => $kategori->menu]) }}" class="hover:text-[#2D4F3E] hover:underline at-hitb">{{ $kategori->menu }}</a>
                    @endif
                    @if ($p->subcategory)
                        <x-ikon nama="chevron-right" class="w-3 h-3" />
                        <span class="font-medium text-[#2D4F3E]">{{ $p->subcategory }}</span>
                    @endif
                </nav>
                <div class="text-[16px] font-bold text-[#242926] leading-snug">
                    @if ($label)<span class="inline-block mr-1.5 px-1.5 py-0.5 rounded-md bg-[#2D4F3E] text-[#FAF8EF] text-[11px] font-bold uppercase align-middle">{{ $label }}</span>@endif
                    <h1 class="inline text-[16px] font-bold">{{ $p->name }}</h1>
                </div>
                @if ($p->short_description)
                    <p class="text-[13px] text-[#3D4440] leading-relaxed">{{ $p->short_description }}</p>
                @endif
                @if ($v1)
                    <div class="flex items-center justify-end pt-1 text-[12px] text-[#5C635E]"><span class="font-medium text-[#5C635E] tabular-nums" data-sku>{{ $v1->sku }}</span></div>
                @endif
            </div>

            {{-- Jaminan --}}
            <div class="bg-[#FFFFFF] px-4 py-3 border-y border-[#E4DDCF] space-y-2.5 text-[12px]">
                <div class="flex items-start gap-2 text-[#2D4F3E] font-semibold">
                    <x-ikon nama="shield-check" class="w-4 h-4 shrink-0 mt-0.5" />
                    <span class="flex-1">Diperiksa sebelum dikirim dan dilindungi Garansi Produk.</span>
                    <a href="{{ route('halaman', 'garansi') }}" class="shrink-0 underline underline-offset-2 text-[#BA532D] at-hitb">Garansi</a>
                </div>
                @if ($batch)
                    <div class="flex items-start gap-2 text-[#5C635E]">
                        <svg class="shrink-0 mt-0.5" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect height="7" rx="1" width="7" x="3" y="3"></rect><rect height="7" rx="1" width="7" x="14" y="3"></rect><rect height="7" rx="1" width="7" x="3" y="14"></rect><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"></path></svg>
                        <span class="flex-1">Kartu Mutu per batch: cek asal bahan dan hasil uji.</span>
                        <a href="{{ route('batch', $batch->code) }}" class="shrink-0 underline underline-offset-2 text-[#2D4F3E] font-semibold at-hitb">Cek batch</a>
                    </div>
                @endif
            </div>

            {{-- Varian & jumlah --}}
            @if ($p->variants->isNotEmpty())
                <div class="bg-[#F6F4EE] px-4 py-3.5 border-y border-[#E4DDCF] space-y-3.5" data-varian data-nama="{{ $p->name }}" data-url="{{ route('produk', $p->slug) }}" data-wa="{{ preg_replace('/\D/', '', (string) Situs::cfg('whatsapp')) }}">
                    <fieldset class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <legend class="text-[14px] font-semibold text-[#242926]">Pilih varian</legend>
                            <span class="text-[12px] font-medium text-[#BA532D]" data-varian-nama>{{ $v1->name }}</span>
                        </div>
                        @php $stok1 = \App\Support\Ketersediaan::status($v1); @endphp
                        <span class="at-stok" data-stok-label data-s="{{ $stok1 }}" @if (! $stok1) hidden @endif>{{ $stok1 }}</span>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($p->variants as $v)
                                <label @class(['atp-var p-1.5 rounded-xl border text-left flex flex-col gap-1.5 transition bg-[#FFFFFF] text-[#242926] border-[#E4DDCF] hover:border-[#BA532D] cursor-pointer', 'is-habis' => \App\Support\Ketersediaan::status($v) === 'Habis'])>
                                    @php $stokV = \App\Support\Ketersediaan::status($v); @endphp
                                    <input type="radio" name="varian" value="{{ $v->id }}" class="sr-only" @checked($loop->first)
                                        data-nama="{{ $v->name }}" data-harga="{{ $v->price }}" data-sku="{{ $v->sku }}" data-stok="{{ $stokV }}"
                                        data-coret="{{ $v->compare_price ? Situs::rupiah($v->compare_price) : '' }}" data-gambar="{{ $v->image ? Situs::gambar($v->image) : '' }}">
                                    <div class="w-full aspect-square rounded-xl overflow-hidden bg-[#ECE7DC]">
                                        @if ($v->image || $p->image)<img src="{{ Situs::gambar($v->image ?: $p->image) }}" alt="" class="w-full h-full object-cover" loading="lazy" decoding="async">@endif
                                    </div>
                                    <div class="px-0.5">
                                        <span class="text-[12px] font-semibold block leading-tight line-clamp-1">{{ $v->name }}</span>
                                        <span class="atp-var-h text-[12px] font-medium block mt-0.5 text-[#BA532D]">{{ Situs::rupiah($v->price) }}</span>
                                        @if ($v->compare_price)<s class="at-old">{{ Situs::rupiah($v->compare_price) }}</s>@endif
                                        @if (in_array($stokV, ['Habis', 'Pre-order'], true))<span class="at-var-stok">{{ $stokV }}</span>@endif
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="flex items-center justify-between pt-2 border-t border-[#E4DDCF]">
                        <span class="text-[14px] font-semibold text-[#242926]" id="label-jumlah">Jumlah pesanan</span>
                        <div class="inline-flex items-center rounded-xl bg-[#FFFFFF] border border-[#E4DDCF]" role="group" aria-labelledby="label-jumlah">
                            <button type="button" data-jumlah="-1" aria-label="Kurangi jumlah" class="tap-target relative w-9 h-8 flex items-center justify-center text-[#242926] at-hitb"><x-ikon nama="minus" class="w-3.5 h-3.5" /></button>
                            <span class="w-9 text-center text-[14px] font-bold text-[#242926]" data-jumlah-n aria-live="polite">1</span>
                            <button type="button" data-jumlah="1" aria-label="Tambah jumlah" class="tap-target relative w-9 h-8 flex items-center justify-center text-[#242926] at-hitb"><x-ikon nama="plus" class="w-3.5 h-3.5" /></button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Spesifikasi --}}
            <section class="bg-[#F6F4EE] px-4 py-4 border-y border-[#E4DDCF] space-y-3">
                <h2 class="text-[16px] font-bold text-[#242926]">Spesifikasi Produk</h2>
                <dl class="text-[14px] space-y-2.5">
                    @foreach (array_filter([
                        'Kategori' => collect([$kategori?->menu, $kategori?->name, $p->subcategory])->filter()->unique()->join(' › '),
                        'SKU' => $v1?->sku,
                        'Merek' => 'AkarTanah',
                        'Lini' => $p->line,
                        'Berat' => $v1?->weight_gram ? number_format($v1->weight_gram, 0, ',', '.').' gram' : null,
                        'Dikirim dari' => Situs::cfg('alamat'),
                    ]) as $k => $isi)
                        <div class="grid grid-cols-[38%_1fr] gap-3"><dt class="text-[#5C635E]">{{ $k }}</dt><dd class="text-[#242926]" @if ($k === 'SKU') data-sku @endif>{{ $isi }}</dd></div>
                    @endforeach
                </dl>
            </section>

            {{-- Keterangan teknis --}}
            @if ($p->specs || $p->suitability || $p->limitation)
                <section class="bg-[#F6F4EE] px-4 py-4 border-y border-[#E4DDCF] space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-[10px] bg-[#EDF6E4] text-[#2D4F3E] border border-[#CFE4BC] flex items-center justify-center shrink-0" aria-hidden="true"><x-ikon nama="flask-conical" class="w-4 h-4" /></span>
                        <h2 class="text-[16px] font-bold text-[#242926]">Keterangan Teknis</h2>
                    </div>
                    @if ($p->specs)
                        <div class="rounded-xl border border-[#E4DDCF] overflow-hidden text-[14px]">
                            @foreach ($p->specs as $s)
                                <div @class(['grid grid-cols-[42%_1fr] gap-3 px-3 py-2.5', 'bg-[#FFFFFF]' => $loop->odd, 'bg-[#F6F4EE]' => $loop->even])>
                                    <span class="text-[#5C635E]">{{ $s['label'] ?? '' }}</span><span class="font-semibold text-[#242926]">{{ $s['value'] ?? '' }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-2 text-[14px]">
                        @if ($p->suitability)
                            <div class="p-3 rounded-xl bg-[#EDF6E4] border border-[#CFE4BC]"><span class="font-semibold text-[#2D4F3E] block mb-0.5">Cocok untuk</span><span class="text-[#242926]">{{ $p->suitability }}</span></div>
                        @endif
                        @if ($p->limitation)
                            <div class="p-3 rounded-xl bg-[#FBEDE6] border border-[#F0CDBE]"><span class="font-semibold text-[#A4543B] block mb-0.5">Perlu diperhatikan</span><span class="text-[#242926]">{{ $p->limitation }}</span></div>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Deskripsi --}}
            @if ($p->description)
                <section class="bg-[#F6F4EE] px-4 py-4 border-y border-[#E4DDCF] space-y-3">
                    <h2 class="text-[16px] font-bold text-[#242926]">Deskripsi Produk</h2>
                    <div class="space-y-3 text-[14px] text-[#3D4440] leading-relaxed">
                        @foreach (preg_split("/\n\s*\n/", trim($p->description)) as $par)
                            <p>{!! nl2br(e($par)) !!}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Panduan terkait --}}
            @if ($panduan->isNotEmpty())
                <section class="bg-[#F6F4EE] px-4 py-4 border-y border-[#E4DDCF] space-y-3">
                    <h2 class="text-[16px] font-bold text-[#242926]">Panduan memakai produk ini</h2>
                    <ul class="space-y-2">
                        @foreach ($panduan as $a)
                            <li><a href="{{ route('panduan.show', $a->slug) }}" class="flex items-center gap-3 p-2 rounded-xl bg-[#FFFFFF] border border-[#E4DDCF] hover:border-[#2D4F3E]">
                                @if ($a->image)<img src="{{ Situs::gambar($a->image) }}" alt="" width="56" height="56" class="w-14 h-14 rounded-lg object-cover shrink-0" loading="lazy">@endif
                                <span class="text-[13px] font-semibold text-[#242926] leading-snug line-clamp-2">{{ $a->title }}</span>
                            </a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Produk lainnya --}}
            @if ($terkait->isNotEmpty())
                <section class="bg-[#F6F4EE] py-4 border-y border-[#E4DDCF] space-y-3">
                    <h2 class="px-4 text-[16px] font-bold text-[#242926]">Produk Lainnya dari AkarTanah</h2>
                    <div class="flex gap-2.5 overflow-x-auto px-4 scroll-px-4 pb-1 no-scrollbar snap-x">
                        @foreach ($terkait as $t)
                            <a href="{{ route('produk', $t->slug) }}" class="w-[132px] shrink-0 snap-start rounded-xl bg-[#FFFFFF] border border-[#E4DDCF] overflow-hidden text-left">
                                @if ($t->image)<img src="{{ Situs::gambar($t->image) }}" alt="{{ $t->name }}" width="132" height="132" class="w-full aspect-square object-cover bg-[#ECE7DC]" loading="lazy" decoding="async">@endif
                                <div class="p-2 space-y-1">
                                    <span class="text-[12px] font-medium text-[#242926] leading-snug line-clamp-2 min-h-[33px]">{{ $t->name }}</span>
                                    @if ($t->variants_min_price !== null)<span class="text-[14px] font-bold text-[#BA532D] block at-pricetag">@include('situs.partials.harga', ['n' => $t->variants_min_price])</span>@endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @include('situs.partials.footer', ['tanpaMedsos' => true])
        </div>
    </div>

    {{-- Tombol aksi bawah --}}
    @if ($v1)
        <div class="sticky bottom-0 sm:bottom-4 inset-x-0 z-30 h-[62px] bg-[#F6F4EE] border-t border-[#E4DDCF] flex items-stretch shadow-[0_-6px_20px_rgba(0,0,0,0.08)]">
            <a href="{{ Situs::wa('Halo AkarTanah, saya mau tanya tentang '.$p->name.': '.route('produk', $p->slug)) }}" target="_blank" rel="noopener" aria-label="Tanya lewat WhatsApp" title="Tanya lewat WhatsApp" class="w-[62px] bg-[#2D4F3E] hover:bg-[#1E3D22] text-[#FAF8EF] flex items-center justify-center border-r border-[#FAF8EF]/20 active:scale-95 transition shrink-0">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h7a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3H8.4L5 16.2V13a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3z"></path><path d="M15 8h4a3 3 0 0 1 3 3v4a3 3 0 0 1-3 3v3.2L15.6 18H13a3 3 0 0 1-3-3v-2" style="stroke:#B5532E"></path><circle cx="6.2" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle><circle cx="8.5" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle><circle cx="10.8" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle></svg>
            </a>
            <button type="button" data-ke-keranjang @disabled(\App\Support\Ketersediaan::status($v1) === 'Habis') class="flex-1 bg-[#2D4F3E] hover:bg-[#1E3D22] text-[#FAF8EF] flex items-center justify-center gap-2 px-2 active:scale-[0.99] transition border-r border-[#FAF8EF]/15" title="Tambah ke keranjang">
                <x-ikon nama="shopping-bag" class="w-[20px] h-[20px] shrink-0" /><span class="text-[14px] font-bold leading-tight">Keranjang</span>
            </button>
            <a href="{{ route('checkout') }}" data-beli aria-disabled="{{ \App\Support\Ketersediaan::status($v1) === 'Habis' ? 'true' : 'false' }}" class="flex-1 bg-[#BA532D] hover:bg-[#9F4423] text-white flex flex-col items-center justify-center px-3 active:scale-[0.99] transition">
                <span class="text-[14px] font-bold leading-tight">{{ match (\App\Support\Ketersediaan::status($v1)) { 'Habis' => 'Stok habis', 'Pre-order' => 'Pre-order', default => 'Beli sekarang' } }}</span>
                <span class="text-[12px] font-semibold text-white/90 leading-tight mt-0.5" data-total>{{ Situs::rupiah($v1->price) }}</span>
            </a>
        </div>
    @endif
</div>
@endsection
