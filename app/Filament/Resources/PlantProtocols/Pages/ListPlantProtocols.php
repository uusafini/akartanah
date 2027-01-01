<?php

namespace App\Filament\Resources\PlantProtocols\Pages;

use App\Filament\Resources\PlantProtocols\PlantProtocolResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlantProtocols extends ListRecords
{
    protected static string $resource = PlantProtocolResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah protokol')];
    }
}
