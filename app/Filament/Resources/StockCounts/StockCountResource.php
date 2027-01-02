<?php

namespace App\Filament\Resources\StockCounts;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\StockCounts\Pages\CreateStockCount;
use App\Filament\Resources\StockCounts\Pages\EditStockCount;
use App\Filament\Resources\StockCounts\Pages\ListStockCounts;
use App\Models\Item;
use App\Models\StockCount;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Support\Stok;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class StockCountResource extends Resource
{
    use Berizin;

    protected static string $izin = 'stok';

    protected static ?string $model = StockCount::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static ?string $cluster = \App\Filament\Clusters\Gudang::class;


    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Opname';

    protected static ?string $modelLabel = 'opname';

    protected static ?string $pluralModelLabel = 'Opname';

    protected static ?string $recordTitleAttribute = 'number';

    public static function canEdit(Model $record): bool
    {
        return static::bolehUbah();
    }

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && $record->status === 'Draf';
    }

    /** Menyetujui opname: Superadmin atau Admin. */
    public static function bolehSetujui(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(['Superadmin', 'Admin']);
    }

    public static function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();
        $kunci = fn (?StockCount $record) => (bool) $record?->terkunci();

        return $schema->columns(1)->components([
            Section::make('Opname')->columns(3)->disabled($kunci)->schema([
                Select::make('warehouse_id')->label('Gudang')->options(fn () => Warehouse::query()->where('is_active', true)->pluck('name', 'id'))
                    ->default(fn () => Warehouse::query()->where('is_active', true)->value('id'))->required()->native(false)->live(),
                DatePicker::make('counted_on')->label('Tanggal hitung')->default(today())->required()->native(false)->maxDate(today()),
                Placeholder::make('status_tampil')->label('Status')->content(fn (?StockCount $record) => $record
                    ? $record->status.($record->approved_at ? ' oleh '.$record->approver?->name.', '.$record->approved_at->format('d M Y H:i') : '')
                    : 'Draf'),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Hasil hitung')
                ->description('Isi stok fisik yang dihitung. Baris yang dikosongkan tidak diubah. Stok sistem dibaca ulang saat disetujui.')
                ->disabled($kunci)->schema([
                    Repeater::make('items')->relationship()->hiddenLabel()->orderColumn('sort')->columns(12)->defaultItems(0)
                        ->addActionLabel('Tambah barang')->reorderable(false)->cloneable(false)
                        ->schema([
                            Select::make('item_id')->label('Barang')->required()->searchable()->distinct()->columnSpan(5)
                                ->options(fn () => Item::query()->aktif()->orderBy('code')->get()->mapWithKeys(fn (Item $i) => [$i->id => $i->code.' · '.$i->name]))
                                ->live(),
                            Placeholder::make('sistem')->label('Stok sistem')->columnSpan(2)
                                ->content(function (Get $get) {
                                    $item = $get('item_id') ? Item::query()->find($get('item_id')) : null;
                                    if (! $item) {
                                        return '-';
                                    }
                                    $q = StockLevel::query()->where('item_id', $item->id)->where('warehouse_id', $get('../../warehouse_id'))->value('qty');

                                    return Item::angka($q ?? 0).' '.$item->unit;
                                }),
                            TextInput::make('counted_qty')->label('Stok fisik')->numeric()->minValue(0)->columnSpan(2),
                            \App\Filament\Forms\Components\Rupiah::make('unit_cost')->desimal()->label('HPP awal (Rp)')->numeric()->minValue(0)->columnSpan(3)
                                ->visible($harga)
                                ->helperText('Hanya dipakai bila barang belum punya HPP.'),
                            TextInput::make('note')->label('Catatan')->maxLength(255)->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->weight('bold'),
                TextColumn::make('counted_on')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('warehouse.name')->label('Gudang'),
                TextColumn::make('items_count')->label('Baris')->counts('items'),
                TextColumn::make('creator.name')->label('Dibuat oleh'),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) { 'Disetujui' => 'success', 'Batal' => 'gray', default => 'warning' }),
            ])
            ->recordActions([EditAction::make()->label(fn (StockCount $r) => $r->terkunci() ? 'Lihat' : 'Ubah')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockCounts::route('/'),
            'create' => CreateStockCount::route('/create'),
            'edit' => EditStockCount::route('/{record}/edit'),
        ];
    }
}
