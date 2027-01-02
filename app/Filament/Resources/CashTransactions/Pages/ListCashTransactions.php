<?php

namespace App\Filament\Resources\CashTransactions\Pages;

use App\Filament\Resources\CashTransactions\CashTransactionResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCashTransactions extends ListRecords
{
    protected static string $resource = CashTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CashTransactionResource::aksiBuat('Masuk'),
            CashTransactionResource::aksiBuat('Keluar'),
            CashTransactionResource::aksiBuat('Pindah'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'semua' => Tab::make('Semua')->icon('heroicon-o-squares-2x2'),
            'masuk' => Tab::make('Uang masuk')->icon('heroicon-o-arrow-down-circle')->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'Masuk')),
            'keluar' => Tab::make('Uang keluar')->icon('heroicon-o-arrow-up-circle')->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'Keluar')),
            'pindah' => Tab::make('Pindah dana')->icon('heroicon-o-arrows-right-left')->modifyQueryUsing(fn (Builder $query) => $query->where('type', 'Pindah')),
        ];
    }
}
