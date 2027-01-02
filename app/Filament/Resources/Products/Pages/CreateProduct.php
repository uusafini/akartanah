<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /** Setelah simpan: ingatkan bila ada harga di bawah HPP/target margin, atau varian yang menunggu harga Owner. */
    protected function afterSave(): void
    {
        \App\Filament\Resources\Products\ProductResource::ingatkanHarga($this->record);
    }

    protected function afterCreate(): void
    {
        \App\Filament\Resources\Products\ProductResource::ingatkanHarga($this->record);
    }
}
