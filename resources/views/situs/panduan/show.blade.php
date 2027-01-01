@extends('situs.layout')
@php
    use App\Support\Situs;
    use Illuminate\Support\Str;
    $a = $artikel;
    $judul = $a->seo_title ?: $a->title;
    $deskripsi = $a->seo_description ?: ($a->excerpt ?: Str::limit(strip_tags((string) $a->summary), 155));
    $gambarOg = $a->image ? Situs::gambar($a->image) : null;
    $ogTipe = 'article';
    $menit = max(2, (int) ceil(str_word_count(strip_tags($a->summary.' '.implode(' ', (array) $a->steps).' '.$a->note.' '.$a->body)) / 180));
    $tanggal = $a->published_at ?? $a->created_at;
    $berikut = $lainnya->first();
    // Artikel bertata letak khusus (dari prototipe) membawa judul, ringkasan, dan isinya sendiri di kolom body.
    $khusus = $a->body && str_contains($a->body, 'class="art-h"');
@endphp
@push('head')
    <meta property="article:published_time" content="{{ $tanggal?->toIso8601String() }}">
    <meta property="article:modified_time" content="{{ $a->updated_at?->toIso8601String() }}">
    @if ($a->pillar)<meta property="article:section" content="{{ $a->pillar }}">@endif
@endpush
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => count((array) $a->steps) >= 2 ? 'HowTo' : 'Article',
    'headline' => Str::limit($a->title, 110, ''),
    'name' => $a->title,
    'description' => $deskripsi,
    'image' => $gambarOg,
    'datePublished' => $tanggal?->toIso8601String(),
    'dateModified' => $a->updated_at?->toIso8601String(),
    'author' => ['@type' => 'Organization', 'name' => $a->author ?: 'Tim Agronomi AkarTanah'],
    'publisher' => ['@type' => 'Organization', 'name' => 'AkarTanah', 'logo' => ['@type' => 'ImageObject', 'url' => asset('img/situs/ikon-192.png')]],
    'mainEntityOfPage' => route('panduan.show', $a->slug),
    'step' => count((array) $a->steps) >= 2 ? collect($a->steps)->values()->map(fn ($s, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'text' => preg_replace('/^\d+\.\s*/', '', $s)])->all() : null,
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@php
    $faqJsonLd = collect($a->faq ?? [])->map(fn ($f) => ['q' => $f['q'] ?? '', 'a' => $f['a'] ?? '']);
    if ($khusus && preg_match_all('#<details[^>]*>\s*<summary[^>]*>(.*?)</summary>(.*?)</details>#s', $a->body, $m, PREG_SET_ORDER)) {
        $faqJsonLd = $faqJsonLd->merge(collect($m)->map(fn ($x) => ['q' => trim(strip_tags($x[1])), 'a' => trim(preg_replace('/\s+/', ' ', strip_tags($x[2])))]));
    }
@endphp
@if ($faqJsonLd->isNotEmpty())
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $faqJsonLd->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->values()->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => array_values(array_filter([
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Panduan', 'item' => route('panduan.index')],
        $a->pillar ? ['@type' => 'ListItem', 'position' => 2, 'name' => $a->pillar, 'item' => route('panduan.index', ['pilar' => $a->pillar])] : null,
        ['@type' => 'ListItem', 'position' => $a->pillar ? 3 : 2, 'name' => $a->title, 'item' => route('panduan.show', $a->slug)],
    ])),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('penuh')
@if ($khusus)
<div id="atpg" class="on at-statis" aria-label="{{ $a->title }}">
    <div class="pg">
        <div class="bar">
            <a href="{{ route('panduan.index', array_filter(['pilar' => $a->pillar])) }}" aria-label="Kembali ke daftar panduan" class="bk at-hit"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"></path></svg></a>
            <div class="bt"><small>Panduan · {{ $a->pillar ?: 'Artikel' }}</small><b>{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before($a->title, ':'), 40) }}</b></div>
            <button type="button" data-bagikan="{{ route('panduan.show', $a->slug) }}" data-judul="{{ $a->title }}" data-jenis="{{ $a->pillar ? 'Panduan · '.$a->pillar : 'Panduan' }}" data-gambar="{{ $gambarOg }}" aria-label="Bagikan artikel" class="sh at-hit"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"></path></svg></button>
        </div>
        <article>{!! $a->body !!}</article>
        @include('situs.partials.footer')
        <div class="pb-8"></div>
    </div>
