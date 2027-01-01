<?php

namespace App\Filament\Resources\FixedAssets\Pages;

use App\Filament\Resources\FixedAssets\FixedAssetResource;
use App\Support\Pembukuan;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFixedAssets extends ListRecords
{
    protected static string $resource = FixedAssetResource::class;

    public function mount(): void
    {
        parent::mount();
        Pembukuan::aman(fn () => Pembukuan::susutkan());
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah aset')];
    }
}
