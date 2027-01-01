<?php

namespace App\Filament\Resources\Suppliers\RelationManagers;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PurchasesRelationManager extends RelationManager
{
    protected static string $relationship = 'purchases';

    protected static ?string $title = 'Riwayat pembelian';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');

        return $table->defaultSort('purchased_on', 'desc')
            ->recordUrl(fn (Purchase $r) => PurchaseResource::getUrl('edit', ['record' => $r]))
            ->columns([
                TextColumn::make('number')->label('Nomor')->weight('bold'),
                TextColumn::make('purchased_on')->label('Tanggal')->date('d M Y'),
                TextColumn::make('total')->label('Total')->alignEnd()->formatStateUsing($rp),
                TextColumn::make('receive_status')->label('Barang')->badge()->state(fn (Purchase $r) => $r->is_cancelled ? 'Dibatalkan' : $r->receive_status),
                TextColumn::make('payment_status')->label('Bayar')->badge()
                    ->color(fn (string $state) => match ($state) { 'Lunas' => 'success', 'Sebagian' => 'warning', default => 'danger' }),
                TextColumn::make('due_on')->label('Jatuh tempo')->date('d M Y'),
            ]);
    }
}
