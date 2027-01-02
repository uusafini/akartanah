<?php

namespace App\Filament\Resources\KbItems\Pages;

use App\Filament\Resources\KbItems\KbItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKbItem extends CreateRecord
{
    protected static string $resource = KbItemResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
