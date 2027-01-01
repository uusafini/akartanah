<?php

namespace App\Filament\Resources\Items\RelationManagers;

use App\Filament\Resources\StockMovements\StockMovementResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'Mutasi stok';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return StockMovementResource::table($table, tanpaBarang: true);
    }
}
