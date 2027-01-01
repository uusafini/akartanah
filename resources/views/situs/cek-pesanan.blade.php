@extends('situs.layout', ['judul' => 'Cek pesanan'])
@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]">
    @include('situs.partials.kepala', ['kembali' => route('beranda'), 'judulKepala' => 'Cek pesanan'])
    <form method="post" action="{{ route('pesanan.cari') }}" class="flex-1 px-4 pt-4 pb-10 space-y-4">
        @csrf
        <p class="text-[14px] text-[#5C635E]">Masukkan nomor pesanan dan nomor WhatsApp yang dipakai saat memesan.</p>
        @if ($errors->any())<div class="at-k-galat" role="alert">{{ $errors->first() }}</div>@endif
        <section class="at-k-kartu space-y-3">
            <label class="at-k-isian"><span>Nomor pesanan</span><input type="text" name="nomor" value="{{ old('nomor') }}" required placeholder="AT-2701-0001" autocapitalize="characters"></label>
            <label class="at-k-isian"><span>Nomor WhatsApp</span><input type="tel" name="hp" value="{{ old('hp') }}" required inputmode="tel" placeholder="0812 3456 7890"></label>
        </section>
        <button type="submit" class="at-k-btn w-full">Cek status</button>
        @include('situs.partials.footer')
    </form>
</div>
@endsection
