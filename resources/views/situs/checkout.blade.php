@extends('situs.layout', ['judul' => 'Checkout'])
@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]" data-halaman-checkout>
    @include('situs.partials.kepala', ['kembali' => route('keranjang'), 'judulKepala' => 'Checkout', 'kecil' => 'Data pengiriman'])
    <form method="post" action="{{ route('checkout.simpan') }}" class="flex-1 px-4 pt-4 pb-10 space-y-4" novalidate>
        @csrf
        <input type="hidden" name="isi" value="{{ old('isi') }}">
        <div class="hidden" aria-hidden="true"><label>Situs web <input type="text" name="situs_web" tabindex="-1" autocomplete="off"></label></div>

        @if ($errors->any())
            <div class="at-k-galat" role="alert">
                <b>Pesanan belum terkirim</b>
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <section class="at-k-kartu">
            <h2>Ringkasan pesanan</h2>
            <ul class="at-k-ringkas" data-ringkasan><li><span>Memuat…</span></li></ul>
            <div class="at-k-total"><span>Subtotal</span><b data-subtotal>Rp 0</b></div>
            <p class="at-k-catatan">Ongkir belum termasuk. Tim kami mengirim total dan cara pembayaran lewat WhatsApp setelah pesanan dicek.</p>
            <p class="at-k-info" data-info-min hidden>Belum mencapai minimal belanja {{ \App\Support\Situs::rupiah($minimal) }}.</p>
            @if (\App\Support\Situs::cfg('catatan_pesanan'))<p class="at-k-catatan">{{ \App\Support\Situs::cfg('catatan_pesanan') }}</p>@endif
            <a href="{{ route('keranjang') }}" class="text-[13px] font-semibold text-[#2D4F3E] underline underline-offset-2">Ubah keranjang</a>
        </section>

        <section class="at-k-kartu space-y-3">
            <h2>Kirim ke</h2>
            <label class="at-k-isian">
                <span>Nama penerima</span>
                <input type="text" name="nama" value="{{ old('nama') }}" required maxlength="100" autocomplete="name">
            </label>
            <label class="at-k-isian">
                <span>Nomor WhatsApp</span>
                <input type="tel" name="hp" value="{{ old('hp') }}" required maxlength="20" inputmode="tel" autocomplete="tel" placeholder="0812 3456 7890">
                <small>Dipakai untuk konfirmasi pesanan dan cek status.</small>
            </label>
            <label class="at-k-isian">
                <span>Alamat lengkap</span>
                <textarea name="alamat" rows="3" required maxlength="500" autocomplete="street-address" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan">{{ old('alamat') }}</textarea>
            </label>
            <div class="grid grid-cols-[1fr_38%] gap-3">
                <label class="at-k-isian"><span>Kota/kabupaten</span><input type="text" name="kota" value="{{ old('kota') }}" required maxlength="100" autocomplete="address-level2"></label>
                <label class="at-k-isian"><span>Kode pos <em>(opsional)</em></span><input type="text" name="kodepos" value="{{ old('kodepos') }}" maxlength="10" inputmode="numeric" autocomplete="postal-code"></label>
            </div>
            <label class="at-k-isian">
                <span>Catatan <em>(opsional)</em></span>
                <textarea name="catatan" rows="2" maxlength="500" placeholder="Mis. titip ke satpam, atau kurir yang diinginkan">{{ old('catatan') }}</textarea>
            </label>
        </section>

        <label class="at-k-setuju">
            <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required>
            <span>Saya setuju data ini dipakai untuk memproses pesanan sesuai <a href="{{ route('halaman', 'privasi') }}" target="_blank">Kebijakan Privasi</a>.</span>
        </label>

        <button type="submit" class="at-k-btn at-k-btn-oranye w-full" data-kirim-pesanan>Kirim pesanan</button>
        <p class="text-[12px] text-[#5C635E] text-center">Belum ada pembayaran di langkah ini.</p>
    </form>
</div>
@endsection
