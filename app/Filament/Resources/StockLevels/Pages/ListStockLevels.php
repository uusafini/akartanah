<?php

namespace App\Filament\Resources\StockLevels\Pages;

use App\Filament\Resources\StockLevels\StockLevelResource;
use Filament\Resources\Pages\ListRecords;

class ListStockLevels extends ListRecords
{
    protected static string $resource = StockLevelResource::class;

    protected ?string $subheading = 'Stok per gudang. Barang yang belum pernah punya stok tidak muncul di sini; lihat menu Barang.';
}
