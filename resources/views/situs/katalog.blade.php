@extends('situs.layout')
@php
    use App\Support\Situs;
    $f = $filter;
    $judul = $f['cari'] ? 'Cari: '.$f['cari'] : ($judulHalaman === 'Semua produk' ? 'Katalog produk' : $judulHalaman);
    $deskripsi = $f['menu'] ? "Produk {$f['menu']} AkarTanah: harga, varian, dan cara pakai." : 'Katalog AkarTanah: cocopeat washed, media tanam, pupuk, pot, benih, dan perlengkapan urban farming. Harga jelas, bisa pesan lewat WhatsApp.';
    $kanonik = route('katalog', array_filter(['menu' => $f['menu'], 'lini' => $f['lini'], 'koleksi' => $f['koleksi'], 'page' => $produk->currentPage() > 1 ? $produk->currentPage() : null]));
    $tab = fn ($p) => route('katalog', array_filter($p + ['urut' => $f['urut'] !== 'rekomendasi' ? $f['urut'] : null]));
    $semua = ! $f['menu'] && ! $f['lini'] && ! $f['koleksi'];
@endphp
@push('head')
    @if ($produk->previousPageUrl())<link rel="prev" href="{{ $produk->previousPageUrl() }}">@endif
    @if ($produk->nextPageUrl())<link rel="next" href="{{ $produk->nextPageUrl() }}">@endif
@endpush
@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'ItemList',
    'name' => $judulHalaman,
    'itemListElement' => $produk->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $produk->firstItem() + $i, 'url' => route('produk', $p->slug), 'name' => $p->name])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('isi')
