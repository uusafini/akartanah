<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Resources\Items\ItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    private function segarkan(): void
    {
        $this->record->refresh();
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        return [
            ItemResource::aksiSesuaikan()->after(fn () => $this->segarkan()),
            ItemResource::aksiTransfer()->after(fn () => $this->segarkan()),
            DeleteAction::make()->visible(fn () => ! $this->record->movements()->exists())
                ->modalDescription('Barang yang sudah punya mutasi stok tidak bisa dihapus; nonaktifkan saja.'),
        ];
    }
}
