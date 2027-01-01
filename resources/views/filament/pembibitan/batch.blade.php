@php
    use App\Models\Item;
    use Illuminate\Support\Facades\Storage;
    $p = $b->protocol;
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $tgl = fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('j M Y');
    $hariIni = today()->toDateString();
    $tahap = collect($p?->tahap() ?? [])->pluck('nama')->push('Siap jual');
    $posisi = $tahap->search($b->stage);
    $lama = $p?->lamaHari() ?: 0;
    $tanam = max(1, $pop['tanam']);
    $segmen = [
        ['Hidup', $pop['hidup'], 'hidup'], ['Dipanen', $pop['dipanen'], 'panen'], ['Mati', $pop['mati'], 'mati'],
        ['Diafkir', $pop['afkir'], 'afkir'], ['Tidak tumbuh', $pop['tidak_tumbuh'], 'gagal'],
    ];
    $jadwalTampil = collect($jadwal)->filter(fn ($j) => ! $j['selesai'])->values();
    $terlambat = $jadwalTampil->filter(fn ($j) => $j['tanggal'] < $hariIni);
    // satu baris per kegiatan yang terlambat, sisanya yang akan datang
    $lewat = $terlambat->groupBy('kegiatan')->map(fn ($g) => $g->last() + ['terlewat' => $g->count()])->values();
    // yang akan datang: cukup jadwal terdekat per kegiatan, supaya siram harian tidak memenuhi daftar
    $datang = $jadwalTampil->filter(fn ($j) => $j['tanggal'] >= $hariIni)->groupBy('kegiatan')
        ->map(fn ($g) => $g->first() + ['berikut' => $g->skip(1)->take(3)->pluck('tanggal')->all()])->sortBy('tanggal')->values();
