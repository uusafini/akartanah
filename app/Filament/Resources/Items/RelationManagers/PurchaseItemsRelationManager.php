<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Item;
use App\Models\PurchaseItem;
use App\Support\Stok;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Riwayat harga beli barang per pemasok. */
class PurchaseItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'purchaseItems';

    protected static ?string $title = 'Riwayat pembelian';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Stok::bolehLihatHarga() && $ownerRecord->procurement !== 'Produksi';
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        $rp = fn ($n) => 'Rp '.Item::angka($n, 2);

        return $table
            ->modifyQueryUsing(fn ($query) => $query->whereHas('purchase', fn ($p) => $p->where('is_cancelled', false))
                ->with('purchase.supplier:id,name')->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
                ->select('purchase_items.*')->orderByDesc('purchases.purchased_on')->orderByDesc('purchase_items.id'))
            ->recordUrl(fn (PurchaseItem $r) => PurchaseResource::getUrl('edit', ['record' => $r->purchase_id]))
            ->columns([
                TextColumn::make('purchase.purchased_on')->label('Tanggal')->date('d M Y'),
                TextColumn::make('purchase.supplier.name')->label('Pemasok'),
                TextColumn::make('purchase.number')->label('Nota'),
                TextColumn::make('qty')->label('Jumlah')->alignEnd()->formatStateUsing(fn ($state, PurchaseItem $r) => Item::angka($state).' '.$r->unit_name),
                TextColumn::make('price')->label('Harga per satuan beli')->alignEnd()->formatStateUsing(fn ($state, PurchaseItem $r) => $rp($state).' / '.$r->unit_name),
                TextColumn::make('unit_cost')->label('Harga pokok')->alignEnd()
                    ->formatStateUsing(fn ($state) => $rp($state).' / '.$this->getOwnerRecord()->unit)
                    ->tooltip('Per satuan dasar, termasuk bagian ongkir dan diskon'),
            ]);
    }
}
