@extends('situs.layout')
@php
    use App\Support\Situs;
    $judul = $kategori ? "Kabar AkarTanah: {$kategori}" : 'Kabar AkarTanah';
    $deskripsi = 'Informasi resmi seputar produk, layanan, mutu, dan kegiatan AkarTanah.';
    $kanonik = route('kabar.index', array_filter(['kategori' => $kategori, 'page' => $kabar->currentPage() > 1 ? $kabar->currentPage() : null]));
    $menit = fn ($k) => max(1, (int) ceil(str_word_count(implode(' ', (array) $k->body)) / 180));
    $tgl = fn ($d) => $d?->locale('id')->translatedFormat('j F Y');
    $penting = $kabar->getCollection()->firstWhere('pinned', true);
    $daftar = $kabar->getCollection()->reject(fn ($k) => $sorotan && $k->id === $sorotan->id || $penting && $k->id === $penting->id);
@endphp

@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]">
    @include('situs.kabar.kepala', ['kembali' => route('beranda'), 'bagikan' => route('kabar.index')])
    <div class="flex-1 pb-10 px-4 pt-4 space-y-5">
        <div class="space-y-1">
            <span class="text-[12px] font-semibold text-[#2D4F3E] block">Ruang kabar</span>
            <h1 class="text-[22px] font-bold text-[#242926]">Kabar AkarTanah</h1>
            <p class="text-[14px] text-[#5C635E]">{{ $deskripsi }}</p>
        </div>

        @if ($penting)
            <a href="{{ route('kabar.show', $penting->slug) }}" class="w-full p-3.5 rounded-[16px] bg-[#FBEDE6] border border-[#F0CDBE] flex items-start gap-3 text-left">
                <span class="w-8 h-8 rounded-[10px] bg-[#FBEDE6] text-[#A4543B] border border-[#F0CDBE] flex items-center justify-center shrink-0" aria-hidden="true"><x-ikon nama="megaphone" class="w-4 h-4" /></span>
                <span class="flex-1 min-w-0">
                    <span class="text-[12px] font-bold text-[#A4543B] block">Penting • {{ $penting->category }}</span>
                    <span class="text-[14px] font-semibold text-[#242926] leading-snug block">{{ $penting->title }}</span>
                </span>
                <x-ikon nama="chevron-right" class="w-4 h-4 text-[#A4543B] shrink-0 mt-1" />
            </a>
        @endif

        <nav class="flex items-center gap-2 overflow-x-auto pb-1 pr-8 -mx-4 px-4 no-scrollbar [mask-image:linear-gradient(to_right,#000_85%,transparent)]" aria-label="Kategori kabar">
            <a href="{{ route('kabar.index') }}" @class(['px-3.5 py-2 rounded-full text-[12px] font-semibold whitespace-nowrap transition at-hit', 'bg-[#2D4F3E] text-[#FAF8EF]' => ! $kategori, 'bg-[#FFFFFF] border border-[#E4DDCF] text-[#242926]' => $kategori])>Semua</a>
            @foreach (\App\Models\News::KATEGORI as $k)
                <a href="{{ route('kabar.index', ['kategori' => $k]) }}" @class(['px-3.5 py-2 rounded-full text-[12px] font-semibold whitespace-nowrap transition at-hit', 'bg-[#2D4F3E] text-[#FAF8EF]' => $kategori === $k, 'bg-[#FFFFFF] border border-[#E4DDCF] text-[#242926]' => $kategori !== $k])>{{ $k }}</a>
            @endforeach
        </nav>

        @if ($sorotan)
            <a href="{{ route('kabar.show', $sorotan->slug) }}" class="block w-full rounded-[20px] overflow-hidden bg-[#FFFFFF] border border-[#E4DDCF] text-left hover:border-[#2D4F3E] transition">
                @if ($sorotan->image)<img src="{{ Situs::gambar($sorotan->image) }}" alt="" width="448" height="252" class="w-full aspect-[16/9] object-cover bg-[#ECE7DC]" fetchpriority="high" decoding="async">@endif
                <span class="block -mt-4 relative px-4">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#BA532D] text-white text-[11px] font-bold uppercase tracking-[0.1em] shadow-sm"><x-ikon nama="sparkles" class="w-3 h-3" />Laporan utama</span>
                </span>
                <span class="block p-4 pt-2.5 space-y-1.5">
                    <span class="text-[12px] text-[#5C635E] inline-flex items-center gap-1.5 flex-wrap">
                        <span class="font-semibold text-[#2D4F3E]">{{ $sorotan->category }}</span><span aria-hidden="true">•</span><time datetime="{{ $sorotan->date->toDateString() }}">{{ $tgl($sorotan->date) }}</time><span aria-hidden="true">•</span><span>{{ $menit($sorotan) }} mnt baca</span>
                    </span>
                    <span class="text-[18px] font-bold text-[#242926] leading-snug block">{{ $sorotan->title }}</span>
                    <span class="text-[14px] text-[#5C635E] leading-relaxed line-clamp-2 block">{{ $sorotan->excerpt }}</span>
                    <span class="text-[14px] font-semibold text-[#2D4F3E] inline-flex items-center gap-1 pt-1">Baca selengkapnya <x-ikon nama="arrow-right" class="w-4 h-4" /></span>
                </span>
            </a>
        @endif

        @if ($daftar->isNotEmpty())
            <div class="rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] px-3.5 divide-y divide-[#E4DDCF]">
                @foreach ($daftar as $k)
                    <a href="{{ route('kabar.show', $k->slug) }}" class="w-full py-3 flex gap-3 text-left group">
                        @if ($k->image)<img src="{{ Situs::gambar($k->image) }}" alt="" width="84" height="84" class="w-[84px] h-[84px] rounded-xl object-cover shrink-0 bg-[#ECE7DC]" loading="lazy" decoding="async">@endif
                        <span class="flex-1 min-w-0 space-y-1">
                            <span class="text-[12px] text-[#5C635E] inline-flex items-center gap-1.5 flex-wrap">
                                <span class="font-semibold text-[#2D4F3E]">{{ $k->category }}</span><span aria-hidden="true">•</span><time datetime="{{ $k->date->toDateString() }}">{{ $tgl($k->date) }}</time><span aria-hidden="true">•</span><span>{{ $menit($k) }} mnt baca</span>
                            </span>
                            <span class="text-[14px] font-semibold text-[#242926] leading-snug line-clamp-3 group-hover:text-[#2D4F3E]">{{ $k->title }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @elseif (! $sorotan && ! $penting)
            <p class="text-[14px] text-[#5C635E] text-center py-6">Belum ada kabar di kategori ini.</p>
        @endif

        @if ($kabar->hasPages())
            <nav class="flex items-center justify-between gap-2" aria-label="Halaman kabar">
                @if ($kabar->previousPageUrl())<a href="{{ $kabar->previousPageUrl() }}" class="px-4 py-2 rounded-full bg-[#FFFFFF] border border-[#E4DDCF] text-[13px] font-semibold text-[#2D4F3E]">Sebelumnya</a>@else<span></span>@endif
                @if ($kabar->nextPageUrl())<a href="{{ $kabar->nextPageUrl() }}" class="px-4 py-2 rounded-full bg-[#2D4F3E] text-[13px] font-semibold text-[#FAF8EF]">Berikutnya</a>@else<span></span>@endif
            </nav>
        @endif

        @if (Situs::cfg('email'))
            <p class="text-[12px] text-[#5C635E] text-center pt-2">Untuk media &amp; kemitraan: <span class="font-semibold text-[#242926]">{{ Situs::cfg('email') }}</span></p>
        @endif
        @include('situs.partials.footer')
    </div>
</div>
@endsection
