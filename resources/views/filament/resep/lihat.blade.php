@php
    use App\Models\Item;
    $satuan = $r->item?->unit ?: 'unit';
    $bahan = $r->components->where('role', 'bahan')->sortBy('sort');
    $komponen = $r->components->where('role', '!=', 'bahan')->sortBy('sort');
    $langkah = collect((array) $r->steps)->filter(fn ($l) => filled($l['judul'] ?? null))->values();
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $mu = $r->material_unit ?: 'kg';
    $totalBahan = (float) $r->output_qty * (float) $r->material_per_unit;
@endphp
<div class="atr">
    <div class="atr-angka">
        <div><span>Hasil sekali produksi</span><b>{{ Item::angka($r->output_qty) }} {{ $satuan }}</b></div>
        @if ((float) $r->material_per_unit > 0)
            <div><span>Isi per {{ $satuan }}</span><b>{{ Item::angka($r->material_per_unit) }} {{ $mu }}</b></div>
            <div><span>Total campuran bersih</span><b>{{ Item::angka($totalBahan) }} {{ $mu }}</b></div>
        @endif
        <div><span>Perkiraan waktu</span><b>{{ $r->duration_minutes ? Item::angka($r->duration_minutes).' menit' : '-' }}</b></div>
        @if ($hpp)
            <div class="utama"><span>HPP per {{ $satuan }}</span><b>{{ $hpp['per_unit'] > 0 ? 'Rp '.Item::angka($hpp['per_unit'], 0) : 'Belum ada' }}</b></div>
        @endif
        <div><span>Status</span><b>{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}{{ $r->is_default ? ' · utama' : '' }}</b></div>
        @if ($r->item?->flow)
            <div><span>Alur</span><b><span class="atr-alur atr-alur-{{ strtolower($r->item->flow) }}">{{ $r->item->alurLabel() }}</span></b></div>
        @endif
    </div>
    @if ($r->item?->flow && isset(Item::ALUR[$r->item->flow]))
        <p class="atr-alur-ket">{{ Item::ALUR[$r->item->flow][1] }}</p>
    @endif

    <section class="atr-kotak">
        <h3>{{ $r->item?->flow === 'KM' ? 'Isi yang dikemas' : 'Bahan' }}</h3>
        @if ($bahan->isEmpty())
            <p class="atr-kosong">Belum ada bahan.</p>
        @else
            <table class="atr-tabel">
                <thead><tr><th>Bahan</th><th class="k">Komposisi</th><th class="k">Susut</th><th class="k">Kebutuhan per produksi</th></tr></thead>
                <tbody>
                @foreach ($bahan as $k)
                    <tr>
                        <td><b>{{ $k->item?->name }}</b><small>{{ $k->item?->code }}</small></td>
                        <td class="k" data-l="Komposisi"><span class="atr-bar"><i style="width: {{ min(100, (float) $k->percent) }}%"></i></span>{{ Item::angka($k->percent, 1) }}%</td>
                        <td class="k" data-l="Susut">{{ (float) $k->loss_pct ? Item::angka($k->loss_pct, 1).'%' : '-' }}</td>
                        <td class="k" data-l="Per produksi"><b>{{ Item::angka($k->qty, 2) }} {{ $k->item?->unit }}</b></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="atr-kotak">
        <h3>Bahan tambahan &amp; komponen</h3>
        @if ($komponen->isEmpty())
            <p class="atr-kosong">Belum ada komponen.</p>
        @else
            <table class="atr-tabel">
                <thead><tr><th>Barang</th><th class="k">Per {{ $satuan }}</th><th class="k">Susut</th><th class="k">Kebutuhan per produksi</th></tr></thead>
                <tbody>
                @foreach ($komponen as $k)
                    <tr>
                        <td><b>{{ $k->item?->name }}</b><small>{{ $k->item?->code }} · {{ $k->item?->type }}</small></td>
                        <td class="k" data-l="Per {{ $satuan }}">{{ Item::angka($k->per_unit, 3) }} {{ $k->item?->unit }}</td>
                        <td class="k" data-l="Susut">{{ (float) $k->loss_pct ? Item::angka($k->loss_pct, 1).'%' : '-' }}</td>
                        <td class="k" data-l="Per produksi"><b>{{ Item::angka($k->qty, 2) }} {{ $k->item?->unit }}</b></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if (! empty($mentah))
        <section class="atr-kotak">
            <h3>Kebutuhan sampai bahan mentah</h3>
            <p class="atr-kosong" style="margin-bottom:10px">Resep ini memakai bahan yang dibuat sendiri. Untuk {{ Item::angka($r->output_qty) }} {{ $satuan }}, bahan mentah yang perlu disiapkan:</p>
            <table class="atr-tabel">
                <thead><tr><th>Bahan mentah</th><th>Lewat</th><th class="k">Jumlah</th></tr></thead>
                <tbody>
                @foreach ($mentah as $m)
                    <tr>
                        <td><b>{{ $m['item']->name }}</b><small>{{ $m['item']->code }}</small></td>
                        <td data-l="Lewat"><small>{{ $m['lewat'] ?: 'langsung' }}</small></td>
                        <td class="k" data-l="Jumlah"><b>{{ Item::angka($m['qty'], 2) }} {{ $m['item']->unit }}</b></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endif

    @if ($hpp)
        <section class="atr-kotak atr-dua">
            <div>
                <h3>Biaya &amp; HPP</h3>
                <table class="at-hpp"><tbody>
                    @foreach ([['Bahan (termasuk susut)', $hpp['bahan']], ['Bahan tambahan & komponen', $hpp['komponen']], ['Tenaga kerja ('.(int) $r->labor_people.' orang)', $hpp['tenaga']], ['Overhead', $hpp['overhead']]] as [$l, $n])
                        <tr><td>{{ $l }}</td><td>{{ $rp($n) }}</td><td>{{ $hpp['total'] > 0 ? Item::angka($n / $hpp['total'] * 100, 1).'%' : '' }}</td></tr>
                    @endforeach
                    @if ($hpp['lain'] > 0)<tr><td>Biaya lain</td><td>{{ $rp($hpp['lain']) }}</td><td></td></tr>@endif
                    <tr class="jumlah"><td>Total sekali produksi</td><td>{{ $rp($hpp['total']) }}</td><td></td></tr>
                    <tr class="utama"><td>HPP per {{ $satuan }}</td><td>{{ $rp($hpp['per_unit']) }}</td><td></td></tr>
                </tbody></table>
                <p class="at-hpp-ket">Harga bahan memakai HPP rata-rata stok saat ini.</p>
            </div>
            <div>
                <h3>Saran harga jual</h3>
                {!! $tabelHarga !!}
            </div>
        </section>
    @endif

    <section class="atr-kotak">
        <h3>Cara produksi</h3>
        @if ($langkah->isEmpty())
            <p class="atr-kosong">Belum ada langkah kerja. Klik “Ubah resep” untuk menambahkan.</p>
        @else
            <ol class="atr-langkah">
                @foreach ($langkah as $l)
                    <li>
                        <div class="atr-langkah-kepala">
                            <b>{{ $l['judul'] }}</b>
                            @if (filled($l['menit'] ?? null))<span>{{ $l['menit'] }} menit</span>@endif
                            @if (! empty($l['cek']))<span class="cek">Titik cek mutu</span>@endif
                        </div>
                        @if (filled($l['instruksi'] ?? null))<p>{!! nl2br(e($l['instruksi'])) !!}</p>@endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if (filled($r->quality_check) || filled($r->notes))
        <section class="atr-kotak atr-dua">
            @if (filled($r->quality_check))
                <div><h3>Standar hasil</h3><ul class="atr-daftar">@foreach (preg_split('/\r?\n/', trim($r->quality_check)) as $b)@if (trim($b) !== '')<li>{{ $b }}</li>@endif @endforeach</ul></div>
            @endif
            @if (filled($r->notes))
                <div><h3>Catatan &amp; keselamatan</h3><ul class="atr-daftar">@foreach (preg_split('/\r?\n/', trim($r->notes)) as $b)@if (trim($b) !== '')<li>{{ $b }}</li>@endif @endforeach</ul></div>
            @endif
        </section>
    @endif
</div>