<div class="px-4 pt-3 space-y-4">
    <header class="atk-head">
        <div class="atk-hrow">
            <span class="atk-eyebrow">Katalog AkarTanah</span>
            <a href="{{ route('batch', ['pindai' => 1]) }}" class="atk-qr at-hit" aria-label="Pindai QR: cek batch produk"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect height="7" rx="1.2" width="7" x="3" y="3"></rect><rect height="7" rx="1.2" width="7" x="14" y="3"></rect><rect height="7" rx="1.2" width="7" x="3" y="14"></rect><path d="M14 14h3v3h-3zM20 14v.01M14 20.5h.01M17 20.5h4V17"></path></svg>Cek Batch</a>
        </div>
        <h1 class="atk-h1">{{ $judulHalaman }}</h1>
        <p class="atk-desc">Media tanam, perlengkapan, dan paket solusi berkebun.</p>
        <form action="{{ route('katalog') }}" method="get" role="search" class="atk-search" style="cursor:text">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg>
            <label for="cari-katalog" class="sr-only">Cari produk</label>
            <input id="cari-katalog" type="search" name="q" value="{{ $f['cari'] }}" placeholder="Cari produk, misalnya cocopeat atau pot" enterkeyhint="search" class="flex-1 min-w-0 bg-transparent outline-none text-[#242926] placeholder:text-[#5C635E]">
        </form>
    </header>

    <nav class="atk-rail no-scrollbar" aria-label="Kategori produk">
        <a href="{{ $tab([]) }}" @class(['akc-tile', 'on' => $semua]) title="Semua produk" @if ($semua) aria-current="page" @endif>
            <span class="akc-tile-ic"><x-ikon nama="layout-grid" class="w-5 h-5" /></span><span class="akc-tile-lb">Semua</span>
        </a>
        @foreach (config('situs.menu_katalog') as $m)
            @continue(empty($jumlahMenu[$m['menu']]))
            @php $on = $f['menu'] === $m['menu']; @endphp
            <a href="{{ $tab(['menu' => $m['menu']]) }}" @class(['akc-tile', 'on' => $on]) title="{{ $m['menu'] }}" @if ($on) aria-current="page" @endif>
                <span class="akc-tile-ic">
                    @isset($m['svg'])<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $m['svg'] !!}</svg>@else<x-ikon :nama="$m['ikon']" class="w-5 h-5" />@endisset
                </span>
                <span class="akc-tile-lb">{{ $m['label'] }}</span>
            </a>
        @endforeach
        @php $on = $f['lini'] === 'AkarTanah Originals'; @endphp
        <a href="{{ $tab(['lini' => 'AkarTanah Originals']) }}" @class(['akc-tile', 'on' => $on]) title="AkarTanah Originals">
            <span class="akc-tile-ic"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"></path></svg></span>
            <span class="akc-tile-lb">Originals</span>
        </a>
    </nav>

    <div class="atk-sticky">
        <div class="atk-tabs no-scrollbar top">
            <a href="{{ $tab([]) }}" @class(['atk-tab', 'on' => $semua])>Semua<span class="atk-tab-n">{{ $jumlahMenu['semua'] ?? 0 }}</span></a>
            @foreach (config('situs.menu_katalog') as $m)
                @continue(empty($jumlahMenu[$m['menu']]))
                <a href="{{ $tab(['menu' => $m['menu']]) }}" @class(['atk-tab', 'on' => $f['menu'] === $m['menu']])>{{ $m['label'] }}<span class="atk-tab-n">{{ $jumlahMenu[$m['menu']] }}</span></a>
            @endforeach
            <a href="{{ $tab(['lini' => 'AkarTanah Originals']) }}" @class(['atk-tab', 'on' => $f['lini'] === 'AkarTanah Originals'])>Originals<span class="atk-tab-n">{{ $jumlahMenu['originals'] ?? 0 }}</span></a>
        </div>
        <form class="atk-tools" method="get" action="{{ route('katalog') }}">
            @foreach (['menu', 'lini', 'koleksi'] as $k)
                @if ($f[$k])<input type="hidden" name="{{ $k }}" value="{{ $f[$k] }}">@endif
            @endforeach
            @if ($f['cari'])<input type="hidden" name="q" value="{{ $f['cari'] }}">@endif
            <span class="atk-count"><b>{{ $produk->total() }}</b> produk</span>
            <div class="flex items-center gap-1.5">
                <label class="atk-sort">
                    <span class="atk-sort-lb">Urutkan</span>
                    <select name="urut" data-kirim>
                        @foreach (['rekomendasi' => 'Disarankan', 'termurah' => 'Termurah', 'termahal' => 'Termahal', 'nama' => 'Nama A–Z'] as $v => $l)
                            <option value="{{ $v }}" @selected($f['urut'] === $v)>{{ $l }}</option>
                        @endforeach
                    </select>
                    <x-ikon nama="chevron-down" class="w-3.5 h-3.5" />
                </label>
                <noscript><button type="submit" class="atk-filter">OK</button></noscript>
            </div>
        </form>
    </div>

    @if ($produk->isEmpty())
        <div class="rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] p-6 text-center space-y-2">
            <p class="text-[15px] font-semibold">Produk yang kamu cari belum ada.</p>
            <p class="text-[13px] text-[#5C635E]">Coba kata lain, atau tanyakan langsung ke tim kami.</p>
            <a href="{{ Situs::wa('Halo AkarTanah, saya mencari produk: '.$f['cari']) }}" target="_blank" rel="noopener" class="inline-block mt-2 px-4 py-2 rounded-full bg-[#2D4F3E] text-[#FAF8EF] text-[13px] font-semibold">Tanya lewat WhatsApp</a>
        </div>
    @else
        <div class="grid grid-cols-2 gap-3">
            @foreach ($produk as $p)
                @include('situs.partials.kartu-produk', ['p' => $p, 'lazy' => $loop->index >= 4])
            @endforeach
        </div>
        @if ($produk->hasPages())
            <nav class="flex items-center justify-between gap-2 pt-1" aria-label="Halaman katalog">
                @if ($produk->previousPageUrl())
                    <a href="{{ $produk->previousPageUrl() }}" class="px-4 py-2 rounded-full bg-[#FFFFFF] border border-[#E4DDCF] text-[13px] font-semibold text-[#2D4F3E]">Sebelumnya</a>
                @else<span></span>@endif
                <span class="text-[12px] text-[#5C635E]">Halaman {{ $produk->currentPage() }} dari {{ $produk->lastPage() }}</span>
                @if ($produk->nextPageUrl())
                    <a href="{{ $produk->nextPageUrl() }}" class="px-4 py-2 rounded-full bg-[#2D4F3E] text-[13px] font-semibold text-[#FAF8EF]">Berikutnya</a>
                @else<span></span>@endif
            </nav>
        @endif
    @endif
</div>
@endsection
