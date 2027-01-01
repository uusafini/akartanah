@extends('situs.layout')
@php
    use App\Support\Situs;
    $judul = $batch ? 'Kartu Mutu '.$batch->code : 'Cek Batch: Kartu Mutu Digital';
    $deskripsi = 'Cek asal bahan, tanggal produksi, dan hasil uji batch produk AkarTanah. Pindai kode QR atau ketik nomor batch yang tertera di kemasan.';
    $tgl = fn ($d, $f = 'j F Y') => $d ? $d->locale('id')->translatedFormat($f) : null;
    $lolos = $batch && $batch->status === 'Lolos';
    $uji = $batch ? $batch->hasilUji() : [];
    $jalan = $batch ? $batch->perjalanan() : [];
    $ikonWa = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-12.6 7.3L3 21l2.3-5.3A8.5 8.5 0 1 1 21 11.5z"></path></svg>';
@endphp
@section('penuh')
<div id="atpg" class="on at-statis at-batch" aria-label="Cek Batch Produk">
    <div class="pg">
        <div class="bar">
            <a href="{{ route('katalog') }}" aria-label="Kembali ke katalog" class="bk at-hit"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"></path></svg></a>
            <div class="bt"><small>Kartu Mutu</small><b>Cek Batch Produk</b></div>
        </div>

        <div class="hero">
            <small>Kartu Mutu digital</small>
            <h1>{{ $batch ? 'Batch '.$batch->code : 'Cek mutu batch produkmu' }}</h1>
            <p>Masukkan nomor batch yang tertera di Kartu Mutu kemasan, atau pindai kode QR-nya. Kamu akan melihat asal bahan, tanggal produksi, dan hasil uji batch tersebut.</p>
        </div>

        <section class="s" data-cek-batch data-url="{{ route('batch') }}" data-jsqr="{{ asset('js/jsqr.min.js') }}">
            <div class="bmode" role="tablist" aria-label="Cara cek batch">
                <button type="button" role="tab" aria-selected="true" data-m="ketik"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10"/></svg>Ketik nomor</button>
                <button type="button" role="tab" aria-selected="false" data-m="scan"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/></svg>Pindai QR</button>
            </div>

            <div class="bscan" hidden>
                <div class="vf"><video playsinline muted></video><span class="c tl"></span><span class="c tr"></span><span class="c bl"></span><span class="c br"></span><i class="ln"></i></div>
                <p class="sst" aria-live="polite">Arahkan kamera ke kode QR di Kartu Mutu kemasan.</p>
                <div class="sbt"><label class="sph"><input type="file" accept="image/*" capture="environment" hidden>Pakai foto QR</label><button type="button" class="sx">Batal</button></div>
            </div>

            <form class="bq" action="{{ route('batch') }}" method="get" novalidate>
                <label for="bq-in">Nomor batch</label>
                <div class="bqr"><input id="bq-in" name="kode" value="{{ $kode }}" placeholder="GL-CP-2611-08" autocomplete="off" autocapitalize="characters" spellcheck="false" required><button type="submit">Cek</button></div>
                <p class="bqh">Nomor batch ada di bagian belakang kemasan, di sebelah kode QR.</p>
                @if ($terbaru->isNotEmpty())
                    <div class="bqs"><span>Batch terbaru:</span>@foreach ($terbaru as $k)<a href="{{ route('batch', $k) }}">{{ $k }}</a>@endforeach</div>
                @endif
            </form>

            <div class="bres" id="hasil" aria-live="polite">
                @if ($kode && ! $batch)
                    <div class="bnf">
                        <b>Batch tidak ditemukan</b>
                        <p>Nomor {{ $kode }} belum ada di data kami. Periksa kembali penulisan nomor batch. Bila sudah benar, hubungi kami lewat WhatsApp dengan foto Kartu Mutu.</p>
                        <a class="bwa" href="{{ Situs::wa('Halo Tim Mutu AkarTanah, nomor batch '.$kode.' tidak ditemukan di Cek Batch.') }}" target="_blank" rel="noopener">{!! $ikonWa !!}Tanya via WhatsApp</a>
                    </div>
                @elseif ($batch)
                    <article class="bcard">
                        <header>
                            <div><small>Kartu Mutu</small><b>{{ $batch->code }}</b></div>
                            @if ($lolos)
                                <span class="ok">✓ Lolos uji</span>
                            @else
                                <span class="ok at-b-{{ $batch->status === 'Ditahan' ? 'tahan' : 'tunggu' }}">{{ $batch->status }}</span>
                            @endif
                        </header>
                        <div class="bprod">
                            @if ($batch->product?->image)<img src="{{ Situs::gambar($batch->product->image) }}" alt="" width="52" height="52">@endif
                            <div><b>{{ $batch->product?->name ?? 'Produk AkarTanah' }}</b>@if ($batch->size)<small>{{ $batch->size }}</small>@endif</div>
                        </div>
                        @php
                            $meta = array_filter([
                                'Diproduksi' => $tgl($batch->produced_at),
                                'Dikemas' => $tgl($batch->packed_at),
                                'Asal bahan' => $batch->origin,
                                'Terbaik dipakai sebelum' => $tgl($batch->best_before, 'F Y'),
                            ]);
                        @endphp
                        @if ($meta)
                            <dl class="bmeta">@foreach ($meta as $l => $v)<div><dt>{{ $l }}</dt><dd>{{ $v }}</dd></div>@endforeach</dl>
                        @endif

                        @if ($lolos && $uji)
                            <h3>Hasil uji</h3>
                            <ul class="bpar">
                                @foreach ($uji as $u)
                                    <li><span><b>{{ $u['uji'] }}</b>@if ($u['metode'])<small>{{ $u['metode'] }}</small>@endif</span><span class="v"><strong>{{ $u['hasil'] }}</strong>@if ($u['batas'])<small>Batas: {{ $u['batas'] }}</small>@endif</span><i aria-label="sesuai batas">✓</i></li>
                                @endforeach
                            </ul>
                        @elseif (! $lolos)
                            <p class="bby at-b-info">{{ $batch->status === 'Ditahan'
                                ? 'Batch ini sedang ditahan tim mutu dan tidak untuk dijual. Bila kamu menerima produk dengan nomor ini, hubungi kami lewat WhatsApp.'
                                : 'Batch ini masih menunggu hasil uji. Hasilnya akan tampil di sini setelah selesai diuji.' }}</p>
                        @endif

                        @if ($jalan)
                            <h3>Perjalanan batch</h3>
                            <ol class="btl">@foreach ($jalan as $x)<li><b>{{ $x['tanggal'] ?? '' }}</b> <span>{{ $x['kegiatan'] }}</span></li>@endforeach</ol>
                        @endif

                        @if ($batch->notes)<p class="bby">{{ $batch->notes }}</p>@endif
                        @if ($lolos && $batch->tested_by)<p class="bby">Diuji oleh {{ $batch->tested_by }}.</p>@endif

                        <div class="bact">
                            @if ($batch->product)<a class="b1" href="{{ route('produk', $batch->product->slug) }}">Lihat produk</a>@else<a class="b1" href="{{ route('katalog') }}">Katalog</a>@endif
                            <button type="button" class="b2" data-cetak>Cetak hasil</button>
                            <a class="b3" href="{{ Situs::wa("Klaim Garansi\n\nNomor batch: ".$batch->code."\nProduk: ".($batch->product?->name ?? '-').($batch->size ? ' ('.$batch->size.')' : '')."\nMasalah: ") }}" target="_blank" rel="noopener">Laporkan</a>
                        </div>
                    </article>
                @endif
            </div>
        </section>

        <p class="upd">Angka di Kartu Mutu adalah hasil uji saat produksi. Penyimpanan, perjalanan, dan alat ukur dapat membuat hasil ukur di rumah sedikit berbeda. Lihat <a href="{{ route('halaman', 'disclaimer') }}" class="lk2">Disclaimer</a>.</p>
        @include('situs.partials.footer')
        <div class="pb-8"></div>
    </div>
</div>
@endsection
