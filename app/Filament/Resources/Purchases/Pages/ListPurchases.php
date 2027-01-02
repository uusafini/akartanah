<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use App\Support\Stok;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPurchases extends ListRecords
{
    protected static string $resource = PurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nota pembelian baru')];
    }

    public function getTabs(): array
    {
        $aktif = fn (Builder $query) => $query->where('is_cancelled', false);
        $tabs = [
            'semua' => Tab::make('Semua')->icon('heroicon-o-squares-2x2'),
            'terima' => Tab::make('Belum diterima')->icon('heroicon-o-inbox-arrow-down')
                ->modifyQueryUsing(fn (Builder $query) => $aktif($query)->where('receive_status', '!=', 'Diterima'))
                ->badge(fn () => Purchase::query()->where('is_cancelled', false)->where('receive_status', '!=', 'Diterima')->count() ?: null),
        ];
        if (Stok::bolehLihatHarga()) {
            $tabs['hutang'] = Tab::make('Hutang')->icon('heroicon-o-credit-card')
                ->modifyQueryUsing(fn (Builder $query) => $aktif($query)->where('payment_status', '!=', 'Lunas')
                    ->reorder()->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id'))
                ->badge(fn () => Purchase::query()->where('is_cancelled', false)->where('payment_status', '!=', 'Lunas')->count() ?: null)
                ->badgeColor('danger');
        }

        return $tabs;
    }
}
