<?php

namespace App\Filament\Resources\StockLevels;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\StockLevels\Pages\ListStockLevels;
use App\Models\Item;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Support\Stok;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Stok saat ini per barang per gudang. */
class StockLevelResource extends Resource
{
    use Berizin;

    protected static string $izin = 'stok';

    protected static ?string $model = StockLevel::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;
    protected static ?string $cluster = \App\Filament\Clusters\Gudang::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'stok';

    protected static ?string $pluralModelLabel = 'Stok';

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $n = Item::query()->aktif()->where('min_stock', '>', 0)
            ->whereRaw('COALESCE((select sum(qty) from stock_levels where stock_levels.item_id = items.id), 0) <= items.min_stock')->count();

        return $n ?: null;
    }

    public static function getNavigationBadgeColor(): ?string { return 'warning'; }

    public static function getNavigationBadgeTooltip(): ?string { return 'Barang di bawah stok minimum'; }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn (Builder $query) => $query->join('items', 'items.id', '=', 'stock_levels.item_id')
                ->where('items.is_active', true)->select('stock_levels.*')->with(['item', 'warehouse']))
            ->defaultSort('items.code')
            ->recordUrl(fn (StockLevel $r) => ItemResource::getUrl('edit', ['record' => $r->item_id]))
            ->columns([
                TextColumn::make('item.code')->label('Kode')->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('items.code', $direction))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($w) => $w->where('items.code', 'like', "%$search%")->orWhere('items.name', 'like', "%$search%")))
                    ->weight('bold')->size('sm'),
                TextColumn::make('item.name')->label('Barang')->wrap()->description(fn (StockLevel $r) => $r->item?->type),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('qty')->label('Stok')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state, StockLevel $r) => Item::angka($state).' '.$r->item?->unit),
                TextColumn::make('reserved')->label('Dicadangkan')->alignEnd()->formatStateUsing(fn ($state) => Item::angka($state))->toggleable(),
                TextColumn::make('held')->label('Tertahan uji')->alignEnd()->formatStateUsing(fn ($state) => Item::angka($state))->toggleable(),
                TextColumn::make('tersedia')->label('Bisa dijual')->alignEnd()->weight('bold')
                    ->state(fn (StockLevel $r) => $r->tersedia())->formatStateUsing(fn ($state) => Item::angka($state)),
                TextColumn::make('keadaan')->label('Keadaan')->badge()
                    ->state(fn (StockLevel $r) => match (true) {
                        (float) $r->qty <= 0 => 'Habis',
                        (float) $r->item->min_stock > 0 && (float) $r->qty <= (float) $r->item->min_stock => 'Menipis',
                        default => 'Aman',
                    })
                    ->color(fn (string $state) => match ($state) { 'Habis' => 'danger', 'Menipis' => 'warning', default => 'success' }),
                TextColumn::make('nilai')->label('Nilai stok')->alignEnd()->visible($harga)
                    ->state(fn (StockLevel $r) => (float) $r->qty * (float) $r->item->avg_cost)
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))
                    ->summarize(Summarizer::make()->label('Total nilai')
                        ->using(fn ($query) => (float) $query->join('items as i2', 'i2.id', '=', 'stock_levels.item_id')->selectRaw('SUM(stock_levels.qty * i2.avg_cost) as t')->value('t'))
                        ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.'))),
            ])
            ->filters([
                SelectFilter::make('warehouse_id')->label('Gudang')->options(fn () => Warehouse::query()->pluck('name', 'id')),
                SelectFilter::make('jenis')->label('Jenis barang')->options(Item::JENIS)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($w, $v) => $w->where('items.type', $v))),
                Filter::make('menipis')->label('Menipis atau habis')
                    ->query(fn (Builder $query) => $query->whereColumn('stock_levels.qty', '<=', 'items.min_stock')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockLevels::route('/')];
    }
}
