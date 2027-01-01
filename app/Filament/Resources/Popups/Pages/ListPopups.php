<?php

namespace App\Filament\Resources\Popups\Pages;

use App\Filament\Resources\Popups\PopupResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\PunyaTampilanKartu;
use Filament\Resources\Pages\ListRecords;

class ListPopups extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $tampilanBawaan = 'daftar';

    protected static string $resource = PopupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
