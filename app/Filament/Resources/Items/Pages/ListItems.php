<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Resources\Items\ItemResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\PunyaTampilanKartu;
use Filament\Resources\Pages\ListRecords;

class ListItems extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $tampilanBawaan = 'daftar';

    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah barang')];
    }
}
