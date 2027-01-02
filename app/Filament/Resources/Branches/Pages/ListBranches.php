<?php

namespace App\Filament\Resources\Branches\Pages;

use App\Filament\Concerns\PunyaTampilanKartu;
use App\Filament\Resources\Branches\BranchResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBranches extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $tampilanBawaan = 'kartu';

    protected static string $resource = BranchResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
