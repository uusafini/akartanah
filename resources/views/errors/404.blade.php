@extends('situs.layout', ['judul' => 'Halaman tidak ditemukan', 'noindex' => true, 'aktif' => null])
@section('isi')
<div class="px-4 pt-10 pb-6 text-center space-y-3">
    <p class="text-[48px] font-extrabold text-[#2D4F3E] leading-none">404</p>
    <h1 class="text-[20px] font-bold text-[#242926]">Halaman ini tidak ditemukan</h1>
    <p class="text-[14px] text-[#5C635E]">Mungkin alamatnya berubah atau halamannya sudah tidak ada.</p>
    <div class="flex flex-col gap-2 pt-2">
        <a href="{{ route('katalog') }}" class="py-2.5 rounded-full bg-[#2D4F3E] text-[#FAF8EF] text-[14px] font-semibold">Lihat katalog</a>
        <a href="{{ route('panduan.index') }}" class="py-2.5 rounded-full bg-[#FFFFFF] border border-[#E4DDCF] text-[14px] font-semibold text-[#2D4F3E]">Baca panduan</a>
    </div>
</div>
@endsection
