<?php

namespace App\Filament\Resources\PlantProtocols\Pages;

use App\Filament\Resources\PlantProtocols\PlantProtocolResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePlantProtocol extends CreateRecord
{
    protected static string $resource = PlantProtocolResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
