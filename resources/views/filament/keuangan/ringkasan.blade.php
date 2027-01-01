@use('App\Support\Pembukuan')
<x-filament-panels::page>
    @php $rp = fn ($n) => Pembukuan::rp($n); @endphp
    <div class="atr atk">
        @unless ($adaSaldoAwal)
            <div class="atk-pesan">
                <b>Saldo awal belum diisi.</b> Pembukuan dimulai {{ \Carbon\Carbon::parse($mulai)->translatedFormat('j F Y') }}. Isi saldo kas, bank, hutang, dan pinjaman per tanggal itu supaya neraca benar.
                <a href="{{ \App\Filament\Pages\PengaturanKeuangan::getUrl() }}" wire:navigate>Isi saldo awal</a>
            </div>
        @endunless

        <div class="atk-kas">
            <div class="atk-total"><span>Total kas & bank</span><b>{{ $rp($totalKas) }}</b><small>per {{ today()->translatedFormat('j F Y') }}</small></div>
            @foreach ($kas as $k)
                <a class="atk-dompet" href="{{ \App\Filament\Pages\LaporanKeuangan::getUrl(['lap' => 'buku-besar', 'akun' => $k['akun']->id]) }}" wire:navigate>
                    <span>{{ $k['akun']->name }}</span>
                    <b @class(['minus' => $k['saldo'] < 0])>{{ $rp($k['saldo']) }}</b>
                    @if ($k['akun']->bank_number)<small>{{ $k['akun']->bank_number }}</small>@endif
                </a>
            @endforeach
        </div>

        <div class="atr-angka">
            <div><span>Uang masuk {{ $bulan }}</span><b style="color:#3E7E24">{{ $rp($masuk) }}</b><small>tanpa pindah dana</small></div>
            <div><span>Uang keluar {{ $bulan }}</span><b style="color:#B0413E">{{ $rp($keluar) }}</b></div>
            <div><span>Penjualan {{ $bulan }}</span><b>{{ $rp($lr['pendapatan']) }}</b><small>laba kotor {{ $rp($lr['kotor']) }}</small></div>
            <div class="utama"><span>Laba bersih {{ $bulan }}</span><b>{{ $rp($lr['bersih']) }}</b><small><a href="{{ \App\Filament\Pages\LaporanKeuangan::getUrl(['lap' => 'laba-rugi']) }}" wire:navigate>Lihat laba rugi</a></small></div>
        </div>

        <section class="atr-kotak">
            <h3>Pergerakan kas terakhir</h3>
            @if ($terakhir->isEmpty())
                <p class="atr-kosong">Belum ada catatan. Mulai dengan tombol Uang masuk atau Uang keluar di atas.</p>
            @else
                <table class="atr-tabel">
                    <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Kas</th><th class="k">Masuk</th><th class="k">Keluar</th></tr></thead>
                    <tbody>
                    @foreach ($terakhir as $j)
                        @foreach ($j->lines->filter(fn ($l) => $l->account?->is_cash) as $l)
                            <tr>
                                <td data-l="Tanggal">{{ $j->date->translatedFormat('j M') }}</td>
                                <td><a href="{{ \App\Filament\Resources\Journals\JournalResource::getUrl('view', ['record' => $j]) }}" wire:navigate><b>{{ \Illuminate\Support\Str::limit($j->description, 70) }}</b></a><small>{{ $j->kind }}</small></td>
                                <td data-l="Kas">{{ $l->account->name }}</td>
                                <td class="k" data-l="Masuk" style="color:#3E7E24">{{ $l->debit ? $rp($l->debit) : '' }}</td>
                                <td class="k" data-l="Keluar" style="color:#B0413E">{{ $l->credit ? $rp($l->credit) : '' }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
        @if ($tutup)<p class="at-hpp-ket">Buku sudah ditutup sampai {{ \Carbon\Carbon::parse($tutup)->translatedFormat('j F Y') }}.</p>@endif
    </div>
</x-filament-panels::page>
