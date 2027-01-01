@extends('situs.layout', ['judul' => 'Keranjang'])
@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]" data-halaman-keranjang>
    @include('situs.partials.kepala', ['kembali' => route('katalog'), 'judulKepala' => 'Keranjang', 'kecil' => 'Belanja AkarTanah'])
    <div class="flex-1 px-4 pt-4 pb-32 space-y-4">
        <ul class="at-k-list" data-daftar aria-live="polite">
            <li class="at-k-muat">Memuat keranjang…</li>
        </ul>
        <div class="at-k-kosong" data-kosong hidden>
            <x-ikon nama="shopping-bag" class="w-10 h-10 text-[#2D4F3E]" />
            <p class="text-[16px] font-bold text-[#242926]">Keranjangmu masih kosong</p>
            <p class="text-[13px] text-[#5C635E]">Pilih produk di katalog, lalu tekan tombol Keranjang.</p>
            <a href="{{ route('katalog') }}" class="at-k-btn">Lihat katalog</a>
        </div>
        <noscript><p class="text-[13px] text-[#A4543B]">Keranjang memerlukan JavaScript. Kamu tetap bisa memesan lewat WhatsApp.</p></noscript>
        <p class="text-[12px] text-[#5C635E] leading-relaxed">Ongkos kirim dihitung tim kami setelah pesanan masuk, lalu dikirim lewat WhatsApp bersama total pembayaran.</p>
    </div>
    <div class="at-k-bawah" data-ringkas hidden>
        <p class="at-k-info" data-info-min hidden></p>
        <p class="at-k-info" data-info-habis hidden>Ada produk yang tidak tersedia. Hapus dulu dari keranjang untuk melanjutkan.</p>
        <div class="flex items-center justify-between gap-3">
            <div><span class="text-[12px] text-[#5C635E] block">Subtotal</span><b class="text-[18px] text-[#BA532D]" data-subtotal>Rp 0</b></div>
            <a href="{{ route('checkout') }}" class="at-k-btn at-k-btn-oranye" data-lanjut>Lanjut ke checkout</a>
        </div>
    </div>
</div>
@endsection
