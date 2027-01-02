<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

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
