@extends('situs.layout', ['aktif' => 'beranda'])
@php
    use App\Support\Situs;
    use Illuminate\Support\Str;
    $koma = fn ($n, $d = 1) => number_format((float) $n, $d, ',', '.');
    $posisi = fn ($nilai, $min, $maks) => max(2, min(98, ($nilai - $min) / ($maks - $min) * 100));
    $warnaPilar = config('situs.warna_pilar');
    $lini = fn ($p) => in_array('seri-galuh', (array) $p->collections) ? 'Seri Galuh' : Str::after((string) $p->line, 'AkarTanah ');
    $menitBaca = fn ($a) => max(2, (int) ceil(str_word_count(strip_tags($a->summary.' '.implode(' ', (array) $a->steps).' '.$a->note.' '.$a->body)) / 180));
@endphp

@section('isi')
<div class="space-y-6 pt-3">
    <h1 class="sr-only">{{ Situs::cfg('nama', 'AkarTanah') }} — cocopeat washed, media tanam, dan perlengkapan urban farming dari Ciamis</h1>

    {{-- Pilar topik --}}
    <section aria-label="Pilar Topik AkarTanah" class="px-4">
        <div class="flex gap-2 items-start overflow-x-auto -mx-4 px-4 pr-8 pt-1.5 pb-1 no-scrollbar [mask-image:linear-gradient(to_right,#000_88%,transparent)]">
            @foreach (config('situs.pilar') as $p)
                @if (! empty($p['galuh']))
                    <a href="{{ route(...$p['rute']) }}" aria-label="Tentang Seri Galuh" class="at-sg-story flex flex-col items-center gap-1.5 w-[64px] shrink-0 group">
                        <div class="sg-ring relative w-14 h-14 rounded-full p-[2.5px]">
                            <div class="sg-in w-full h-full rounded-full overflow-hidden border-2 border-[#F6F4EE] bg-[#FBF6EA]">
                                <img src="{{ Situs::aset($p['gambar']) }}" alt="" width="51" height="51" class="w-full h-full object-cover">
                            </div>
                            <span class="sg-spark" aria-hidden="true"></span>
                        </div>
                        <span class="text-[12px] font-semibold text-[#242926] text-center leading-tight line-clamp-2 w-full">{{ $p['label'] }}</span>
                    </a>
                @else
                    <a href="{{ route(...$p['rute']) }}" class="flex flex-col items-center gap-1.5 w-[64px] shrink-0 group">
                        <div class="w-14 h-14 rounded-full p-[2.5px] bg-gradient-to-tr from-[#2D4F3E] via-[#8CC063] to-[#BA532D] shadow-2xs group-hover:scale-[1.03] transition-transform">
                            <div class="w-full h-full rounded-full overflow-hidden border-2 border-[#F6F4EE] bg-[#ECE7DC]">
                                <img src="{{ Situs::aset($p['gambar']) }}" alt="" width="51" height="51" class="w-full h-full object-cover" @if ($loop->index > 3) loading="lazy" @endif decoding="async">
                            </div>
                        </div>
                        <span class="text-[12px] font-semibold text-[#242926] text-center leading-tight line-clamp-2 w-full">{{ $p['label'] }}</span>
                    </a>
                @endif
            @endforeach
            <a href="{{ route('batch') }}" aria-label="Cek Batch: Kartu Mutu digital" class="flex flex-col items-center gap-1.5 w-[64px] shrink-0 group">
                <div class="w-14 h-14 rounded-full p-[2.5px] shadow-2xs group-hover:scale-[1.03] transition-transform" style="background:linear-gradient(45deg,#3B2414,#C98B3A 55%,#F3D78E)">
                    <div class="w-full h-full rounded-full overflow-hidden border-2 border-[#F6F4EE] bg-[#ECE7DC]">
                        <img src="{{ Situs::aset('aa1693d1b2f5.webp') }}" alt="" width="51" height="51" class="w-full h-full object-cover" loading="lazy" decoding="async">
                    </div>
                </div>
                <span class="text-[12px] font-semibold text-[#242926] text-center leading-tight line-clamp-2 w-full">Cek Batch</span>
            </a>
        </div>
    </section>

    {{-- Seri Galuh dan Kartu Mutu --}}
    @if ($batch)
        @php
            $ph = (float) $batch->ph; $ec = (float) $batch->ec; $air = (float) $batch->moisture;
        @endphp
        <section aria-label="Seri Galuh dan Kartu Mutu" class="px-4">
            <div class="atx3">
                <span class="atx3-orn" aria-hidden="true"></span>
                <div class="atx3-hd">
                    <div class="atx3-tx">
                        <span class="atx3-eb">Seri Galuh <span class="atx2-cls"><i></i><i></i>Prestige</span></span>
                        <h2>Media tanam yang angkanya bisa kamu cek</h2>
                        <p>Setiap blok membawa Kartu Mutu dari batch yang kamu beli.</p>
                    </div>
                    <img src="{{ Situs::aset('843195cae9d8.webp') }}" alt="Logo Seri Galuh" width="96" height="96" class="atx3-blk atx3-logo" decoding="async" fetchpriority="high">
                </div>
                <a href="{{ route('batch', $batch->code) }}" class="km3" aria-label="Lihat Kartu Mutu batch {{ $batch->code }}: pH {{ $koma($ph) }}, EC {{ $koma($ec, 2) }} mS/cm, kelembapan {{ $koma($air, 0) }} persen">
                    <span class="km3-h">
                        <span><b>Kartu Mutu</b> {{ $batch->code }}</span>
                        <span class="km3-cek">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><rect height="7" rx="1.5" width="7" x="3" y="3"></rect><rect height="7" rx="1.5" width="7" x="14" y="3"></rect><rect height="7" rx="1.5" width="7" x="3" y="14"></rect><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3" stroke-linecap="round"></path></svg>
                            Cek batch
                        </span>
                    </span>
                    <span class="km3-g">
                        <span class="km3-c"><small>Keasaman</small><b>{{ $koma($ph) }}</b>
                            <span class="km2-bar" aria-hidden="true"><i class="ok" style="left:37.5%;width:25%"></i><i class="mk" style="--x:{{ $posisi($ph, 4, 8) }}%;--d:0ms"></i></span>
                        </span>
                        <span class="km3-c"><small>Garam (EC)</small><b>{{ $koma($ec, 2) }}</b>
                            <span class="km2-bar" aria-hidden="true"><i class="ok" style="left:0%;width:50%"></i><i class="mk" style="--x:{{ $posisi($ec, 0, 1) }}%;--d:120ms"></i></span>
                        </span>
                        <span class="km3-c"><small>Kelembapan</small><b>{{ $koma($air, 0) }}%</b>
                            <span class="km2-bar" aria-hidden="true"><i class="ok" style="left:37.5%;width:12.5%"></i><i class="mk" style="--x:{{ $posisi($air, 0, 40) }}%;--d:240ms"></i></span>
                        </span>
                    </span>
                </a>
                <div class="atx3-ct">
                    <a href="{{ $batch->product ? route('produk', $batch->product->slug) : route('katalog', ['koleksi' => 'seri-galuh']) }}" class="atx2-b1 at-hit">Lihat Cocopeat Galuh</a>
                    <button type="button" class="atx3-howb at-hit" aria-expanded="false" aria-controls="atx3-howp">
                        Cara baca angka
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg>
                    </button>
                </div>
                <div class="atx2-howp atx3-howp" id="atx3-howp" hidden>
                    <p>Bagian hijau di setiap garis adalah rentang ideal; penanda emas adalah angka batch ini.</p>
                    <p><b>Keasaman (pH)</b> menunjukkan asam atau basa. Kebanyakan tanaman rumah suka 5,5 sampai 6,5.</p>
                    <p><b>Garam (EC, mS/cm)</b> menunjukkan sisa garam di sabut kelapa. Di bawah 0,5 aman untuk akar muda dan semai.</p>
                    <p><b>Kelembapan</b> menunjukkan kadar air saat dikemas. 15 sampai 20% berarti blok kering, ringan, dan tidak berjamur.</p>
                </div>
            </div>
        </section>
    @endif

    {{-- Promo khusus (diatur di dashboard: Penjualan › Promo khusus) --}}
    @if ($promo)
        @php
            $normal = $promo->hargaNormal();
            $label = $promo->label();
            $sisa = $promo->sisaKuota();
            $maks = $sisa === null ? $promo->max_per_order : min($promo->max_per_order, $sisa);
            $gambarPromo = $promo->gambarUtama();
        @endphp
        <section aria-label="Promo terbatas" class="px-4">
            <div class="relative rounded-[20px] bg-[#FBEDE6] border border-[#F0CDBE] p-3.5 flex gap-3.5 overflow-hidden">
                <span class="absolute -right-10 -top-12 w-36 h-36 rounded-full bg-[#BA532D]/10" aria-hidden="true"></span>
                @if ($gambarPromo)
                    <img src="{{ Situs::gambar($gambarPromo) }}" alt="{{ $promo->title }}" width="96" height="96" class="relative w-24 h-24 rounded-[14px] object-cover bg-[#ECE7DC] shrink-0" loading="lazy" decoding="async">
                @endif
                <div class="relative flex-1 min-w-0 flex flex-col">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        @if ($label)<span class="px-2 py-0.5 rounded-md bg-[#BA532D] text-white text-[11px] font-bold">{{ $label }}</span>@endif
                        @if ($promo->ends_at)
                            <span class="text-[11px] font-semibold text-[#A4543B] inline-flex items-center gap-1"><x-ikon nama="clock" class="w-3 h-3" /><span data-hitung-mundur="{{ $promo->ends_at->toIso8601String() }}">Promo berakhir {{ $promo->ends_at->locale('id')->translatedFormat('j M, H:i') }}</span></span>
                        @elseif ($sisa !== null)
                            <span class="text-[11px] font-semibold text-[#A4543B]">Sisa {{ $sisa }} paket</span>
                        @endif
                    </div>
                    <h2 class="text-[14px] font-bold text-[#242926] leading-snug line-clamp-2 mt-1" title="{{ $promo->teksIsi() }}">{{ $promo->title }}</h2>
                    <div class="mt-auto pt-1.5 flex items-end justify-between gap-2">
                        <span>
                            <span class="text-[16px] font-bold text-[#BA532D] block leading-none at-pricetag">@include('situs.partials.harga', ['n' => $promo->promo_price])</span>
                            @if ($normal > $promo->promo_price)<span class="text-[11px] text-[#5C635E] line-through">{{ Situs::rupiah($normal) }}</span>@endif
                        </span>
                        <span class="flex items-center gap-1.5">
                            <button type="button" data-bagikan="{{ route('beranda') }}" data-judul="{{ $promo->title }}" data-jenis="Promo" data-gambar="{{ $gambarPromo ? Situs::gambar($gambarPromo) : '' }}" aria-label="Bagikan promo" class="tap-target relative w-8 h-8 rounded-full bg-[#FFFFFF] border border-[#F0CDBE] text-[#A4543B] flex items-center justify-center at-hitb"><x-ikon nama="share2" class="w-3.5 h-3.5" /></button>
                            <a href="{{ route('keranjang') }}" data-tambah-promo="{{ $promo->id }}" data-maks="{{ $maks }}" class="px-3 py-1.5 rounded-full bg-[#BA532D] hover:bg-[#9F4423] text-white text-[12px] font-semibold at-hit">{{ $promo->cta_label ?: 'Pesan' }}</a>
                        </span>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Produk pilihan / terlaris --}}
    @if ($unggulan->isNotEmpty())
        @php $pertama = $unggulan->first(); $v1 = $pertama->varianTampil ?? $pertama->variants->first(); @endphp
        <section aria-label="{{ $judulUnggulan }}" class="px-4 space-y-3">
            <div class="flex items-end justify-between">
                <div><h2 class="text-[18px] font-bold text-[#242926]">{{ $judulUnggulan }}</h2></div>
                <a href="{{ route('katalog') }}" class="at-seeall shrink-0 at-hit"><span>Lihat semua</span><span class="at-seeall-ic" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"></path></svg></span></a>
            </div>
            <article class="atb-hero relative flex overflow-hidden text-[#FAF8EF]" style="border-radius:22px;background:linear-gradient(135deg,#1E3D22 0%,#2D4F3E 100%);box-shadow:rgba(30,61,34,.9) 0 16px 30px -20px;min-height:196px">
                <a href="{{ route('produk', $pertama->slug) }}" class="relative shrink-0 bg-[#ECE7DC]" style="width:50%" aria-label="Lihat detail {{ $pertama->name }}">
                    @if ($pertama->image)<img src="{{ Situs::gambar($pertama->image) }}" alt="{{ $pertama->name }} — AkarTanah" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async">@endif
                </a>
                <div class="flex-1 min-w-0 flex flex-col" style="padding:14px 14px 14px 16px">
                    <span class="self-start" style="font-size:12px;font-weight:800;color:#1E3D22;background:linear-gradient(135deg,#F3D78E 0%,#C99B3B 100%);padding:4px 10px;border-radius:999px">{{ $labelUnggulan }}</span>
                    <a href="{{ route('produk', $pertama->slug) }}" class="text-left text-[14.5px] font-bold leading-snug line-clamp-3 mt-2.5">{{ $pertama->name }}@if ($v1) – {{ $v1->name }}@endif</a>
                    <span class="text-[12px] mt-1 flex items-center" style="color:rgba(250,248,239,.72)">{{ $lini($pertama) }}</span>
                    <div class="mt-auto pt-3 flex items-end justify-between gap-2">
                        <div class="min-w-0 flex flex-col">
                            @if ($v1?->compare_price)<s class="at-old" style="margin-left:0">{{ Situs::rupiah($v1->compare_price) }}</s>@endif
                            @if ($v1)<p class="text-[17px] font-bold at-pricetag" style="color:#F3D78E">@include('situs.partials.harga', ['n' => $v1->price])</p>@endif
                        </div>
                        <a href="{{ route('produk', $pertama->slug) }}" aria-label="Pilih varian {{ $pertama->name }}" class="tap-target w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition at-hitb" style="background:#FAF8EF;color:#1E3D22"><x-ikon nama="plus" class="w-4 h-4" /></a>
                    </div>
                </div>
            </article>
            @if ($unggulan->count() > 1)
                <ol class="bg-[#FFFFFF] border border-[#E4DDCF]" style="border-radius:20px;padding:2px 12px">
                    @foreach ($unggulan->skip(1) as $p)
                        @php $v = $p->varianTampil ?? $p->variants->first(); @endphp
                        <li style="{{ $loop->first ? 'border-top:none' : 'border-top:1px solid #EEE8DC' }}">
                            <a href="{{ route('produk', $p->slug) }}" class="w-full flex items-center gap-3 text-left" style="padding:12px 0">
                                <span class="text-center shrink-0" aria-hidden="true" style="width:18px;font-size:20px;font-weight:800;color:{{ $loop->iteration <= 2 ? '#8A6418' : '#5C635E' }}">{{ $loop->iteration + 1 }}</span>
                                @if ($p->image)
                                    <img src="{{ Situs::gambar($p->image) }}" alt="{{ $p->name }}" width="84" height="84" class="shrink-0 object-cover bg-[#ECE7DC]" style="width:84px;height:84px;border-radius:14px" loading="lazy" decoding="async">
                                @else
                                    <span class="shrink-0 bg-[#ECE7DC]" style="width:84px;height:84px;border-radius:14px"></span>
                                @endif
                                <span class="flex-1 min-w-0">
                                    <span class="text-[13.5px] font-bold text-[#242926] leading-snug line-clamp-2">{{ $p->name }}@if ($v) – {{ $v->name }}@endif</span>
                                    <span class="text-[11.5px] text-[#5C635E] mt-0.5 flex items-center">{{ $lini($p) }}</span>
                                    @if ($v)
                                        <span class="block mt-1.5 text-[16px] font-bold text-[#BA532D] at-pricetag">@include('situs.partials.harga', ['n' => $v->price])</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endif

    {{-- Inspirasi Tara --}}
    <section aria-label="Teknologi pertanian" class="px-4">
        <a href="{{ route('katalog', ['koleksi' => 'otomasi']) }}" class="att-card">
            <span class="att-arch" aria-hidden="true"><img src="{{ Situs::aset('8161514e9225.webp') }}" alt="Tara menyalakan penyiraman kebun balkon dari ponsel" class="att-ill att-photo" loading="lazy" decoding="async"></span>
            <span class="att-body">
                <span class="att-eyebrow"><i></i>Inspirasi Tara</span>
                <span class="att-title">Kebun yang merawat dirinya sendiri</span>
                <span class="att-desc">Tara menyiram balkonnya cukup dari ponsel. Perangkat &amp; pemasangan tersedia.</span>
                <span class="att-cta">Lihat perangkat <span class="att-cta-ic"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg></span></span>
            </span>
        </a>
    </section>

    {{-- Belanja sesuai kebutuhan --}}
    <section aria-label="Belanja berdasarkan tanaman dan kebutuhan" class="space-y-3 atk-pick" data-pilih>
        <div class="px-4">
            <h2 class="text-[18px] font-bold text-[#242926]">Belanja sesuai kebutuhanmu</h2>
            <div class="atk-ptabs" role="tablist" aria-label="Cara memilih">
                <button type="button" role="tab" aria-selected="true" data-v="t" class="at-hit">Jenis tanaman</button>
                <button type="button" role="tab" aria-selected="false" data-v="k" class="at-hit">Masalah tanaman</button>
            </div>
        </div>
        <div class="pk-t">
            <div class="flex gap-2 overflow-x-auto px-4 scroll-px-4 pb-1 snap-x no-scrollbar">
                @foreach (config('situs.koleksi.tanaman') as $k)
                    @php $n = $koleksi[$k['koleksi']] ?? 0; @endphp
                    @continue($n === 0)
                    <a href="{{ route('katalog', ['koleksi' => $k['koleksi']]) }}" class="atk-tile snap-start" aria-label="{{ $k['nama'] }}, {{ $n }} produk">
                        <img src="{{ Situs::aset($k['gambar']) }}" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async">
                        <span class="atk-shade" aria-hidden="true"></span>
                        <span class="atk-cap"><span class="atk-name">{{ $k['nama'] }}</span><span class="atk-count">{{ $n }} produk</span></span>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="px-4 pk-k" hidden>
            <div class="grid grid-cols-2 gap-2">
                @foreach (config('situs.koleksi.kebutuhan') as $k)
                    @php $n = $koleksi[$k['koleksi']] ?? 0; @endphp
                    @continue($n === 0)
                    <a href="{{ route('katalog', ['koleksi' => $k['koleksi']]) }}" class="atk-need" aria-label="{{ $k['nama'] }}, {{ $n }} produk">
                        <span class="atk-need-ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $k['ikon'] !!}</svg></span>
                        <span class="flex-1 min-w-0"><span class="atk-need-t">{{ $k['nama'] }}</span><span class="atk-need-d">{{ $k['ket'] }}</span></span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Panduan & inspirasi --}}
    @if ($panduan->isNotEmpty())
        @php $utama = $panduan->first(); @endphp
        <section aria-label="Panduan praktik" class="space-y-3">
            <div class="px-4 flex items-end justify-between">
                <div><h2 class="text-[18px] font-bold text-[#242926]">Panduan &amp; inspirasi</h2></div>
                <a href="{{ route('panduan.index') }}" class="at-seeall shrink-0 at-hit"><span>Lihat semua</span><span class="at-seeall-ic" aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"></path></svg></span></a>
            </div>
            <div class="atg-home">
                <a href="{{ route('panduan.show', $utama->slug) }}" class="atg-feat">
                    @if ($utama->image)<img src="{{ Situs::gambar($utama->image) }}" alt="" loading="lazy" decoding="async">@endif
                    <span class="atg-feat-sh" aria-hidden="true"></span>
                    @if ($utama->pillar)<span class="atg-pill" style="background:{{ $warnaPilar[$utama->pillar] ?? '#2D4F3E' }}">{{ $utama->pillar }}</span>@endif
                    <span class="atg-feat-tx">
                        <span class="atg-feat-k">Pilihan minggu ini</span>
                        <span class="atg-feat-t">{{ $utama->title }}</span>
                        <span class="atg-feat-m"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>{{ $menitBaca($utama) }} mnt baca<i>Baca panduan</i></span>
                    </span>
                </a>
                <div class="atg-row no-scrollbar">
                    @foreach ($panduan->skip(1) as $a)
                        <a href="{{ route('panduan.show', $a->slug) }}" class="atg-card snap-start">
                            <span class="atg-media">
                                @if ($a->image)<img src="{{ Situs::gambar($a->image) }}" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async">@endif
                                @if ($a->pillar)<span class="atg-pill" style="background:{{ $warnaPilar[$a->pillar] ?? '#2D4F3E' }}">{{ $a->pillar }}</span>@endif
                            </span>
                            <span class="atg-body">
                                <span class="atg-title">{{ $a->title }}</span>
                                <span class="atg-ex">{{ $a->excerpt }}</span>
                                <span class="atg-meta">
                                    <span class="atg-time"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>{{ $menitBaca($a) }} mnt baca</span>
                                    <span class="atg-read">Baca</span>
                                </span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Testimoni: hanya yang punya izin tayang --}}
    @if ($testimoni->isNotEmpty())
        @php $rata = round($testimoni->avg('rating'), 1); @endphp
        <section aria-label="Testimoni pelanggan">
            <div class="relative border-y text-[#242926] overflow-hidden pt-6 pb-5" style="background:linear-gradient(#E3F0D6 0%,#EDF6E4 100%);border-color:#D3E5C2">
                <span class="pointer-events-none absolute -top-20 -right-16 w-56 h-56 rounded-full bg-[#B5DC7C]/30 blur-2xl" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -bottom-24 -left-16 w-56 h-56 rounded-full blur-3xl" style="background:rgba(181,220,124,.35)" aria-hidden="true"></span>
                <div class="relative px-4 flex items-end justify-between gap-3">
                    <div><h2 class="text-[20px] font-bold leading-snug mt-1 text-[#1E3D22]">{!! nl2br(e(Situs::cfg('judul_testimoni', "Dipercaya petani kota\nse-Indonesia"))) !!}</h2></div>
                    <div class="text-right shrink-0">
                        <span class="text-[30px] font-bold leading-none block text-[#1E3D22]">{{ number_format($rata, 1, ',', '') }}</span>
                        <span class="inline-flex items-center text-[#C99B3B]" aria-label="{{ $rata }} dari 5 bintang">@for ($i = 0; $i < 5; $i++)<x-ikon nama="star" class="w-3 h-3 fill-current" />@endfor</span>
                    </div>
                </div>
                <div class="relative mt-4 flex gap-3 overflow-x-auto px-4 scroll-px-4 snap-x snap-mandatory no-scrollbar">
                    @foreach ($testimoni as $t)
                        <figure class="at-tsc shrink-0 snap-center rounded-[18px] bg-[#FFFFFF] border border-[#E4DDCF] overflow-hidden shadow-[0_12px_32px_-18px_rgba(30,61,34,0.45)] flex flex-col" style="width:60%;max-width:240px">
                            <div class="relative aspect-square bg-[#ECE7DC]">
                                @if ($t->photo)<img src="{{ Situs::gambar($t->photo) }}" alt="Foto kiriman {{ $t->name }}" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async">@endif
                                <span class="absolute inset-0" aria-hidden="true" style="background:linear-gradient(rgba(14,26,16,.35) 0%,rgba(14,26,16,0) 28%,rgba(14,26,16,0) 52%,rgba(14,26,16,.88) 100%)"></span>
                                <span class="absolute top-2 right-2 px-1.5 py-0.5 rounded-full bg-white/90"><span class="inline-flex items-center text-[#C99B3B]" aria-label="{{ $t->rating }} dari 5 bintang">@for ($i = 0; $i < $t->rating; $i++)<x-ikon nama="star" class="w-2.5 h-2.5 fill-current" />@endfor</span></span>
                                @if ($t->product)
                                    <div class="absolute inset-x-0 bottom-0 p-2.5 space-y-1.5">
                                        <a href="{{ route('produk', $t->product->slug) }}" class="max-w-full inline-flex items-center gap-1.5 pl-1 pr-2 py-1 rounded-xl bg-[#B5DC7C] text-[#1E3D22] text-left shadow-sm at-hit">
                                            @if ($t->product->image)<img src="{{ Situs::gambar($t->product->image) }}" alt="" class="w-5 h-5 rounded-full object-cover bg-[#ECE7DC] shrink-0" loading="lazy">@endif
                                            <span class="text-[11px] font-bold leading-tight line-clamp-1">{{ $t->product->name }}</span>
                                            <x-ikon nama="arrow-up-right" class="w-3 h-3 shrink-0" />
                                        </a>
                                    </div>
                                @endif
                            </div>
                            <p class="px-3 pt-3 text-[14px] leading-snug text-[#242926] flex-1">“{{ $t->quote }}”</p>
                            <figcaption class="px-3 py-2.5 flex items-center gap-2">
                                @if ($t->avatar)<img src="{{ Situs::gambar($t->avatar) }}" alt="" class="w-8 h-8 rounded-full object-cover shrink-0" style="box-shadow:#fff 0 0 0 2px,#D3E5C2 0 0 0 3px" loading="lazy">@endif
                                <span class="min-w-0">
                                    <span class="text-[12.5px] font-semibold block leading-tight text-[#242926] truncate">{{ $t->name }}</span>
                                    <span class="text-[11px] text-[#5C635E] block truncate">{{ collect([$t->role, $t->city])->filter()->join(' • ') }}</span>
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Layanan --}}
    <section aria-label="Layanan profesional" class="px-4">
        <div class="p-4 rounded-[20px] bg-[#FFFFFF] border border-[#E4DDCF] space-y-3">
            <div class="flex items-start gap-3">
                <span class="w-10 h-10 rounded-xl bg-[#EDF6E4] text-[#2D4F3E] border border-[#CFE4BC] flex items-center justify-center shrink-0" aria-hidden="true"><x-ikon nama="shovel" class="w-5 h-5" /></span>
                <div class="min-w-0"><h2 class="text-[16px] font-bold text-[#242926] leading-snug">Butuh bantuan menata atau mengotomatiskan kebun?</h2></div>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['Penataan balkon', 'Pelatihan', 'Smart garden'] as $l)
                    <span class="px-2.5 py-1 rounded-full bg-[#F6F4EE] border border-[#E4DDCF] text-[12px] text-[#242926]">{{ $l }}</span>
                @endforeach
            </div>
            <a href="{{ route('layanan') }}" class="w-full py-2.5 rounded-full bg-[#2D4F3E] hover:bg-[#1E3D22] text-[#FAF8EF] text-[14px] font-semibold inline-flex items-center justify-center gap-1.5 at-hit"><span>Lihat semua layanan</span><x-ikon nama="arrow-right" class="w-4 h-4" /></a>
        </div>
    </section>
</div>
@endsection
