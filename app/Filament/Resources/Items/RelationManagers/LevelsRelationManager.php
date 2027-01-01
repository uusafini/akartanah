<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Models\Item;
use App\Models\StockLevel;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LevelsRelationManager extends RelationManager
{
    protected static string $relationship = 'levels';

    protected static ?string $title = 'Stok per gudang';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        $u = fn () => $this->getOwnerRecord()->unit;

        return $table->columns([
            TextColumn::make('warehouse.name')->label('Gudang'),
            TextColumn::make('qty')->label('Stok')->alignEnd()->formatStateUsing(fn ($state) => Item::angka($state).' '.$u()),
            TextColumn::make('reserved')->label('Dicadangkan')->alignEnd()->formatStateUsing(fn ($state) => Item::angka($state)),
            TextColumn::make('held')->label('Tertahan uji')->alignEnd()->formatStateUsing(fn ($state) => Item::angka($state)),
            TextColumn::make('tersedia')->label('Bisa dijual')->alignEnd()->weight('bold')
                ->state(fn (StockLevel $r) => $r->tersedia())->formatStateUsing(fn ($state) => Item::angka($state).' '.$u()),
        ])->paginated(false);
    }
}
