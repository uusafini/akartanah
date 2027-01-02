<?php

namespace App\Filament\Resources\WageStandards\Pages;

use App\Filament\Resources\WageStandards\WageStandardResource;
use Filament\Resources\Pages\EditRecord;

class EditWageStandard extends EditRecord
{
    protected static string $resource = WageStandardResource::class;

    public function getTitle(): string
    {
        return 'Standar tunjangan '.$this->record->year;
    }

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\DeleteAction::make()];
    }
}
