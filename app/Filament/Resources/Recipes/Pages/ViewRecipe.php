<?php

namespace App\Filament\Resources\Recipes\Pages;

use App\Filament\Resources\Recipes\RecipeResource;
use App\Support\Stok;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ViewRecipe extends ViewRecord
{
    protected static string $resource = RecipeResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    public function getSubheading(): ?string
    {
        return $this->record->item?->name;
    }

    protected function getHeaderActions(): array
    {
        return [EditAction::make()->label('Ubah resep')->icon('heroicon-o-pencil-square')->button()];
    }

    public function infolist(Schema $schema): Schema
    {
        $r = $this->record->loadMissing(['item', 'components.item']);
        $harga = Stok::bolehLihatHarga();
        $hpp = $harga ? $r->rincianHpp() : null;
        $hargaJual = \App\Models\ProductVariant::query()->where('item_id', $r->item_id)->value('price');

        return $schema->components([
            View::make('filament.resep.lihat')->viewData([
                'r' => $r,
                'hpp' => $hpp,
                'mentah' => $r->bertingkat() ? $r->kebutuhanMentah() : [],
                'tabelHarga' => $hpp ? \App\Support\Harga::tabel($hpp['per_unit'], $hargaJual ? (int) $hargaJual : null, $r->item?->unit ?: 'unit') : null,
            ])->columnSpanFull(),
        ]);
    }
}
