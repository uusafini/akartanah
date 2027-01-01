@extends('situs.layout')
@php $judul = $q ? 'Cari: '.$q : 'Cari'; @endphp
@section('isi')
<div class="px-4 pt-3 space-y-4">
    <h1 class="text-[22px] font-bold text-[#242926]">Cari</h1>
    <form action="{{ route('cari') }}" method="get" role="search" class="atk-search" style="cursor:text">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M21 21l-4.3-4.3"></path></svg>
        <label for="cari-semua" class="sr-only">Cari produk atau panduan</label>
        <input id="cari-semua" type="search" name="q" value="{{ $q }}" placeholder="Cari produk atau panduan" autofocus enterkeyhint="search" class="flex-1 min-w-0 bg-transparent outline-none text-[#242926] placeholder:text-[#5C635E]">
    </form>
    @if ($q !== '' && mb_strlen($q) < 2)
        <p class="text-[13px] text-[#5C635E]">Ketik minimal 2 huruf.</p>
    @elseif ($q !== '')
        @if ($produk->isEmpty() && $artikel->isEmpty())
            <p class="text-[14px] text-[#5C635E]">Tidak ada hasil untuk “{{ $q }}”. Coba kata lain, atau <a class="font-semibold text-[#2D4F3E] underline" href="{{ \App\Support\Situs::wa('Halo AkarTanah, saya mencari: '.$q) }}" target="_blank" rel="noopener">tanya lewat WhatsApp</a>.</p>
        @endif
        @if ($produk->isNotEmpty())
            <section class="space-y-2.5">
                <h2 class="text-[16px] font-bold">Produk</h2>
                <div class="grid grid-cols-2 gap-3">
                    @foreach ($produk as $p)
                        @include('situs.partials.kartu-produk', ['p' => $p])
                    @endforeach
                </div>
            </section>
        @endif
        @if ($artikel->isNotEmpty())
            <section class="space-y-2.5">
                <h2 class="text-[16px] font-bold">Panduan</h2>
                <div class="atp-root"><div class="apl2">
                    @foreach ($artikel as $a)
                        @include('situs.panduan.baris', ['a' => $a])
                    @endforeach
                </div></div>
            </section>
        @endif
    @endif
</div>
@endsection
