<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\PunyaTampilanKartu;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $tampilanBawaan = 'kartu';

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
