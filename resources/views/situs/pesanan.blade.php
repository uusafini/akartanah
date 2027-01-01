@extends('situs.layout', ['judul' => 'Pesanan '.$order->number])
@php
    use App\Support\Situs;
    $o = $order;
    $langkah = ['Menunggu konfirmasi', 'Menunggu bayar', 'Dibayar', 'Dikemas', 'Dikirim', 'Selesai'];
    $posisi = array_search($o->status, $langkah, true);
    $rekening = (array) Situs::cfg('rekening', []);
@endphp
@section('penuh')
<div class="w-full min-h-screen sm:min-h-[calc(100vh-2rem)] flex flex-col bg-[#F6F4EE]" @if ($baru) data-kosongkan-keranjang @endif>
    @include('situs.partials.kepala', ['kembali' => route('beranda'), 'judulKepala' => $o->number, 'kecil' => 'Status pesanan'])
    <div class="flex-1 px-4 pt-4 pb-10 space-y-4">
        @if ($baru)
            <div class="at-k-sukses" role="status">
                <x-ikon nama="circle-check" class="w-8 h-8" />
                <div>
                    <b>Pesanan diterima</b>
                    @if ($o->status === 'Menunggu bayar' && $rekening)
                        <p>Nomor pesananmu <strong>{{ $o->number }}</strong>. Silakan transfer <strong>{{ Situs::rupiah($o->total) }}</strong> ke rekening di bawah, lalu kirim bukti transfer lewat WhatsApp.</p>
                    @elseif ($o->status === 'Menunggu bayar')
                        <p>Nomor pesananmu <strong>{{ $o->number }}</strong>. Total <strong>{{ Situs::rupiah($o->total) }}</strong>. Tim kami mengirim nomor rekening ke WhatsApp {{ \App\Support\Keranjang::tampilHp($o->recipient_phone) }}.</p>
                    @elseif ($o->shipping)
                        <p>Nomor pesananmu <strong>{{ $o->number }}</strong>. Tim kami mengecek pesanan lalu mengirim konfirmasi dan cara pembayaran ke WhatsApp {{ \App\Support\Keranjang::tampilHp($o->recipient_phone) }}.</p>
                    @else
                        <p>Nomor pesananmu <strong>{{ $o->number }}</strong>. Tim kami akan menghitung ongkir lalu mengirim total dan cara pembayaran ke WhatsApp {{ \App\Support\Keranjang::tampilHp($o->recipient_phone) }}.</p>
                    @endif
                </div>
            </div>
            <a href="{{ $waPelanggan }}" target="_blank" rel="noopener" class="at-k-btn w-full">Kirim rincian ke WhatsApp (lebih cepat diproses)</a>
            <p class="text-[12px] text-[#5C635E] text-center">Simpan halaman ini untuk mengecek status pesanan.</p>
        @endif

        <section class="at-k-kartu">
            <h2>Status</h2>
            @if ($o->status === 'Dibatalkan')
                <p class="text-[14px] font-semibold text-[#A4543B]">Pesanan dibatalkan.</p>
            @else
                <ol class="at-k-langkah">
                    @foreach ($langkah as $i => $l)
                        <li @class(['selesai' => $posisi !== false && $i < $posisi, 'kini' => $i === $posisi])>{{ $l }}</li>
                    @endforeach
                </ol>
            @endif
            @if ($o->tracking_number)
                <p class="text-[14px] mt-2">Resi {{ $o->courier }}: <b>{{ $o->tracking_number }}</b></p>
            @endif
        </section>

        <section class="at-k-kartu">
            <h2>Barang</h2>
            <ul class="at-k-ringkas">
                @foreach ($o->items as $i)
                    <li><span>{{ $i->name }} <b>× {{ $i->qty }}</b></span><span>{{ Situs::rupiah($i->total) }}</span></li>
                @endforeach
            </ul>
            <div class="at-k-total"><span>Subtotal</span><b>{{ Situs::rupiah($o->subtotal) }}</b></div>
            <div class="at-k-total"><span>Ongkir{{ $o->courier ? ' ('.trim($o->courier.' '.$o->shipping_service).')' : '' }}@if ($o->shipping_etd) <small class="block text-[12px] font-normal text-[#5C635E]">Estimasi {{ $o->shipping_etd }} hari</small>@endif</span><b>{{ $o->shipping ? Situs::rupiah($o->shipping) : 'Dihitung tim kami' }}</b></div>
            @if ($o->discount)<div class="at-k-total"><span>Diskon promo</span><b class="text-[#2D4F3E]">−{{ Situs::rupiah($o->discount) }}</b></div>@endif
            @if ($o->status !== 'Menunggu konfirmasi' || $o->shipping)
                <div class="at-k-total besar"><span>Total</span><b>{{ Situs::rupiah($o->total) }}</b></div>
            @else
                <div class="at-k-total besar"><span>Total sementara (belum ongkir)</span><b>{{ Situs::rupiah($o->subtotal - $o->discount) }}</b></div>
            @endif
        </section>

        @if ($o->status === 'Menunggu bayar' && $rekening)
            <section class="at-k-kartu">
                <h2>Cara bayar</h2>
                <p class="text-[13px] text-[#3D4440]">Transfer <b>{{ Situs::rupiah($o->total) }}</b> ke salah satu rekening resmi AkarTanah, lalu kirim bukti transfer ke WhatsApp kami.</p>
                <ul class="space-y-2 mt-2">
                    @foreach ($rekening as $r)
                        <li class="at-k-rek"><b>{{ $r['bank'] ?? '' }}</b><span>{{ $r['nomor'] ?? '' }}</span><small>a.n. {{ $r['atas_nama'] ?? '' }}</small></li>
                    @endforeach
                </ul>
                <p class="at-k-catatan">Waspada penipuan: AkarTanah tidak pernah meminta transfer ke rekening pribadi lain.</p>
                <a href="{{ Situs::wa('Halo AkarTanah, saya sudah transfer untuk pesanan '.$o->number.'. Berikut bukti transfernya.') }}" target="_blank" rel="noopener" class="at-k-btn w-full mt-2">Kirim bukti transfer</a>
            </section>
        @endif

        <section class="at-k-kartu">
            <h2>Dikirim ke</h2>
            <p class="text-[14px] text-[#242926]"><b>{{ $o->recipient_name }}</b> · {{ \App\Support\Keranjang::tampilHp($o->recipient_phone) }}</p>
            <p class="text-[13px] text-[#3D4440]">{{ $o->shipping_address }}, {{ $o->destination_label ?: $o->city }}{{ $o->destination_label ? '' : ' '.$o->postal_code }}</p>
            @if ($o->notes)<p class="text-[13px] text-[#5C635E] mt-1">Catatan: {{ $o->notes }}</p>@endif
        </section>

        <a href="{{ Situs::wa('Halo AkarTanah, saya mau tanya tentang pesanan '.$o->number.'.') }}" target="_blank" rel="noopener" class="block text-center text-[13px] font-semibold text-[#2D4F3E] underline underline-offset-2">Tanya soal pesanan ini</a>
        @include('situs.partials.footer')
    </div>
</div>
@endsection
