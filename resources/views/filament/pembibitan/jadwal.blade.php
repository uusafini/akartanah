<x-filament-panels::page>
    @php
        $url = fn ($id, $keg = null) => \App\Filament\Resources\NurseryBatches\NurseryBatchResource::getUrl('view', ['record' => $id]).($keg ? '?'.http_build_query(['action' => 'catat', 'actionArguments' => ['kegiatan' => $keg]]) : '');
        $tgl = fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('l, j M');
    @endphp
    <div class="atr atb">
        @if ($jumlahBatch === 0)
            <section class="atr-kotak"><p class="atr-kosong">Belum ada batch pembibitan yang berjalan.</p></section>
        @endif

        <section class="atr-kotak">
            <h3>Hari ini &amp; terlambat</h3>
            @if ($sekarang->isEmpty())
                <p class="atr-kosong">Semua jadwal sudah dikerjakan.</p>
            @else
                <ul class="atb-jadwal">
                    @foreach ($sekarang as $j)
                        <li class="{{ $j['terlambat'] ? 'telat' : 'kini' }}">
                            <div>
                                <b>{{ $j['kegiatan'] }} · {{ $j['tanaman'] }}</b>
                                <span><a href="{{ $url($j['batch_id']) }}" wire:navigate class="atb-tautan">{{ $j['kode'] }}</a>{{ $j['lokasi'] ? ' · '.$j['lokasi'] : '' }} · hari ke-{{ $j['hari_ke'] }}
                                    @if ($j['terlambat']) · terlambat{{ $j['terlewat'] > 1 ? ', terlewat '.$j['terlewat'].' kali' : ' sejak '.\Carbon\Carbon::parse($j['tanggal'])->translatedFormat('j M') }}@endif</span>
                                @if (filled($j['catatan']))<small>{{ $j['catatan'] }}</small>@endif
                            </div>
                            @if ($bolehUbah)<a class="atb-tombol" href="{{ $url($j['batch_id'], $j['kegiatan']) }}">Catat</a>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="atr-kotak">
            <h3>7 hari ke depan</h3>
            @forelse ($datang as $tanggal => $isi)
                <h4 class="atb-hari">{{ $tgl($tanggal) }}</h4>
                <ul class="atb-jadwal">
                    @foreach ($isi as $j)
                        <li class="nanti"><div><b>{{ $j['kegiatan'] }} · {{ $j['tanaman'] }}</b>
                            <span><a href="{{ $url($j['batch_id']) }}" wire:navigate class="atb-tautan">{{ $j['kode'] }}</a>{{ $j['lokasi'] ? ' · '.$j['lokasi'] : '' }} · hari ke-{{ $j['hari_ke'] }}</span>
                            @if (filled($j['catatan']))<small>{{ $j['catatan'] }}</small>@endif</div></li>
                    @endforeach
                </ul>
            @empty
                <p class="atr-kosong">Tidak ada jadwal.</p>
            @endforelse
        </section>

        @if ($siap->isNotEmpty())
            <section class="atr-kotak">
                <h3>Perkiraan siap jual (sampai 7 hari ke depan)</h3>
                <ul class="atb-jadwal">
                    @foreach ($siap as $b)
                        <li class="nanti"><div><b>{{ $b->protocol?->nama_lengkap }}</b>
                            <span><a href="{{ $url($b->id) }}" wire:navigate class="atb-tautan">{{ $b->code }}</a> · {{ $b->hidup() }} bibit hidup · {{ $b->expected_ready_on->isPast() ? 'sejak' : 'pada' }} {{ $b->expected_ready_on->translatedFormat('j M Y') }} · tahap {{ $b->stage }}</span></div></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-filament-panels::page>
