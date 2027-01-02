@extends('situs.layout')
@php
    use App\Support\Situs;
    $h = $halaman;
    $judul = $h->seo_title ?: $h->title;
    $deskripsi = $h->seo_description ?: \Illuminate\Support\Str::limit((string) $h->intro, 155);
    $hukum = \App\Models\Page::query()->where('status', 'Terbit')->where('is_legal', true)->orderBy('id')->get(['slug', 'title']);
    $pendek = ['privasi' => 'Privasi', 'disclaimer' => 'Disclaimer', 'garansi' => 'Garansi'];
@endphp

@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]">
    <div class="sticky top-0 sm:top-4 z-30 h-[64px] px-4 border-b border-[#E4DDCF] flex items-center gap-3 bg-[#FFFFFF] shrink-0">
        <a href="{{ route('beranda') }}" aria-label="Kembali ke beranda" class="tap-target relative w-9 h-9 rounded-full bg-[#F6F4EE] border border-[#E4DDCF] text-[#2D4F3E] flex items-center justify-center shrink-0 at-hitb"><x-ikon nama="arrow-left" class="w-[18px] h-[18px]" /></a>
        <div class="min-w-0">
            <span class="text-[12px] font-semibold text-[#2D4F3E] leading-none inline-flex items-center gap-1"><x-ikon nama="shield-check" class="w-3.5 h-3.5" />{{ $h->is_legal ? 'Informasi legal' : 'Informasi' }}</span>
            <span class="text-[16px] font-bold text-[#242926] truncate block mt-0.5">{{ $h->title }}</span>
        </div>
    </div>
    @if ($h->is_legal && $hukum->count() > 1)
        <div class="px-4 pt-4">
            <nav class="grid p-1 rounded-full bg-[#FFFFFF] border border-[#E4DDCF]" style="grid-template-columns:repeat({{ $hukum->count() }},minmax(0,1fr))" aria-label="Halaman legal">
                @foreach ($hukum as $x)
                    <a href="{{ route('halaman', $x->slug) }}" @class(['py-2 rounded-full text-[14px] font-semibold transition text-center at-hit', 'bg-[#2D4F3E] text-[#FAF8EF]' => $x->slug === $h->slug, 'text-[#5C635E]' => $x->slug !== $h->slug]) @if ($x->slug === $h->slug) aria-current="page" @endif>{{ $pendek[$x->slug] ?? $x->title }}</a>
                @endforeach
            </nav>
        </div>
    @endif
    <article class="flex-1 px-4 pt-5 pb-8 space-y-5">
        <header class="space-y-2">
            @if ($h->eyebrow)<span class="text-[12px] font-semibold text-[#2D4F3E] block">{{ $h->eyebrow }}</span>@endif
            <h1 class="text-[22px] font-bold text-[#242926]">{{ $h->title }}</h1>
            <p class="text-[12px] text-[#5C635E]">Diperbarui {{ $h->updated_at?->locale('id')->translatedFormat('j F Y') }} • {{ Situs::cfg('badan_usaha', 'AkarTanah') }}</p>
            @if ($h->intro)<p class="text-[16px] text-[#3D4440] leading-relaxed pt-1">{{ $h->intro }}</p>@endif
        </header>
        @if ($h->summary)
            <aside class="p-4 rounded-[20px] bg-[#1E3D22] text-[#FAF8EF] space-y-2.5">
                <span class="text-[14px] font-bold inline-flex items-center gap-2">
                    <span class="w-8 h-8 rounded-[10px] bg-[#FAF8EF]/10 text-[#DFD4BD] border border-[#FAF8EF]/15 flex items-center justify-center shrink-0" aria-hidden="true"><x-ikon nama="list-checks" class="w-4 h-4" /></span>
                    Ringkasan singkat
                </span>
                <ul class="space-y-1.5">
                    @foreach ($h->summary as $s)
                        <li class="flex items-start gap-2 text-[14px] text-[#FAF8EF]/90 leading-relaxed"><x-ikon nama="circle-check" class="w-4 h-4 text-[#B5DC7C] shrink-0 mt-0.5" /><span>{{ $s }}</span></li>
                    @endforeach
                </ul>
            </aside>
        @endif
        @if (count((array) $h->sections) > 3)
            <nav aria-label="Daftar isi" class="rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] p-4 space-y-2">
                <span class="text-[12px] font-bold text-[#242926] uppercase tracking-[0.06em]">Daftar isi</span>
                <ol class="grid grid-cols-1 gap-1">
                    @foreach ($h->sections as $i => $s)
                        <li><a href="#bagian-{{ $i + 1 }}" class="w-full text-left py-1 text-[14px] text-[#2D4F3E] hover:underline flex gap-2 at-hitb"><span class="w-5 text-[#5C635E] tabular-nums shrink-0">{{ $i + 1 }}.</span><span>{{ $s['h'] ?? '' }}</span></a></li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <div class="rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] divide-y divide-[#E4DDCF]">
            @foreach ((array) $h->sections as $i => $s)
                <section id="bagian-{{ $i + 1 }}" class="p-4 space-y-2.5 scroll-mt-[84px]">
                    <h2 class="text-[16px] font-bold text-[#242926] flex gap-2"><span class="text-[#BA532D] tabular-nums">{{ $i + 1 }}.</span><span>{{ $s['h'] ?? '' }}</span></h2>
                    @foreach ((array) ($s['p'] ?? []) as $par)
                        @if ($loop->first || empty($s['list']))<p class="text-[14px] text-[#3D4440] leading-relaxed">{{ $par }}</p>@endif
                    @endforeach
                    @if (! empty($s['list']))
                        <ul class="space-y-1.5 pl-1">
                            @foreach ($s['list'] as $li)
                                <li class="flex items-start gap-2 text-[14px] text-[#3D4440] leading-relaxed"><span class="w-1.5 h-1.5 rounded-full bg-[#2D4F3E] shrink-0 mt-2"></span><span>{{ $li }}</span></li>
                            @endforeach
                        </ul>
                        @foreach (array_slice((array) ($s['p'] ?? []), 1) as $par)
                            <p class="text-[14px] text-[#3D4440] leading-relaxed">{{ $par }}</p>
                        @endforeach
                    @endif
                </section>
            @endforeach
        </div>
        @include('situs.partials.footer')
    </article>
</div>
@endsection
