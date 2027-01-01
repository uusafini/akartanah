@extends('situs.layout', ['judul' => 'Checkout'])
@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]" data-halaman-checkout>
    @include('situs.partials.kepala', ['kembali' => route('keranjang'), 'judulKepala' => 'Checkout', 'kecil' => 'Data pengiriman'])
    <form method="post" action="{{ route('checkout.simpan') }}" class="flex-1 px-4 pt-4 pb-10 space-y-4" novalidate
        @if ($ongkir) data-ongkir data-url-tujuan="{{ route('ongkir.tujuan') }}" data-url-tarif="{{ route('ongkir.tarif') }}" @endif>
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
            @if ($ongkir)
                <div class="at-k-total"><span>Ongkir <small data-ongkir-kurir></small></span><b data-ongkir-biaya>Pilih tujuan</b></div>
                <div class="at-k-total besar"><span>Total</span><b data-total>–</b></div>
                <p class="at-k-catatan" data-catatan-manual hidden>Ongkir belum termasuk. Tim kami mengirim total dan cara pembayaran lewat WhatsApp setelah pesanan dicek.</p>
            @else
                <p class="at-k-catatan">Ongkir belum termasuk. Tim kami mengirim total dan cara pembayaran lewat WhatsApp setelah pesanan dicek.</p>
            @endif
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
            @if ($ongkir)
                <div class="at-k-isian at-tujuan" data-tujuan>
                    <label for="cari-tujuan">Kecamatan atau kelurahan tujuan</label>
                    <input type="search" id="cari-tujuan" value="{{ old('tujuan_label') }}" maxlength="120" autocomplete="off" placeholder="Ketik min. 3 huruf, mis. Cisaga atau 46386"
                        role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="daftar-tujuan" data-cari-tujuan>
                    <input type="hidden" name="tujuan_id" value="{{ old('tujuan_id') }}">
                    <input type="hidden" name="tujuan_label" value="{{ old('tujuan_label') }}">
                    <ul id="daftar-tujuan" class="at-tujuan-daftar" role="listbox" hidden data-daftar-tujuan></ul>
                    <small data-tujuan-info>Ongkir dihitung otomatis setelah tujuan dipilih.</small>
                </div>
                <fieldset class="at-kurir" data-pilih-kurir hidden>
                    <legend>Pilih pengiriman</legend>
                    <div data-daftar-kurir></div>
                </fieldset>
                <input type="hidden" name="kurir" value="{{ old('kurir') }}">
            @endif
            <div class="grid grid-cols-[1fr_38%] gap-3">
                <label class="at-k-isian" @if ($ongkir) data-kota-manual hidden @endif><span>Kota/kabupaten</span><input type="text" name="kota" value="{{ old('kota') }}" @unless ($ongkir) required @endunless maxlength="100" autocomplete="address-level2"></label>
                <label class="at-k-isian @if ($ongkir) col-span-2 @endif" data-kodepos><span>Kode pos <em>(opsional)</em></span><input type="text" name="kodepos" value="{{ old('kodepos') }}" maxlength="10" inputmode="numeric" autocomplete="postal-code"></label>
            </div>
            <label class="at-k-isian">
                <span>Catatan <em>(opsional)</em></span>
                <textarea name="catatan" rows="2" maxlength="500" placeholder="{{ $ongkir ? 'Mis. titip ke satpam' : 'Mis. titip ke satpam, atau kurir yang diinginkan' }}">{{ old('catatan') }}</textarea>
            </label>
        </section>

        <label class="at-k-setuju">
            <input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required>
            <span>Saya setuju data ini dipakai untuk memproses pesanan sesuai <a href="{{ route('halaman', 'privasi') }}" target="_blank">Kebijakan Privasi</a>.</span>
        </label>

        <button type="submit" class="at-k-btn at-k-btn-oranye w-full" data-kirim-pesanan>Kirim pesanan</button>
        <p class="text-[12px] text-[#5C635E] text-center">{{ $ongkir ? 'Setelah pesanan terkirim, kamu langsung melihat total dan rekening pembayaran.' : 'Belum ada pembayaran di langkah ini.' }}</p>
    </form>
</div>
@endsection