</div>
@else
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE] box-border">
    <div class="sticky top-0 sm:top-4 z-30 h-[64px] px-4 border-b border-[#E4DDCF] flex items-center justify-between gap-3 bg-[#FFFFFF] shadow-2xs shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('panduan.index', array_filter(['pilar' => $a->pillar])) }}" aria-label="Kembali ke daftar panduan" class="tap-target relative w-9 h-9 rounded-full bg-[#F6F4EE] hover:bg-white border border-[#E4DDCF] text-[#2D4F3E] flex items-center justify-center shrink-0 at-hitb"><x-ikon nama="arrow-left" class="w-[18px] h-[18px]" /></a>
            <div class="min-w-0">
                <span class="text-[12px] font-semibold text-[#2D4F3E] block leading-none">{{ $a->pillar ?: 'Panduan' }}</span>
                <span class="text-[14px] font-bold text-[#242926] truncate block mt-0.5">{{ $a->body ? 'Artikel' : 'Panduan Praktik' }}</span>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-bagikan="{{ route('panduan.show', $a->slug) }}" data-judul="{{ $a->title }}" data-jenis="{{ $a->pillar ? 'Panduan · '.$a->pillar : 'Panduan' }}" data-gambar="{{ $gambarOg }}" aria-label="Bagikan panduan" class="tap-target relative w-9 h-9 rounded-full bg-[#F6F4EE] hover:bg-white border border-[#E4DDCF] text-[#2D4F3E] flex items-center justify-center at-hitb"><x-ikon nama="share2" class="w-[18px] h-[18px]" /></button>
            @if ($berikut)
                <a href="{{ route('panduan.show', $berikut->slug) }}" aria-label="Buka artikel selanjutnya: {{ $berikut->title }}" class="pl-3 pr-2 py-1.5 rounded-full bg-[#2D4F3E] text-[#FAF8EF] text-[12px] font-semibold shrink-0 inline-flex items-center gap-0.5 at-hit"><span>Selanjutnya</span><x-ikon nama="chevron-right" class="w-3.5 h-3.5" /></a>
            @endif
        </div>
    </div>

    <article class="flex-1 pb-10 space-y-5">
        @if ($a->image)
            <div class="relative aspect-[16/9] bg-[#ECE7DC]">
                <img src="{{ Situs::gambar($a->image) }}" alt="{{ $a->title }}" width="480" height="270" class="w-full h-full object-cover" fetchpriority="high" decoding="async">
                <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-[#2D4F3E]/95 text-[#FAF8EF] text-[12px] font-semibold">{{ collect([$a->audience, $menit.' mnt baca'])->filter()->join(' • ') }}</span>
            </div>
        @endif
        <div class="px-4 space-y-5">
            <div class="space-y-2">
                <div class="flex items-center gap-2 text-[12px] font-medium text-[#5C635E]">
                    <span class="font-semibold text-[#2D4F3E]">{{ $a->author ?: 'Tim Agronomi AkarTanah' }}</span>
                    @if ($tanggal)<span aria-hidden="true">•</span><time datetime="{{ $tanggal->toDateString() }}">{{ $tanggal->locale('id')->translatedFormat('j M Y') }}</time>@endif
                </div>
                <h1 class="text-[22px] font-bold text-[#242926] leading-snug">{{ $a->title }}</h1>
                @if ($a->summary)
                    <div class="atg-sum"><b>Intinya</b><p>{{ $a->summary }}</p></div>
                @endif
            </div>

            @if ($a->checklist)
                <div class="p-4 rounded-xl bg-[#FFFFFF] border border-[#E4DDCF] space-y-2.5">
                    <div class="flex items-center gap-2.5 text-[#2D4F3E]">
                        <span class="w-8 h-8 rounded-[10px] bg-[#EDF6E4] text-[#2D4F3E] border border-[#CFE4BC] flex items-center justify-center shrink-0" aria-hidden="true"><x-ikon nama="list-checks" class="w-4 h-4" /></span>
                        <h2 class="text-[12px] font-bold">Ringkasan &amp; Checklist Praktis</h2>
                    </div>
                    <ul class="space-y-2">
                        @foreach ($a->checklist as $c)
                            <li class="flex items-start gap-2 text-[14px] text-[#242926] leading-snug"><x-ikon nama="circle-check" class="w-4 h-4 text-[#2D4F3E] shrink-0 mt-0.5" /><span>{{ $c }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($a->steps)
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5 text-[#242926]">
                        <span class="w-8 h-8 rounded-[10px] bg-[#FBEDE6] text-[#A4543B] border border-[#F0CDBE] flex items-center justify-center shrink-0" aria-hidden="true"><x-ikon nama="list-ordered" class="w-4 h-4" /></span>
                        <h2 class="text-[16px] font-bold">Langkah Teknis &amp; Perawatan</h2>
                    </div>
                    <div class="space-y-3 text-[16px] text-[#242926] leading-[1.65]">
                        @foreach ($a->steps as $s)
                            <div class="space-y-2.5"><p>{{ $s }}</p></div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($a->body)
                <div class="space-y-3 text-[16px] text-[#242926] leading-[1.65]">{!! $a->body !!}</div>
            @endif

            @if ($a->note)
                <aside class="atg-note">
                    <span class="ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10z"></path><path d="M2 21c0-3 1.9-5.4 5.1-6C9.5 14.5 12 13 13 12"></path></svg></span>
                    <div><b>Catatan dari Kebun Cisaga</b><p>{{ $a->note }}</p></div>
                </aside>
            @endif

            @if ($a->faq)
                <section class="atg-faq">
                    <h2>Tanya-jawab</h2>
                    @foreach ($a->faq as $f)
                        <details><summary class="at-hitb">{{ $f['q'] ?? '' }}</summary><p>{{ $f['a'] ?? '' }}</p></details>
                    @endforeach
                </section>
            @endif

            @if ($a->references)
                <section class="atg-ref">
                    <b>Rujukan</b>
                    <ol>
                        @foreach ($a->references as $r)
                            <li>{{ $r['title'] ?? '' }} @if (! empty($r['url']))<a href="{{ $r['url'] }}" target="_blank" rel="noopener noreferrer nofollow" class="at-hit">{{ Str::limit(preg_replace('#^https?://(www\.)?#', '', $r['url']), 48) }}</a>@endif</li>
                        @endforeach
                    </ol>
                    <p class="dis">Artikel ini merujuk hasil penelitian dan publikasi yang telah terbit sebagai bahan informasi. Ketentuan penggunaan rujukan mengacu pada <a href="{{ route('halaman', 'disclaimer') }}" class="at-hit">Disclaimer</a> AkarTanah.</p>
                </section>
            @endif

            @if ($produk->isNotEmpty())
                <div class="p-4 rounded-[20px] bg-[#FFFFFF] border border-[#BA532D]/40 space-y-3">
                    <div>
                        <span class="text-[12px] font-semibold text-[#2D4F3E] block">Yang dipakai di panduan ini</span>
                        <h2 class="text-[16px] font-bold text-[#242926]">Bahan &amp; Alat</h2>
                    </div>
                    <div class="space-y-2.5">
                        @foreach ($produk as $p)
                            <a href="{{ route('produk', $p->slug) }}" class="p-3 rounded-xl bg-[#F6F4EE] border border-[#E4DDCF] flex items-center gap-3">
                                @if ($p->image)<img src="{{ Situs::gambar($p->image) }}" alt="{{ $p->name }}" width="56" height="56" class="w-14 h-14 rounded-xl object-cover shrink-0" loading="lazy">@endif
                                <div class="flex-1 min-w-0">
                                    <span class="text-[14px] font-semibold text-[#242926] block line-clamp-1">{{ $p->name }}</span>
                                    @if ($p->variants_min_price !== null)<span class="text-[14px] font-bold text-[#BA532D] block mt-0.5 at-pricetag">@include('situs.partials.harga', ['n' => $p->variants_min_price])</span>@endif
                                </div>
                                <span class="px-3 py-1.5 rounded-full bg-[#2D4F3E] text-[#FAF8EF] text-[12px] font-semibold inline-flex items-center gap-1 shrink-0"><span>Lihat</span><x-ikon nama="arrow-up-right" class="w-3.5 h-3.5" /></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="p-4 rounded-[20px] bg-[#EDF6E4] border border-[#CFE4BC] flex items-center gap-3">
                <div class="flex-1 min-w-0">
                    <span class="text-[14px] font-semibold text-[#242926] block">Panduan ini bermanfaat?</span>
                    <span class="text-[12px] text-[#5C635E]">Bagikan ke teman yang sedang belajar berkebun.</span>
                </div>
                <button type="button" data-bagikan="{{ route('panduan.show', $a->slug) }}" data-judul="{{ $a->title }}" data-jenis="{{ $a->pillar ? 'Panduan · '.$a->pillar : 'Panduan' }}" data-gambar="{{ $gambarOg }}" class="px-3.5 py-2 rounded-full bg-[#2D4F3E] text-[#FAF8EF] text-[14px] font-semibold inline-flex items-center gap-1.5 shrink-0 at-hit"><x-ikon nama="share2" class="w-4 h-4" /><span>Bagikan</span></button>
            </div>

            @if ($lainnya->isNotEmpty())
                <section class="space-y-2.5" aria-label="Bacaan lainnya">
                    <h2 class="text-[16px] font-bold text-[#242926]">Bacaan lainnya</h2>
                    <div class="atp-root"><div class="apl2">
                        @foreach ($lainnya as $l)
                            @include('situs.panduan.baris', ['a' => $l])
                        @endforeach
                    </div></div>
                </section>
            @endif

            @include('situs.partials.footer')
        </div>
    </article>
</div>
@endif
@endsection
