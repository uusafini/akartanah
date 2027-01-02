<?php

namespace App\Filament\Resources\KbCategories\Pages;

use App\Filament\Resources\KbCategories\KbCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKbCategory extends CreateRecord
{
    protected static string $resource = KbCategoryResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }
}
