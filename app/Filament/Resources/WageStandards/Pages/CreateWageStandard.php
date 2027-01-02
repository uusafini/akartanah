<?php

namespace App\Filament\Resources\WageStandards\Pages;

use App\Filament\Resources\WageStandards\WageStandardResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWageStandard extends CreateRecord
{
    protected static string $resource = WageStandardResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
