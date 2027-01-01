@extends('situs.layout')
@php
    use App\Support\Situs;
    $judul = $pilar ? "Panduan {$pilar}" : 'Panduan & Inspirasi Berkebun';
    $deskripsi = $pilar
        ? "Kumpulan panduan {$pilar} dari Tim Agronomi AkarTanah: langkah praktis, checklist, dan tanya-jawab."
        : 'Panduan berkebun kota dari Tim Agronomi AkarTanah: racikan media tanam, urban farming di balkon, tanaman hias, dan solusi masalah tanaman.';
    $kanonik = route('panduan.index', array_filter(['pilar' => $pilar, 'page' => $artikel->currentPage() > 1 ? $artikel->currentPage() : null]));
    $warnaPilar = config('situs.warna_pilar');
    $menitBaca = fn ($a) => max(2, (int) ceil(str_word_count(strip_tags($a->summary.' '.implode(' ', (array) $a->steps).' '.$a->note.' '.$a->body)) / 180));
    $total = array_sum($daftarPilar);
    $dikelompokkan = ! $pilar && ! $cari && $artikel->currentPage() === 1;
    $ikonPilar = [
        'Media & racikan' => '<path d="M4 19h16"></path><path d="M6 15c2-6 4-9 6-9s4 3 6 9"></path>',
    ];
    $ikonBawaan = '<path d="M12 21v-8"></path><path d="M12 13c0-4 3-7 7-7 0 4-3 7-7 7z"></path><path d="M12 15c0-3-2.5-5.5-6-5.5 0 3 2.5 5.5 6 5.5z"></path>';
@endphp

@section('isi')
<div class="px-4 pt-3">
    <div class="atp-root" id="atp-root" data-on="1">
        <div class="aph2">
            <span>Pusat edukasi &amp; praktik</span>
            <h1>{{ $pilar ?: 'Panduan & Inspirasi' }}</h1>
            <p>{{ $total }} artikel dan panduan praktik dari Tim Agronomi AkarTanah.</p>
        </div>
        <form action="{{ route('panduan.index') }}" method="get" role="search" class="apq">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14z"></path><path d="M21 21l-4.3-4.3"></path></svg>
            <input type="search" name="q" value="{{ $cari }}" aria-label="Cari panduan" placeholder="Cari: kutu putih, cocopeat, hidroponik…" enterkeyhint="search">
        </form>

        <div class="atp-sticky apc2">
            <div class="no-scrollbar" role="group" aria-label="Topik">
                <a href="{{ route('panduan.index') }}" class="at-hit" aria-pressed="{{ $pilar ? 'false' : 'true' }}" @if (! $pilar) aria-current="page" @endif>Semua<i>{{ $total }}</i></a>
                @foreach ($daftarPilar as $nama => $n)
                    <a href="{{ route('panduan.index', ['pilar' => $nama]) }}" class="at-hit" aria-pressed="{{ $pilar === $nama ? 'true' : 'false' }}" @if ($pilar === $nama) aria-current="page" @endif>{{ $nama }}<i>{{ $n }}</i></a>
                @endforeach
            </div>
        </div>

        <div class="apbody">
            @if ($artikel->isEmpty())
                <p class="text-[14px] text-[#5C635E] py-6 text-center">Belum ada panduan yang cocok. Coba kata lain atau tanyakan ke tim kami.</p>
            @elseif ($dikelompokkan)
                <div class="apgs">
                    @foreach ($artikel->getCollection()->groupBy('pillar') as $nama => $grup)
                        <section class="apgrp in">
                            <div class="apgh">
                                <span class="pi" style="--c:{{ $warnaPilar[$nama] ?? '#2D4F3E' }}"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikonPilar[$nama] ?? $ikonBawaan !!}</svg></span>
                                <h2>{{ $nama ?: 'Lainnya' }}</h2>
                                @if ($nama && ($daftarPilar[$nama] ?? 0) > $grup->count())
                                    <a href="{{ route('panduan.index', ['pilar' => $nama]) }}" class="at-hit">Lihat semua<i>{{ $daftarPilar[$nama] }}</i></a>
                                @endif
                            </div>
                            <div class="apl2">
                                @foreach ($grup as $a)
                                    @include('situs.panduan.baris', ['a' => $a])
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @else
                <div class="apl2">
                    @foreach ($artikel as $a)
                        @include('situs.panduan.baris', ['a' => $a])
                    @endforeach
                </div>
            @endif

            @if ($artikel->hasPages())
                <nav class="flex items-center justify-between gap-2 pt-4" aria-label="Halaman panduan">
                    @if ($artikel->previousPageUrl())<a href="{{ $artikel->previousPageUrl() }}" class="px-4 py-2 rounded-full bg-[#FFFFFF] border border-[#E4DDCF] text-[13px] font-semibold text-[#2D4F3E]">Sebelumnya</a>@else<span></span>@endif
                    <span class="text-[12px] text-[#5C635E]">Halaman {{ $artikel->currentPage() }} dari {{ $artikel->lastPage() }}</span>
                    @if ($artikel->nextPageUrl())<a href="{{ $artikel->nextPageUrl() }}" class="px-4 py-2 rounded-full bg-[#2D4F3E] text-[13px] font-semibold text-[#FAF8EF]">Berikutnya</a>@else<span></span>@endif
                </nav>
            @endif
        </div>

        <div class="apw">
            <div>
                <b>Tidak menemukan jawabannya?</b>
                <p>Kirim foto tanaman dan pertanyaanmu. Tim Agronomi siap membantu.</p>
            </div>
            <a href="{{ Situs::wa('Halo Tim Agronomi AkarTanah, saya mau bertanya tentang tanaman saya.') }}" target="_blank" rel="noopener" data-wa>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h7a3 3 0 0 1 3 3v3a3 3 0 0 1-3 3H8.4L5 16.2V13a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3z"></path><path d="M15 8h4a3 3 0 0 1 3 3v4a3 3 0 0 1-3 3v3.2L15.6 18H13a3 3 0 0 1-3-3v-2" style="stroke:#B5532E"></path><circle cx="6.2" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle><circle cx="8.5" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle><circle cx="10.8" cy="8.5" r="1" style="fill:#B5532E;stroke:none"></circle></svg>
                Tanya via WhatsApp
            </a>
        </div>
        <a href="{{ route('halaman', 'garansi') }}" class="apgar" data-garansi>
            <span class="pi"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8.3-7 9.5-4-1.2-7-5-7-9.5V6z"></path><path d="M9 12l2 2 4-4"></path></svg></span>
            <span><b>Garansi produk</b><small>Syarat dan cara mengajukan klaim</small></span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"></path></svg>
        </a>
    </div>
</div>
@endsection
