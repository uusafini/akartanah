<?php

namespace App\Filament\Resources\Purchases\RelationManagers;

use App\Models\PurchasePayment;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Pembayaran';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('paid_on')->label('Tanggal')->date('d M Y'),
            TextColumn::make('amount')->label('Jumlah')->alignEnd()->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.')),
            TextColumn::make('method')->label('Cara'),
            TextColumn::make('note')->label('Catatan')->wrap(),
            TextColumn::make('user.name')->label('Dicatat oleh'),
        ])
            ->recordActions([
                DeleteAction::make()->visible(fn () => (bool) auth()->user()?->can('pembelian.ubah'))
                    ->after(fn () => $this->getOwnerRecord()->refresh()),
            ])
            ->paginated(false);
    }
}
