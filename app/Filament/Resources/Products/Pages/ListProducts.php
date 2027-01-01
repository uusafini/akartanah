<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\CreateAction;
use App\Filament\Concerns\PunyaTampilanKartu;
use Filament\Resources\Pages\ListRecords;

class ListProducts extends ListRecords
{
    use PunyaTampilanKartu;

    protected static string $tampilanBawaan = 'kartu';

    /** 5 kartu per baris, 20 per halaman */
    protected static int $kartuKolom = 5;

    protected static array $kartuPerHalaman = [20, 40, 80];

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return \App\Filament\Support\TabStatus::buat(\App\Models\Product::class, ['Aktif' => 'Aktif', 'Uji pasar' => 'Uji pasar', 'Nonaktif' => 'Nonaktif']);
    }
}
