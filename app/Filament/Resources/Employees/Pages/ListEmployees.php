<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Concerns\PunyaTampilanKartu;
use App\Filament\Resources\Employees\EmployeeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmployees extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $tampilanBawaan = 'kartu';

    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
