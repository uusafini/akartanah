<?php

namespace App\Filament\Resources\StockMovements;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Support\Stok;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Buku mutasi: hanya dibaca. Mutasi dibuat lewat pembelian, produksi, penjualan, opname, atau penyesuaian. */
class StockMovementResource extends Resource
{
    use Berizin;

    protected static string $izin = 'stok';

    protected static ?string $model = StockMovement::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsUpDown;
    protected static ?string $cluster = \App\Filament\Clusters\Gudang::class;


    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'mutasi stok';

    protected static ?string $pluralModelLabel = 'Mutasi stok';

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function table(Table $table, bool $tanpaBarang = false): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->deferLoading()
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['item:id,code,name,unit', 'warehouse:id,name', 'user:id,name']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('moved_on')->label('Tanggal')->date('d M Y')->sortable()
                    ->description(fn (StockMovement $r) => $r->created_at?->format('H:i')),
                TextColumn::make('item.name')->label('Barang')->searchable(['code', 'name'])->wrap()->hidden($tanpaBarang)
                    ->description(fn (StockMovement $r) => $r->item?->code),
                TextColumn::make('warehouse.name')->label('Gudang')->toggleable(),
                TextColumn::make('type')->label('Jenis')->badge()->color(fn (StockMovement $r) => (float) $r->qty > 0 ? 'success' : 'danger'),
                TextColumn::make('qty')->label('Jumlah')->alignEnd()->weight('bold')
                    ->formatStateUsing(fn ($state, StockMovement $r) => ((float) $state > 0 ? '+' : '−').Item::angka(abs((float) $state)).' '.$r->item?->unit)
                    ->color(fn ($state) => (float) $state > 0 ? 'success' : 'danger'),
                TextColumn::make('balance_after')->label('Saldo')->alignEnd()->formatStateUsing(fn ($state) => Item::angka($state)),
                TextColumn::make('unit_cost')->label('Harga pokok')->alignEnd()->visible($harga)
                    ->formatStateUsing(fn ($state) => 'Rp '.Item::angka($state, 2)),
                TextColumn::make('note')->label('Catatan')->wrap()->limit(60)->toggleable(),
                TextColumn::make('user.name')->label('Petugas')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('item_id')->label('Barang')->relationship('item', 'name')->searchable()->preload()->hidden($tanpaBarang),
                SelectFilter::make('type')->label('Jenis')->options(array_combine(StockMovement::JENIS, StockMovement::JENIS))->multiple(),
                SelectFilter::make('warehouse_id')->label('Gudang')->options(fn () => Warehouse::query()->pluck('name', 'id')),
                Filter::make('tanggal')->schema([
                    DatePicker::make('dari')->label('Dari tanggal')->native(false),
                    DatePicker::make('sampai')->label('Sampai tanggal')->native(false),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['dari'] ?? null, fn ($w, $v) => $w->whereDate('moved_on', '>=', $v))
                    ->when($data['sampai'] ?? null, fn ($w, $v) => $w->whereDate('moved_on', '<=', $v))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListStockMovements::route('/')];
    }
}
