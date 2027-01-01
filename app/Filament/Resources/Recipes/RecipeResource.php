<?php

namespace App\Filament\Resources\Recipes;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Recipes\Pages\CreateRecipe;
use App\Filament\Resources\Recipes\Pages\EditRecipe;
use App\Filament\Resources\Recipes\Pages\ListRecipes;
use App\Models\Item;
use App\Models\Recipe;
use App\Support\Stok;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RecipeResource extends Resource
{
    use Berizin;

    protected static string $izin = 'produksi';

    protected static ?string $model = Recipe::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'resep';

    protected static ?string $pluralModelLabel = 'Resep';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && ! $record->productions()->exists();
    }

    private static function satuan(?int $itemId): ?string
    {
        return $itemId ? Item::query()->whereKey($itemId)->value('unit') : null;
    }

    public static function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();

        return $schema->columns(1)->components([
            Section::make('Resep')->columns(3)->schema([
                Select::make('item_id')->label('Barang hasil')->required()->searchable()->live()->columnSpan(2)
                    ->options(fn () => Item::query()->aktif()->whereIn('procurement', ['Produksi', 'Beli & produksi'])->orderBy('code')->get()
                        ->mapWithKeys(fn (Item $i) => [$i->id => $i->code.' · '.$i->name]))
                    ->helperText('Hanya barang dengan cara pengadaan Produksi atau Beli & produksi.'),
                TextInput::make('name')->label('Nama resep')->required()->maxLength(255)->placeholder('Blok 1 kg, mesin baru'),
                TextInput::make('output_qty')->label('Hasil per resep')->numeric()->required()->gt(0)->default(100)
                    ->suffix(fn (Get $get) => static::satuan($get('item_id'))),
                TextInput::make('loss_pct')->label('Perkiraan susut')->numeric()->minValue(0)->maxValue(100)->default(0)->suffix('%')
                    ->helperText('Catatan saja; HPP selalu dihitung dari pemakaian nyata.'),
                TextInput::make('extra_cost')->label('Biaya tambahan per resep (Rp)')->numeric()->minValue(0)->default(0)->visible($harga)
                    ->helperText('Upah, listrik mesin, dll. untuk sekali resep.'),
                Toggle::make('is_default')->label('Resep utama')->inline(false)->default(true),
                Toggle::make('is_active')->label('Aktif')->inline(false)->default(true),
                Textarea::make('notes')->label('Catatan / cara kerja')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Komponen')->description('Bahan dan kemasan yang habis untuk satu resep, dalam satuan dasar barangnya.')->schema([
                Repeater::make('components')->relationship()->hiddenLabel()->orderColumn('sort')->columns(12)->minItems(1)
                    ->addActionLabel('Tambah komponen')->live()
                    ->schema([
                        Select::make('item_id')->label('Barang')->required()->searchable()->distinct()->columnSpan(8)->live()
                            ->options(fn () => Item::query()->aktif()->whereIn('type', ['Bahan baku', 'Kemasan', 'Barang jadi beli', 'Barang jadi produksi', 'Perlengkapan'])
                                ->orderBy('type')->orderBy('code')->get()->mapWithKeys(fn (Item $i) => [$i->id => $i->code.' · '.$i->name.' ('.$i->type.')'])),
                        TextInput::make('qty')->label('Jumlah')->numeric()->required()->gt(0)->columnSpan(4)->live(onBlur: true)
                            ->suffix(fn (Get $get) => static::satuan($get('item_id'))),
                    ]),
                Placeholder::make('perkiraan')->label('Perkiraan HPP per unit hasil')->visible($harga)
                    ->content(function (Get $get) {
                        $bahan = 0.0;
                        foreach ($get('components') ?? [] as $k) {
                            $bahan += (float) ($k['qty'] ?? 0) * (float) Item::query()->whereKey($k['item_id'] ?? 0)->value('avg_cost');
                        }
                        $hasil = (float) $get('output_qty');
                        $satuan = static::satuan($get('item_id'));

                        return $hasil > 0 ? 'Rp '.Item::angka(($bahan + (float) $get('extra_cost')) / $hasil, 2).' / '.$satuan.' (dari HPP bahan saat ini)' : '-';
                    }),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item', 'components.item'])->withCount('components'))
            ->columns([
                TextColumn::make('name')->label('Resep')->searchable()->weight('bold')->description(fn (Recipe $r) => $r->item?->name),
                TextColumn::make('output_qty')->label('Hasil')->formatStateUsing(fn ($state, Recipe $r) => Item::angka($state).' '.$r->item?->unit),
                TextColumn::make('components_count')->label('Komponen'),
                TextColumn::make('perkiraan')->label('Perkiraan HPP')->visible($harga)->alignEnd()
                    ->state(fn (Recipe $r) => $r->perkiraanHpp())->formatStateUsing(fn ($state, Recipe $r) => 'Rp '.Item::angka($state, 2).' / '.$r->item?->unit),
                IconColumn::make('is_default')->label('Utama')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Aktif')->default(true)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecipes::route('/'),
            'create' => CreateRecipe::route('/create'),
            'edit' => EditRecipe::route('/{record}/edit'),
        ];
    }
}
