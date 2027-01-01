<?php

namespace App\Filament\Resources\StockMovements\Pages;

use App\Filament\Resources\StockMovements\StockMovementResource;
use Filament\Resources\Pages\ListRecords;

class ListStockMovements extends ListRecords
{
    protected static string $resource = StockMovementResource::class;

    protected ?string $subheading = 'Riwayat semua barang masuk dan keluar. Mutasi tidak bisa diubah; kesalahan dibetulkan dengan penyesuaian.';
}
