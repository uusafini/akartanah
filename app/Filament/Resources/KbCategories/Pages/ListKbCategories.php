<?php

namespace App\Filament\Resources\KbCategories\Pages;

use App\Filament\Resources\KbCategories\KbCategoryResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\PunyaTampilanKartu;
use Filament\Resources\Pages\ListRecords;

class ListKbCategories extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $resource = KbCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
