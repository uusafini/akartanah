<?php

namespace App\Filament\Resources\StockCounts\Pages;

use App\Filament\Resources\StockCounts\StockCountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStockCounts extends ListRecords
{
    protected static string $resource = StockCountResource::class;

    protected ?string $subheading = 'Hitung fisik stok per gudang. Opname pertama dipakai untuk mengisi stok awal.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Opname baru')];
    }
}
