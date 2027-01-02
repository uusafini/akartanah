@use('App\Support\Pembukuan')
<x-filament-panels::page>
    @php
        $rp = fn ($n) => Pembukuan::rp($n);
        $tgl = fn ($d) => \Carbon\Carbon::parse($d)->translatedFormat('j F Y');
        $judul = ['laba-rugi' => 'Laporan Laba Rugi', 'neraca' => 'Laporan Posisi Keuangan (Neraca)', 'buku-besar' => 'Buku Besar', 'catatan' => 'Catatan atas Laporan Keuangan'][$lap] ?? '';
    @endphp
    <div class="atr atk">
        <div class="atk-tab">
            @foreach (['laba-rugi' => ['Laba rugi', 'heroicon-o-chart-bar'], 'neraca' => ['Neraca', 'heroicon-o-scale'], 'buku-besar' => ['Buku besar', 'heroicon-o-book-open'], 'catatan' => ['Catatan laporan', 'heroicon-o-clipboard-document-list']] as $k => [$l, $ik])
                <button type="button" wire:click="pilihLap('{{ $k }}')" @class(['aktif' => $lap === $k])>@svg($ik, 'atk-tab-ikon') {{ $l }}</button>
            @endforeach
        </div>

        <div class="atk-lap-alat">
            @if ($lap !== 'neraca' && $lap !== 'catatan')
                <label>Dari<input type="date" wire:model.live="dari" min="{{ Pembukuan::mulai() }}"></label>
            @endif
            <label>{{ in_array($lap, ['neraca', 'catatan']) ? 'Per tanggal' : 'Sampai' }}<input type="date" wire:model.live="sampai"></label>
            @if (in_array($lap, ['laba-rugi', 'buku-besar']) && count($daftarCabang) > 1)
                <label>Cabang<select wire:model.live="cabang">
                    <option value="">Semua cabang (gabungan)</option>
                    @foreach ($daftarCabang as $cid => $cnama)<option value="{{ $cid }}">{{ $cnama }}</option>@endforeach
                </select></label>
            @endif
            @if ($lap === 'buku-besar')
                <label>Akun<select wire:model.live="akun">
                    @foreach ($daftarAkun as $a)<option value="{{ $a->id }}">{{ $a->code }} · {{ $a->name }}</option>@endforeach
                </select></label>
            @endif
            @if ($lap !== 'neraca' && $lap !== 'catatan')
                <div class="atk-tab">
                    <button type="button" wire:click="periode('bulan-ini')">@svg('heroicon-o-calendar', 'atk-tab-ikon') Bulan ini</button>
                    <button type="button" wire:click="periode('bulan-lalu')">@svg('heroicon-o-calendar-days', 'atk-tab-ikon') Bulan lalu</button>
                    <button type="button" wire:click="periode('tahun-ini')">@svg('heroicon-o-calendar-date-range', 'atk-tab-ikon') Tahun ini</button>
                </div>
            @endif
        </div>

        <section class="atr-kotak">
            <div class="atk-kop">
                <b>{{ $nama }}</b>
                <b style="font-size:15px">{{ $judul }}</b>
                @if (in_array($lap, ['laba-rugi', 'buku-besar']) && count($daftarCabang) > 1)<span>{{ $namaCabang ?? 'Gabungan semua cabang' }}</span>@endif
                <span>{{ in_array($lap, ['neraca', 'catatan']) ? 'Per '.$tgl($sampai) : 'Periode '.$tgl($dari).' – '.$tgl($sampai) }}</span>
            </div>

            @if ($lap === 'laba-rugi')
                @php
                    $bagian = [['Pendapatan usaha', 'Pendapatan usaha', 'pendapatan'], ['Harga pokok penjualan', 'Harga pokok', 'hpp']];
                    $baris = fn ($g) => $lr['kel'][$g] ?? [];
                    $kol = $lalu !== null;
                    $nilaiLalu = fn ($akunId, $g) => collect($lalu['kel'][$g] ?? [])->first(fn ($x) => $x['akun']->id === $akunId)['nilai'] ?? 0;
                @endphp
                <table class="atk-lap">
                    @if ($kol)<tr><td></td><td class="n" style="font-size:12px;color:var(--at-redup)">Periode ini</td><td class="n" style="font-size:12px;color:var(--at-redup)">Periode sebelumnya</td></tr>@endif
                    @foreach ([['Pendapatan usaha', 'Pendapatan usaha', 'pendapatan', 'Jumlah pendapatan'], ['Harga pokok penjualan', 'Harga pokok', 'hpp', 'Jumlah harga pokok']] as [$label, $g, $kunci, $jml])
                        <tr class="kel"><td>{{ $label }}</td>@if ($kol)<td></td>@endif<td></td></tr>
                        @forelse ($baris($g) as $r)
                            <tr class="isi"><td>{{ $r['akun']->name }}</td><td class="n">{{ $rp($r['nilai']) }}</td>@if ($kol)<td class="n">{{ $rp($nilaiLalu($r['akun']->id, $g)) }}</td>@endif</tr>
                        @empty
                            <tr class="isi"><td style="color:var(--at-redup)">-</td><td class="n">{{ $rp(0) }}</td>@if ($kol)<td></td>@endif</tr>
                        @endforelse
                        <tr class="jml"><td>{{ $jml }}</td><td class="n">{{ $rp($lr[$kunci]) }}</td>@if ($kol)<td class="n">{{ $rp($lalu[$kunci]) }}</td>@endif</tr>
                    @endforeach
                    <tr class="besar"><td>Laba kotor</td><td class="n">{{ $rp($lr['kotor']) }}</td>@if ($kol)<td class="n">{{ $rp($lalu['kotor']) }}</td>@endif</tr>
                    <tr class="kel"><td>Beban operasional</td><td></td>@if ($kol)<td></td>@endif</tr>
                    @foreach ($baris('Beban operasional') as $r)
                        <tr class="isi"><td>{{ $r['akun']->name }}</td><td class="n">{{ $rp($r['nilai']) }}</td>@if ($kol)<td class="n">{{ $rp($nilaiLalu($r['akun']->id, 'Beban operasional')) }}</td>@endif</tr>
                    @endforeach
                    <tr class="jml"><td>Jumlah beban operasional</td><td class="n">{{ $rp($lr['operasional']) }}</td>@if ($kol)<td class="n">{{ $rp($lalu['operasional']) }}</td>@endif</tr>
                    <tr class="besar"><td>Laba usaha</td><td class="n">{{ $rp($lr['usaha']) }}</td>@if ($kol)<td class="n">{{ $rp($lalu['usaha']) }}</td>@endif</tr>
                    @if ($lr['lainMasuk'] || $lr['lainKeluar'] || ($kol && ($lalu['lainMasuk'] || $lalu['lainKeluar'])))
                        <tr class="kel"><td>Pendapatan dan beban lain</td><td></td>@if ($kol)<td></td>@endif</tr>
                        @foreach ($baris('Pendapatan lain') as $r)<tr class="isi"><td>{{ $r['akun']->name }}</td><td class="n">{{ $rp($r['nilai']) }}</td>@if ($kol)<td class="n">{{ $rp($nilaiLalu($r['akun']->id, 'Pendapatan lain')) }}</td>@endif</tr>@endforeach
                        @foreach ($baris('Beban lain') as $r)<tr class="isi"><td>{{ $r['akun']->name }}</td><td class="n">({{ $rp($r['nilai']) }})</td>@if ($kol)<td class="n">({{ $rp($nilaiLalu($r['akun']->id, 'Beban lain')) }})</td>@endif</tr>@endforeach
                    @endif
                    <tr class="besar"><td>Laba (rugi) bersih</td><td class="n @if ($lr['bersih'] < 0) minus @endif">{{ $rp($lr['bersih']) }}</td>@if ($kol)<td class="n">{{ $rp($lalu['bersih']) }}</td>@endif</tr>
                </table>
                @if (! empty($perCabang))
                    <h4 class="atk-sub" style="margin:18px 0 6px;font-weight:700">Per cabang</h4>
                    <table class="atk-lap">
                        <tr class="kel"><td>Cabang</td><td class="n">Pendapatan</td><td class="n">Laba kotor</td><td class="n">Laba bersih</td></tr>
                        @foreach ($perCabang as $pc)
                            <tr class="isi"><td>{{ $pc['nama'] }}</td><td class="n">{{ $rp($pc['lr']['pendapatan']) }}</td><td class="n">{{ $rp($pc['lr']['kotor']) }}</td><td class="n @if ($pc['lr']['bersih'] < 0) minus @endif">{{ $rp($pc['lr']['bersih']) }}</td></tr>
                        @endforeach
                    </table>
                @endif
                <p class="at-hpp-ket">"Biaya produksi & pembibitan ke persediaan" bernilai minus: biaya tenaga/overhead yang sudah masuk ke nilai stok hasil produksi dan pembibitan, agar tidak dihitung dua kali dengan gaji/beban yang dicatat di uang keluar.</p>

            @elseif ($lap === 'neraca')
                @if (count($daftarCabang) > 1)<p class="at-hpp-ket" style="margin-top:0">Neraca disajikan gabungan semua cabang. Laba rugi dan buku besar bisa dilihat per cabang.</p>@endif
                @php $seimbang = $nr['aset'] === $nr['kewajiban'] + $nr['ekuitas']; @endphp
                <div class="atr-dua">
                    @foreach ([['Aset', ['Aset']], ['Kewajiban dan ekuitas', ['Kewajiban', 'Ekuitas']]] as [$judulSisi, $daftar])
                        <table class="atk-lap">
                            <tr class="besar" style="border:0"><td style="border:0">{{ $judulSisi }}</td><td style="border:0"></td></tr>
                            @foreach ($daftar as $s)
                                @if (count($daftar) > 1)<tr class="kel"><td style="font-size:14.5px">{{ $s }}</td><td></td></tr>@endif
                                @foreach ($nr['sisi'][$s] as $kel => $rows)
                                    <tr class="kel"><td>{{ $kel }}</td><td></td></tr>
                                    @foreach ($rows as $r)
                                        <tr class="isi"><td>{{ $r['akun']?->name ?? $r['nama'] }}</td><td class="n @if ($r['nilai'] < 0) minus @endif">{{ $rp($r['nilai']) }}</td></tr>
                                    @endforeach
                                    @if (count($rows) > 1)<tr class="jml"><td>Jumlah {{ strtolower($kel) }}</td><td class="n">{{ $rp(array_sum(array_column($rows, 'nilai'))) }}</td></tr>@endif
                                @endforeach
                                @if (count($daftar) > 1)<tr class="jml"><td>Jumlah {{ strtolower($s) }}</td><td class="n">{{ $rp($nr[strtolower($s)]) }}</td></tr>@endif
                            @endforeach
                            <tr class="besar"><td>Jumlah {{ strtolower($judulSisi) }}</td><td class="n">{{ $rp($s === 'Aset' ? $nr['aset'] : $nr['kewajiban'] + $nr['ekuitas']) }}</td></tr>
                        </table>
                    @endforeach
                </div>
                <span class="atk-seimbang {{ $seimbang ? 'ok' : 'tidak' }}">{{ $seimbang ? 'Seimbang' : 'Tidak seimbang: selisih '.$rp($nr['aset'] - $nr['kewajiban'] - $nr['ekuitas']) }}</span>
                @if ($sampai === today()->toDateString() && $nr['persediaan_buku'] !== $stokGudang)
                    <p class="at-hpp-ket atk-cetak-sembunyi">Persediaan di buku {{ $rp($nr['persediaan_buku']) }}, nilai stok di Gudang {{ $rp($stokGudang) }} (selisih {{ $rp($stokGudang - $nr['persediaan_buku']) }}). Gunakan tombol "Samakan persediaan dengan gudang" bila selisih ini karena pembulatan atau stok sebelum pembukuan dimulai.</p>
                @endif

            @elseif ($lap === 'buku-besar')
                @if (! $akunDipilih)
                    <p class="atr-kosong">Pilih akun.</p>
                @else
                    @php $s = $saldoAwal; $normal = $akunDipilih->normalDebit() || in_array($akunDipilih->type, ['Aset', 'Beban']); @endphp
                    <h3>{{ $akunDipilih->code }} · {{ $akunDipilih->name }}</h3>
                    <table class="atr-tabel">
                        <thead><tr><th>Tanggal</th><th>Keterangan</th><th class="k">Debit</th><th class="k">Kredit</th><th class="k">Saldo</th></tr></thead>
                        <tbody>
                        <tr><td colspan="4"><i>Saldo awal</i></td><td class="k"><b>{{ $rp($s) }}</b></td></tr>
                        @forelse ($baris as $b)
                            @php $s += in_array($akunDipilih->type, ['Aset', 'Beban']) ? $b->debit - $b->credit : $b->credit - $b->debit; @endphp
                            <tr>
                                <td data-l="Tanggal">{{ \Carbon\Carbon::parse($b->date)->translatedFormat('j M Y') }}</td>
                                <td><a href="{{ \App\Filament\Resources\Journals\JournalResource::getUrl('view', ['record' => $b->id]) }}" wire:navigate><b>{{ \Illuminate\Support\Str::limit($b->description, 80) }}</b></a><small>{{ $b->number }} · {{ $b->kind }}{{ $b->memo ? ' · '.$b->memo : '' }}</small></td>
                                <td class="k" data-l="Debit">{{ $b->debit ? $rp($b->debit) : '' }}</td>
                                <td class="k" data-l="Kredit">{{ $b->credit ? $rp($b->credit) : '' }}</td>
                                <td class="k" data-l="Saldo">{{ $rp($s) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="atr-kosong">Tidak ada transaksi pada periode ini.</td></tr>
                        @endforelse
                        <tr><td colspan="2"><b>Saldo akhir</b></td><td class="k"><b>{{ $rp($baris->sum('debit')) }}</b></td><td class="k"><b>{{ $rp($baris->sum('credit')) }}</b></td><td class="k"><b>{{ $rp($s) }}</b></td></tr>
                        </tbody>
                    </table>
                @endif

            @else
                <div class="atk-catatan">
                    <h4>1. Umum</h4>
                    <p>{{ $nama }} adalah usaha produk dan perlengkapan berkebun (urban farming). Laporan keuangan disusun sejak {{ $tgl(Pembukuan::mulai()) }} dalam mata uang Rupiah.</p>
                    <h4>2. Dasar penyusunan dan kebijakan akuntansi</h4>
                    <ol>
                        <li>Laporan disusun mengacu pada Standar Akuntansi Keuangan Entitas Mikro, Kecil, dan Menengah (SAK EMKM), dengan dasar akrual dan biaya historis (harga perolehan).</li>
                        <li>Pendapatan penjualan diakui saat pembayaran pesanan diterima. Ongkos kirim yang ditagih ke pembeli dicatat sebagai pendapatan ongkos kirim.</li>
                        <li>Persediaan dicatat sebesar harga perolehan dengan metode rata-rata tertimbang. Harga perolehan pembelian termasuk ongkos kirim dan biaya lain, dikurangi diskon, tanpa PPN. Persediaan hasil produksi dan pembibitan mencakup bahan, tenaga kerja, dan overhead.</li>
                        <li>Aset tetap dicatat sebesar harga perolehan dan disusutkan dengan metode garis lurus sepanjang umur manfaat, dimulai bulan setelah perolehan.</li>
                        <li>Hutang usaha diakui saat barang pembelian diterima, sebesar nilai nota.</li>
                    </ol>
                    <h4>3. Kas dan bank</h4>
                    <table class="atk-lap">
                        @foreach ($nr['sisi']['Aset']['Kas & bank'] ?? [] as $r)<tr class="isi"><td>{{ $r['akun']->name }}{{ $r['akun']->bank_number ? ' ('.$r['akun']->bank_number.')' : '' }}</td><td class="n">{{ $rp($r['nilai']) }}</td></tr>@endforeach
                    </table>
                    <h4>4. Aset tetap</h4>
                    @if ($aset->isEmpty())<p>Tidak ada aset tetap yang tercatat.</p>@else
                    <table class="atr-tabel">
                        <thead><tr><th>Aset</th><th class="k">Harga perolehan</th><th class="k">Umur</th><th class="k">Akumulasi</th><th class="k">Nilai buku</th></tr></thead>
                        <tbody>
                        @foreach ($aset as $a)
                            <tr><td><b>{{ $a->name }}</b><small>{{ $a->category }} · {{ $a->acquired_on->translatedFormat('M Y') }}</small></td><td class="k">{{ $rp($a->cost) }}</td><td class="k">{{ $a->life_months }} bln</td><td class="k">{{ $rp($a->akumulasi($sampai)) }}</td><td class="k">{{ $rp($a->nilaiBuku($sampai)) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>@endif
                    <h4>5. Hutang usaha per pemasok</h4>
                    @if ($hutangPemasok->isEmpty())<p>Tidak ada hutang pemasok yang belum dibayar.</p>@else
                    <table class="atk-lap">@foreach ($hutangPemasok as $nm => $n)<tr class="isi"><td>{{ $nm }}</td><td class="n">{{ $rp($n) }}</td></tr>@endforeach</table>@endif
                    <h4>6. Ekuitas</h4>
                    <table class="atk-lap">
                        @foreach (collect($nr['sisi']['Ekuitas'])->flatten(1) as $r)<tr class="isi"><td>{{ $r['akun']?->name ?? $r['nama'] }}</td><td class="n">{{ $rp($r['nilai']) }}</td></tr>@endforeach
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
