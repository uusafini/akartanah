<?php

namespace App\Filament\Resources\WageStandards\Pages;

use App\Filament\Resources\WageStandards\WageStandardResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWageStandards extends ListRecords
{
    protected static string $resource = WageStandardResource::class;

    protected static ?string $title = 'Standar tunjangan';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat standar tahun baru')];
    }
}
