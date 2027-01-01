<?php

namespace App\Filament\Resources\PlantProtocols\Pages;

use App\Filament\Resources\PlantProtocols\PlantProtocolResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlantProtocol extends EditRecord
{
    protected static string $resource = PlantProtocolResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->visible(fn () => PlantProtocolResource::canDelete($this->record))];
    }
}
