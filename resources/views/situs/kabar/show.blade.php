@extends('situs.layout')
@php
    use App\Support\Situs;
    use Illuminate\Support\Str;
    $k = $kabar;
    $judul = $k->seo_title ?: $k->title;
    $deskripsi = $k->seo_description ?: ($k->excerpt ?: Str::limit(implode(' ', (array) $k->body), 155));
    $gambarOg = $k->image ? Situs::gambar($k->image) : null;
    $ogTipe = 'article';
    $tgl = fn ($d) => $d?->locale('id')->translatedFormat('j F Y');
    $cta = match ($k->cta_target) {
        'whatsapp' => Situs::wa('Halo AkarTanah, saya mau tanya soal: '.$k->title),
        'catalog' => route('katalog'),
        'profile' => route('profil'),
        'community' => Situs::wa('Halo AkarTanah, saya mau gabung komunitas.'),
        default => null,
    };
@endphp
@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => Str::limit($k->title, 110, ''),
    'description' => $deskripsi,
    'image' => $gambarOg,
    'datePublished' => $k->date?->toIso8601String(),
    'dateModified' => $k->updated_at?->toIso8601String(),
    'author' => ['@type' => 'Organization', 'name' => 'AkarTanah'],
    'publisher' => ['@type' => 'Organization', 'name' => 'AkarTanah', 'logo' => ['@type' => 'ImageObject', 'url' => asset('img/situs/ikon-192.png')]],
    'mainEntityOfPage' => route('kabar.show', $k->slug),
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]">
    @include('situs.kabar.kepala', ['kembali' => route('kabar.index'), 'bagikan' => route('kabar.show', $k->slug), 'judulBagikan' => $k->title, 'gambarBagikan' => $gambarOg])
    <article class="flex-1 pb-10 space-y-5">
        @if ($k->image)
            <figure>
                <img src="{{ Situs::gambar($k->image) }}" alt="{{ $k->image_caption ?: '' }}" width="480" height="270" class="w-full aspect-[16/9] object-cover bg-[#ECE7DC]" fetchpriority="high" decoding="async">
                @if ($k->image_caption)<figcaption class="px-4 pt-2 text-[12px] text-[#5C635E]">{{ $k->image_caption }}</figcaption>@endif
            </figure>
        @endif
        <div class="px-4 space-y-5">
            <header class="space-y-2">
                <span class="text-[12px] text-[#5C635E] inline-flex items-center gap-1.5 flex-wrap">
                    <a href="{{ route('kabar.index', ['kategori' => $k->category]) }}" class="font-semibold text-[#2D4F3E]">{{ $k->category }}</a><span aria-hidden="true">•</span><time datetime="{{ $k->date->toDateString() }}">{{ $tgl($k->date) }}</time>
                </span>
                <h1 class="text-[22px] font-bold text-[#242926] leading-snug">{{ $k->title }}</h1>
                @if ($k->excerpt)<p class="text-[16px] text-[#3D4440] leading-relaxed">{{ $k->excerpt }}</p>@endif
            </header>
            @if ($k->highlights)
                <div class="p-4 rounded-xl bg-[#FFFFFF] border border-[#E4DDCF] space-y-2.5">
                    <h2 class="text-[12px] font-bold text-[#2D4F3E]">Poin penting</h2>
                    <ul class="space-y-2">
                        @foreach ($k->highlights as $h)
                            <li class="flex items-start gap-2 text-[14px] text-[#242926] leading-snug"><x-ikon nama="circle-check" class="w-4 h-4 text-[#2D4F3E] shrink-0 mt-0.5" /><span>{{ $h }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="space-y-3 text-[16px] text-[#242926] leading-[1.65]">
                @foreach ((array) $k->body as $par)
                    <p>{{ $par }}</p>
                @endforeach
            </div>
            @if ($cta)
                <a href="{{ $cta }}" @if (str_starts_with($cta, 'https://wa.me')) target="_blank" rel="noopener" @endif class="w-full py-2.5 rounded-full bg-[#2D4F3E] hover:bg-[#1E3D22] text-[#FAF8EF] text-[14px] font-semibold inline-flex items-center justify-center gap-1.5 at-hit">{{ $k->cta_label ?: 'Selengkapnya' }} <x-ikon nama="arrow-right" class="w-4 h-4" /></a>
            @endif
            @if ($lainnya->isNotEmpty())
                <section class="space-y-2.5" aria-label="Kabar lainnya">
                    <h2 class="text-[16px] font-bold text-[#242926]">Kabar lainnya</h2>
                    <div class="rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] px-3.5 divide-y divide-[#E4DDCF]">
                        @foreach ($lainnya as $l)
                            <a href="{{ route('kabar.show', $l->slug) }}" class="w-full py-3 flex gap-3 text-left group">
                                @if ($l->image)<img src="{{ Situs::gambar($l->image) }}" alt="" width="64" height="64" class="w-16 h-16 rounded-xl object-cover shrink-0 bg-[#ECE7DC]" loading="lazy">@endif
                                <span class="flex-1 min-w-0 space-y-1">
                                    <span class="text-[12px] text-[#5C635E]"><span class="font-semibold text-[#2D4F3E]">{{ $l->category }}</span> • {{ $tgl($l->date) }}</span>
                                    <span class="text-[14px] font-semibold text-[#242926] leading-snug line-clamp-2 block">{{ $l->title }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
            @include('situs.partials.footer')
        </div>
    </article>
</div>
@endsection