@endphp
<div class="atr atb">
    <div class="atr-angka">
        <div><span>Umur</span><b>{{ $b->umurHari() }} hari</b>@if ($lama)<small>dari ±{{ $lama }} hari</small>@endif</div>
        <div><span>Tahap</span><b>{{ $b->stage }}</b><small>{{ $b->status }}</small></div>
        <div><span>Bibit hidup</span><b>{{ number_format($pop['hidup'], 0, ',', '.') }}</b><small>dari {{ number_format($pop['tanam'], 0, ',', '.') }} ditanam</small></div>
        <div><span>Daya tumbuh</span><b>{{ $pop['daya_tumbuh'] !== null ? Item::angka($pop['daya_tumbuh'], 1).'%' : '-' }}</b><small>target {{ Item::angka($p?->target_germination, 0) }}%</small></div>
        <div><span>Perkiraan siap</span><b>{{ $b->expected_ready_on ? $tgl($b->expected_ready_on) : '-' }}</b>
            @if ($b->status === 'Berjalan' && $b->expected_ready_on)<small>{{ $b->expected_ready_on->isPast() ? 'sudah lewat' : 'dalam '.today()->diffInDays($b->expected_ready_on).' hari' }}</small>@endif</div>
        @if ($biaya)
            <div class="utama"><span>HPP per bibit saat ini</span><b>{{ $biaya['per_bibit'] > 0 ? $rp($biaya['per_bibit']) : '-' }}</b><small>{{ $biaya['hidup'] }} bibit · biaya berjalan {{ $rp($biaya['sisa']) }}</small></div>
        @endif
    </div>

    <section class="atr-kotak">
        <h3>Perjalanan tahap</h3>
        <ol class="atb-tahap">
            @foreach ($tahap as $i => $t)
                <li @class(['lewat' => $posisi !== false && $i < $posisi, 'kini' => $i === $posisi])><span>{{ $t }}</span></li>
            @endforeach
        </ol>
        <h3 style="margin-top:18px">Populasi</h3>
        <div class="atb-bar">
            @foreach ($segmen as [$l, $n, $k])
                @if ($n > 0)<i class="{{ $k }}" style="width: {{ $n / $tanam * 100 }}%" title="{{ $l }} {{ $n }}"></i>@endif
            @endforeach
        </div>
        <div class="atb-legenda">
            @foreach ($segmen as [$l, $n, $k])
                <span><i class="{{ $k }}"></i>{{ $l }} <b>{{ number_format($n, 0, ',', '.') }}</b></span>
            @endforeach
            <span>Jadi bibit <b>{{ Item::angka($pop['jadi'], 1) }}%</b> <small>(target {{ $p ? $p->perkiraanJadi(100) : 0 }}%)</small></span>
        </div>
    </section>

    @if ($b->status === 'Berjalan')
        <section class="atr-kotak">
            <h3>Jadwal perawatan</h3>
            @if ($lewat->isEmpty() && $datang->isEmpty())
                <p class="atr-kosong">{{ collect($p?->care)->isEmpty() ? 'Protokol tanaman ini belum punya jadwal perawatan.' : 'Tidak ada jadwal dalam 14 hari ke depan.' }}</p>
            @else
                <ul class="atb-jadwal">
                    @foreach ($lewat->concat($datang) as $j)
                        @php $status = $j['tanggal'] < $hariIni ? 'telat' : ($j['tanggal'] === $hariIni ? 'kini' : 'nanti'); @endphp
                        <li class="{{ $status }}">
                            <div>
                                <b>{{ $j['kegiatan'] }}</b>
                                <span>{{ $status === 'kini' ? 'Hari ini' : $tgl($j['tanggal']) }} · hari ke-{{ $j['hari_ke'] }}
                                    @if ($status === 'telat') · terlambat{{ ($j['terlewat'] ?? 1) > 1 ? ', terlewat '.$j['terlewat'].' kali' : '' }}@endif</span>
                                @if (! empty($j['berikut']))<small>Berikutnya {{ collect($j['berikut'])->map(fn ($t) => \Carbon\Carbon::parse($t)->translatedFormat('j M'))->implode(', ') }}</small>@endif
                                @if (filled($j['catatan']))<small>{{ $j['catatan'] }}</small>@endif
                            </div>
                            @if ($bolehUbah && $status !== 'nanti')
                                <button type="button" class="atb-tombol" wire:click="mountAction('catat', { kegiatan: @js($j['kegiatan']) })">Catat</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @if ($biaya)
        <section class="atr-kotak atr-dua">
            <div>
                <h3>Biaya &amp; HPP</h3>
                <table class="at-hpp"><tbody>
                    @foreach ([['Bahan semai (benih, media, wadah)', $biaya['semai']], ['Bahan perawatan (pupuk, pestisida, pot)', $biaya['perawatan']], ['Tenaga kerja', $biaya['tenaga']], ['Overhead lokasi ('.$rp($b->overhead_rate).'/bibit/hari)', $biaya['overhead']]] as [$l, $n])
                        <tr><td>{{ $l }}</td><td>{{ $rp($n) }}</td><td>{{ $biaya['total'] > 0 ? Item::angka($n / $biaya['total'] * 100, 1).'%' : '' }}</td></tr>
                    @endforeach
                    <tr class="jumlah"><td>Total biaya batch</td><td>{{ $rp($biaya['total']) }}</td><td></td></tr>
                    @if ($biaya['dibebankan'] > 0)<tr><td>Sudah dibebankan ke bibit yang dipanen</td><td>− {{ $rp($biaya['dibebankan']) }}</td><td></td></tr>@endif
                    <tr class="utama"><td>HPP per bibit hidup</td><td>{{ $biaya['per_bibit'] > 0 ? $rp($biaya['per_bibit']) : '-' }}</td><td></td></tr>
                </tbody></table>
                <p class="at-hpp-ket">Biaya bibit yang mati, afkir, atau tidak tumbuh ditanggung bibit yang hidup. Overhead bertambah setiap hari selama bibit masih di lokasi.</p>
            </div>
            <div>
                <h3>Info batch</h3>
                <dl class="atb-info">
                    <dt>Lokasi</dt><dd>{{ $b->warehouse?->name }}{{ $b->spot ? ' · '.$b->spot : '' }}</dd>
                    <dt>Tanggal tanam</dt><dd>{{ $tgl($b->sown_on) }}</dd>
                    <dt>Asal benih</dt><dd>{{ $b->source }}{{ $b->supplier ? ' · '.$b->supplier->name : '' }}{{ $b->seed_lot ? ' · lot '.$b->seed_lot : '' }}</dd>
                    <dt>Penanggung jawab</dt><dd>{{ $b->pic?->name ?? '-' }}</dd>
                    <dt>Barang hasil</dt><dd>{{ $b->outputItem?->name ?? 'Belum dipilih' }}</dd>
                    @if ($b->closed_on)<dt>Ditutup</dt><dd>{{ $tgl($b->closed_on) }}</dd>@endif
                </dl>
                @if (filled($p?->ready_standard))<h3 style="margin-top:14px">Standar siap jual</h3><p class="atb-teks">{!! nl2br(e($p->ready_standard)) !!}</p>@endif
            </div>
        </section>
    @endif

    <section class="atr-kotak">
        <h3>Jurnal kegiatan</h3>
        @if ($b->logs->isEmpty())
            <p class="atr-kosong">Belum ada catatan.</p>
        @else
            <ol class="atb-jurnal">
                @foreach ($b->logs as $l)
                    <li>
                        <div class="atb-jurnal-tgl">{{ $l->done_on->translatedFormat('j M') }}<small>{{ $l->done_on->translatedFormat('Y') }}</small></div>
                        <div class="atb-jurnal-isi">
                            <div class="atb-jurnal-kepala">
                                <b>{{ $l->activity }}</b>
                                @if ($l->stage_to)<span class="tag">→ {{ $l->stage_to }}</span>@endif
                                @if ($l->germinated_qty !== null)<span class="tag hijau">tumbuh {{ $l->germinated_qty }}</span>@endif
                                @if ($l->dead_qty)<span class="tag merah">mati {{ $l->dead_qty }}</span>@endif
                                @if ($l->cull_qty)<span class="tag oranye">afkir {{ $l->cull_qty }}</span>@endif
                                <small>{{ $l->user?->name }}</small>
                            </div>
                            @if ($l->items->isNotEmpty())
                                <p>Bahan: {{ $l->items->map(fn ($i) => $i->item?->name.' '.Item::angka($i->qty, 2).' '.$i->item?->unit)->implode(', ') }}@if ($biaya) · {{ $rp($l->material_cost) }}@endif</p>
                            @endif
                            @if ($l->labor_people && (float) $l->labor_hours)
                                <p>Tenaga: {{ $l->labor_people }} orang × {{ Item::angka($l->labor_hours, 1) }} jam{{ $biaya ? " · ".$rp($l->labor_cost) : "" }}</p>
                            @endif
                            @if (filled($l->notes))<p class="catatan">{!! nl2br(e($l->notes)) !!}</p>@endif
                            @if (! empty($l->photos))
                                <div class="atb-foto">
                                    @foreach ($l->photos as $f)
                                        <a href="{{ Storage::disk('public')->url($f) }}" target="_blank" rel="noopener"><img src="{{ \App\Support\Gambar::kecil($f, 240) }}" alt="Foto {{ $l->activity }}" loading="lazy"></a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <section class="atr-kotak">
        <h3>Panen</h3>
        @if ($b->harvests->isEmpty())
            <p class="atr-kosong">Belum ada bibit yang dipanen.</p>
        @else
            <table class="atr-tabel">
                <thead><tr><th>Tanggal</th><th>Barang</th><th class="k">Mutu</th><th class="k">Jumlah</th>@if ($biaya)<th class="k">HPP / bibit</th><th class="k">Nilai</th>@endif</tr></thead>
                <tbody>
                @foreach ($b->harvests as $h)
                    <tr>
                        <td data-l="Tanggal">{{ $tgl($h->harvested_on) }}</td>
                        <td><b>{{ $h->item?->name }}</b><small>{{ $h->warehouse?->name }}</small></td>
                        <td class="k" data-l="Mutu">Grade {{ $h->grade }}</td>
                        <td class="k" data-l="Jumlah"><b>{{ number_format($h->qty, 0, ',', '.') }}</b></td>
                        @if ($biaya)<td class="k" data-l="HPP">{{ $rp($h->unit_cost) }}</td><td class="k" data-l="Nilai">{{ $rp($h->total_cost) }}</td>@endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
