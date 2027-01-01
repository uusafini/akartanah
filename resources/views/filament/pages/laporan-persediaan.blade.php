@php use Filament\Support\Icons\Heroicon; @endphp
<x-filament-panels::page>
    <div class="at-lap-bulan">
        <label for="lap-bulan">Periode</label>
        <select id="lap-bulan" wire:model.live="bulan" class="at-lap-select">
            @foreach ($pilihanBulan as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
        </select>
    </div>

    <div class="at-kartu-grid">
        @if ($harga)
            <div class="at-kartu">
                <div class="at-kartu-kepala"><span>Nilai persediaan</span><x-filament::icon :icon="Heroicon::OutlinedArchiveBox" class="at-ikon" /></div>
                <div class="at-angka">{{ $rp($nilaiTotal) }}</div>
                <div class="at-ket">stok × HPP rata-rata, semua gudang</div>
            </div>
            <div class="at-kartu">
                <div class="at-kartu-kepala"><span>Laba kotor</span><x-filament::icon :icon="Heroicon::OutlinedBanknotes" class="at-ikon" /></div>
                <div class="at-angka">{{ $rp($penjualan['laba']) }}</div>
                <div class="at-ket">{{ $penjualan['pesanan'] }} pesanan dikirim · omzet {{ $rp($penjualan['omzet']) }} · HPP {{ $rp($penjualan['hpp']) }}@if ($penjualan['persen'] !== null) · {{ str_replace('.', ',', $penjualan['persen']) }}%@endif</div>
            </div>
            <div class="at-kartu">
                <div class="at-kartu-kepala"><span>Hutang pembelian</span><x-filament::icon :icon="Heroicon::OutlinedReceiptPercent" class="at-ikon" /></div>
                <div class="at-angka">{{ $rp($hutang) }}</div>
                <div class="at-ket">sisa nota yang belum lunas</div>
            </div>
        @endif
        <div class="at-kartu">
            <div class="at-kartu-kepala"><span>Stok menipis atau habis</span><x-filament::icon :icon="Heroicon::OutlinedExclamationTriangle" class="at-ikon" /></div>
            <div class="at-angka">{{ $menipis->count() }}</div>
            <div class="at-ket">barang di bawah stok minimum · {{ $produksiJalan }} produksi berjalan</div>
        </div>
    </div>

    @if ($harga)
        <x-filament::section heading="Nilai persediaan per jenis">
            <table class="at-lap-tabel">
                <thead><tr><th>Jenis</th><th class="k">Barang</th><th class="k">Nilai</th></tr></thead>
                <tbody>
                    @forelse ($perJenis as $jenis => $r)
                        <tr><td>{{ $jenis }}</td><td class="k">{{ $r['barang'] }}</td><td class="k">{{ $rp($r['nilai']) }}</td></tr>
                    @empty
                        <tr><td colspan="3">Belum ada barang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    @endif

    <x-filament::section heading="Stok menipis atau habis" description="Barang aktif dengan stok di bawah atau sama dengan stok minimum.">
        <table class="at-lap-tabel">
            <thead><tr><th>Barang</th><th>Jenis</th><th class="k">Stok</th><th class="k">Minimum</th></tr></thead>
            <tbody>
                @forelse ($menipis as $i)
                    <tr><td><a class="at-lap-link" wire:navigate href="{{ \App\Filament\Resources\Items\ItemResource::getUrl('edit', ['record' => $i]) }}">{{ $i->code }} · {{ $i->name }}</a></td><td>{{ $i->type }}</td>
                        <td class="k">{{ $angka($i->total_qty ?? 0) }} {{ $i->unit }}</td><td class="k">{{ $angka($i->min_stock) }}</td></tr>
                @empty
                    <tr><td colspan="4">Tidak ada. Isi stok minimum di menu Barang agar barang yang menipis muncul di sini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-filament::section>

    @if ($harga)
        <x-filament::section heading="Margin per varian" description="Harga jual saat ini dikurangi HPP barang atau isi paket. Diurutkan dari margin terkecil; hanya varian yang sudah punya HPP.">
            <table class="at-lap-tabel">
                <thead><tr><th>Produk</th><th class="k">Harga jual</th><th class="k">HPP</th><th class="k">Margin</th></tr></thead>
                <tbody>
                    @forelse ($margin as $r)
                        <tr @class(['at-lap-rugi' => $r['margin'] < 0])>
                            <td>{{ $r['produk'] }} · {{ $r['varian'] }}</td><td class="k">{{ $rp($r['harga']) }}</td><td class="k">{{ $rp($r['hpp']) }}</td>
                            <td class="k">{{ $rp($r['margin']) }} ({{ str_replace('.', ',', $r['persen']) }}%)</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Belum ada varian dengan HPP. HPP terisi dari opname, pembelian, atau produksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-filament::section>
    @endif
</x-filament-panels::page>
