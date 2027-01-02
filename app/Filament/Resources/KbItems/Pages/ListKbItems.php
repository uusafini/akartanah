<?php

namespace App\Filament\Resources\KbItems\Pages;

use App\Filament\Resources\KbItems\KbItemResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\PunyaTampilanKartu;
use Filament\Resources\Pages\ListRecords;

class ListKbItems extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $resource = KbItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
