@extends('situs.layout')
@php
    use App\Support\Situs;
    $judul = $batch ? 'Kartu Mutu '.$batch->code : 'Cek Batch: Kartu Mutu Digital';
    $deskripsi = 'Cek asal bahan dan hasil uji batch produk AkarTanah dengan kode yang tercetak di kemasan.';
    $koma = fn ($n, $d = 1) => number_format((float) $n, $d, ',', '.');
@endphp
@section('isi')
<div class="px-4 pt-3 space-y-4">
    <header class="space-y-1">
        <span class="text-[12px] font-semibold text-[#2D4F3E] block">Kartu Mutu digital</span>
        <h1 class="text-[22px] font-bold text-[#242926]">{{ $batch ? 'Batch '.$batch->code : 'Cek Batch' }}</h1>
        <p class="text-[14px] text-[#5C635E]">Masukkan kode batch yang tercetak di kemasan, misalnya GL-CP-2611-08.</p>
    </header>
    <form action="{{ route('batch') }}" method="get" class="flex gap-2" onsubmit="event.preventDefault(); var k=this.kode.value.trim(); if(k) location.href='{{ route('batch') }}/'+encodeURIComponent(k.toUpperCase());">
        <label for="kode" class="sr-only">Kode batch</label>
        <input id="kode" name="kode" value="{{ $kode }}" placeholder="Kode batch" autocomplete="off" class="flex-1 min-w-0 h-11 px-4 rounded-full bg-[#FFFFFF] border border-[#E4DDCF] text-[14px] uppercase">
        <button type="submit" class="h-11 px-5 rounded-full bg-[#2D4F3E] text-[#FAF8EF] text-[14px] font-semibold">Cek</button>
    </form>

    @if ($kode && ! $batch)
        <div class="p-4 rounded-[20px] bg-[#FBEDE6] border border-[#F0CDBE] space-y-2">
            <p class="text-[14px] font-semibold text-[#A4543B]">Kode {{ $kode }} tidak ditemukan.</p>
            <p class="text-[13px] text-[#3D4440]">Periksa lagi penulisan kodenya. Bila tetap tidak ditemukan, kirim foto kemasan ke tim kami agar bisa kami cek.</p>
            <a href="{{ Situs::wa('Halo AkarTanah, kode batch '.$kode.' tidak ditemukan di situs. Mohon dicek.') }}" target="_blank" rel="noopener" class="inline-block px-4 py-2 rounded-full bg-[#BA532D] text-white text-[13px] font-semibold">Kirim lewat WhatsApp</a>
        </div>
    @endif

    @if ($batch)
        <section class="rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] overflow-hidden">
            <div class="p-4 flex items-center gap-3 bg-[#1E3D22] text-[#FAF8EF]">
                @if ($batch->product?->image)<img src="{{ Situs::gambar($batch->product->image) }}" alt="" width="56" height="56" class="w-14 h-14 rounded-xl object-cover bg-[#ECE7DC]">@endif
                <div class="min-w-0">
                    <span class="text-[12px] text-[#DFD4BD] block">{{ $batch->size }}</span>
                    <span class="text-[15px] font-bold leading-snug block">{{ $batch->product?->name }}</span>
                </div>
                <span @class(['ml-auto shrink-0 px-2.5 py-1 rounded-full text-[12px] font-bold', 'bg-[#B5DC7C] text-[#1E3D22]' => $batch->status === 'Lolos', 'bg-[#FBEDE6] text-[#A4543B]' => $batch->status !== 'Lolos'])>{{ $batch->status }}</span>
            </div>
            <dl class="p-4 text-[14px] space-y-2.5">
                @if ($batch->origin)<div class="grid grid-cols-[38%_1fr] gap-3"><dt class="text-[#5C635E]">Asal bahan</dt><dd>{{ $batch->origin }}</dd></div>@endif
                @if ($batch->notes)<div class="grid grid-cols-[38%_1fr] gap-3"><dt class="text-[#5C635E]">Catatan</dt><dd>{{ $batch->notes }}</dd></div>@endif
            </dl>
            @if ($batch->extra_tests)
                <div class="px-4 pb-4">
                    <div class="rounded-xl border border-[#E4DDCF] overflow-hidden text-[13px]">
                        <div class="grid grid-cols-[30%_22%_1fr] gap-2 px-3 py-2 bg-[#F6F4EE] font-semibold text-[#5C635E]"><span>Uji</span><span>Hasil</span><span>Rentang ideal • metode</span></div>
                        @foreach ($batch->extra_tests as $u)
                            <div class="grid grid-cols-[30%_22%_1fr] gap-2 px-3 py-2.5 border-t border-[#E4DDCF]">
                                <span class="text-[#242926]">{{ $u[0] ?? '' }}</span>
                                <span class="font-bold text-[#2D4F3E]">{{ $u[1] ?? '' }}</span>
                                <span class="text-[#5C635E]">{{ $u[2] ?? '' }}@if (! empty($u[3])) • {{ $u[3] }}@endif</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
        @if ($batch->product)
            <a href="{{ route('produk', $batch->product->slug) }}" class="w-full py-2.5 rounded-full bg-[#2D4F3E] text-[#FAF8EF] text-[14px] font-semibold inline-flex items-center justify-center gap-1.5">Lihat produk <x-ikon nama="arrow-right" class="w-4 h-4" /></a>
        @endif
    @endif
</div>
@endsection
