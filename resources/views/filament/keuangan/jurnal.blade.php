@php
    use App\Support\Pembukuan;
    $sumber = $j->source;
    $tautan = match (true) {
        $sumber instanceof \App\Models\Order => [\App\Filament\Resources\Orders\OrderResource::getUrl('edit', ['record' => $sumber]), 'Pesanan '.$sumber->number],
        $sumber instanceof \App\Models\Purchase => [\App\Filament\Resources\Purchases\PurchaseResource::getUrl('edit', ['record' => $sumber]), 'Nota '.$sumber->number],
        $sumber instanceof \App\Models\PurchasePayment => [\App\Filament\Resources\Purchases\PurchaseResource::getUrl('edit', ['record' => $sumber->purchase_id]), 'Pembayaran nota'],
        $sumber instanceof \App\Models\FixedAsset => [\App\Filament\Resources\FixedAssets\FixedAssetResource::getUrl('edit', ['record' => $sumber]), 'Aset '.$sumber->name],
        $sumber instanceof \App\Models\CashTransaction => [\App\Filament\Resources\CashTransactions\CashTransactionResource::getUrl(), 'Uang masuk & keluar'],
        $sumber instanceof \App\Models\StockMovement => [\App\Filament\Resources\StockMovements\StockMovementResource::getUrl(), 'Mutasi stok '.$sumber->type],
        default => null,
    };
@endphp
<div class="atr">
    <div class="atr-angka">
        <div><span>Tanggal</span><b>{{ $j->date->translatedFormat('j F Y') }}</b></div>
        <div><span>Jenis</span><b>{{ $j->kind }}</b></div>
        <div><span>Jumlah</span><b>{{ Pembukuan::rp($j->amount) }}</b></div>
        <div><span>Sumber</span><b style="font-size:14px">@if ($tautan)<a href="{{ $tautan[0] }}" wire:navigate class="atb-tautan">{{ $tautan[1] }}</a>@else{{ $j->kind === 'Manual' ? 'Dicatat manual' : '-' }}@endif</b><small>{{ $j->user?->name }}</small></div>
    </div>
    <section class="atr-kotak">
        <h3>{{ $j->description }}</h3>
        <table class="atr-tabel">
            <thead><tr><th>Akun</th><th>Catatan</th><th class="k">Debit</th><th class="k">Kredit</th></tr></thead>
            <tbody>
            @foreach ($j->lines as $l)
                <tr>
                    <td @if ($l->credit) style="padding-left:24px" @endif><b>{{ $l->account?->name }}</b><small>{{ $l->account?->code }}</small></td>
                    <td data-l="Catatan">{{ $l->memo }}</td>
                    <td class="k" data-l="Debit">{{ $l->debit ? Pembukuan::rp($l->debit) : '' }}</td>
                    <td class="k" data-l="Kredit">{{ $l->credit ? Pembukuan::rp($l->credit) : '' }}</td>
                </tr>
            @endforeach
            <tr><td colspan="2"><b>Jumlah</b></td><td class="k"><b>{{ Pembukuan::rp($j->lines->sum('debit')) }}</b></td><td class="k"><b>{{ Pembukuan::rp($j->lines->sum('credit')) }}</b></td></tr>
            </tbody>
        </table>
    </section>
</div>
