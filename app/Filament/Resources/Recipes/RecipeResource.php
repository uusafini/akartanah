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
                TextInput::make('output_qty')->label('Hasil per resep')->numeric()->required()->gt(0)->default(100)->live(onBlur: true)
                    ->suffix(fn (Get $get) => static::satuan($get('item_id'))),
                TextInput::make('loss_pct')->label('Perkiraan susut')->numeric()->minValue(0)->maxValue(100)->default(0)->suffix('%')
                    ->helperText('Catatan saja; HPP selalu dihitung dari pemakaian nyata.'),
                TextInput::make('extra_cost')->label('Biaya tambahan per resep (Rp)')->numeric()->minValue(0)->default(0)->visible($harga)
                    ->helperText('Upah, listrik mesin, dll. untuk sekali resep.'),
                Toggle::make('is_default')->label('Resep utama')->inline(false)->default(true),
                Toggle::make('is_active')->label('Aktif')->inline(false)->default(true),
                Textarea::make('notes')->label('Catatan / cara kerja')->rows(3)->columnSpanFull(),
            ]),
            Section::make('Bahan baku')
                ->description('Komposisi bahan yang dicampur, dalam persen dari berat bahan per unit hasil. Contoh media tanam: sekam bakar 25%, cocopeat 25%, tanah 50%.')
                ->columns(12)->schema([
                    TextInput::make('material_per_unit')->label('Bahan per 1 unit hasil')->numeric()->minValue(0)->columnSpan(5)->live(onBlur: true)
                        ->suffix(fn (Get $get) => $get('material_unit') ?: 'kg')
                        ->helperText(fn (Get $get) => 'Mis. kemasan 5 kg → isi 5. Satu resep memakai '.Item::angka((float) $get('output_qty') * (float) $get('material_per_unit')).' '.($get('material_unit') ?: 'kg').' bahan.')
                        ->required(fn (Get $get) => count($get('bahan') ?? []) > 0),
                    Select::make('material_unit')->label('Satuan bahan')->options(array_combine(Item::SATUAN, Item::SATUAN))->default('kg')->native(false)->columnSpan(3)->live(),
                    Placeholder::make('total_persen')->label('Total komposisi')->columnSpan(4)
                        ->content(function (Get $get) {
                            $t = collect($get('bahan') ?? [])->sum(fn ($k) => (float) ($k['percent'] ?? 0));
                            $warna = abs($t - 100) < 0.01 ? '#376B28' : '#A9461F';

                            return new \Illuminate\Support\HtmlString('<b style="color:'.$warna.'">'.e(Item::angka($t, 2)).'%</b>'.(abs($t - 100) < 0.01 || $t == 0 ? '' : ' · harus 100%'));
                        }),
                    Repeater::make('bahan')->relationship('bahan')->hiddenLabel()->orderColumn('sort')->columns(12)->defaultItems(0)->columnSpanFull()
                        ->addActionLabel('Tambah bahan baku')->live()
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => $data + ['role' => 'bahan'])
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => $data + ['role' => 'bahan'])
                        ->rules([fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            $baris = collect((array) $value);
                            if ($baris->isEmpty()) {
                                return;
                            }
                            $t = $baris->sum(fn ($k) => (float) ($k['percent'] ?? 0));
                            if (abs($t - 100) >= 0.01) {
                                $fail('Total komposisi bahan baku harus 100% (sekarang '.Item::angka($t, 2).'%).');
                            }
                            $satuan = $get('material_unit') ?: 'kg';
                            $beda = Item::query()->whereIn('id', $baris->pluck('item_id')->filter())->where('unit', '!=', $satuan)->pluck('name');
                            if ($beda->isNotEmpty()) {
                                $fail('Satuan bahan harus sama ('.$satuan.'). Beda satuan: '.$beda->implode(', ').'.');
                            }
                        }])
                        ->schema([
                            Select::make('item_id')->label('Bahan baku')->required()->searchable()->distinct()->columnSpan(7)->live()
                                ->options(fn () => Item::query()->aktif()->where('type', 'Bahan baku')->orderBy('name')->get()
                                    ->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' ('.$i->unit.')'])),
                            TextInput::make('percent')->label('Komposisi')->numeric()->required()->gt(0)->maxValue(100)->suffix('%')->columnSpan(2)->live(onBlur: true),
                            Placeholder::make('per_resep')->label('Per resep')->columnSpan(3)
                                ->content(fn (Get $get) => Item::angka((float) $get('../../output_qty') * (float) $get('../../material_per_unit') * (float) $get('percent') / 100).' '.($get('../../material_unit') ?: 'kg')),
                        ]),
                ]),
            Section::make('Komponen')
                ->description('Pelengkap per 1 unit hasil, mis. kemasan 1 pcs, label 1 lembar.')
                ->schema([
                    Repeater::make('komponen')->relationship('komponen')->hiddenLabel()->orderColumn('sort')->columns(12)->defaultItems(0)
                        ->addActionLabel('Tambah komponen')->live()
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => $data + ['role' => 'komponen'])
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => $data + ['role' => 'komponen'])
                        ->rules([fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            if (empty($value) && empty($get('bahan'))) {
                                $fail('Isi minimal satu bahan baku atau komponen.');
                            }
                        }])
                        ->schema([
                            Select::make('item_id')->label('Komponen')->required()->searchable()->distinct()->columnSpan(7)->live()
                                ->options(fn () => Item::query()->aktif()->whereIn('type', ['Komponen', 'Bahan baku'])->orderBy('type', 'desc')->orderBy('name')->get()
                                    ->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' ('.$i->unit.')'.($i->type === 'Bahan baku' ? ' · bahan baku' : '')])),
                            TextInput::make('per_unit')->label('Per unit hasil')->numeric()->required()->gt(0)->columnSpan(2)->live(onBlur: true)
                                ->suffix(fn (Get $get) => static::satuan($get('item_id'))),
                            Placeholder::make('per_resep')->label('Per resep')->columnSpan(3)
                                ->content(fn (Get $get) => Item::angka((float) $get('../../output_qty') * (float) $get('per_unit')).' '.static::satuan($get('item_id'))),
                        ]),
                    Placeholder::make('perkiraan')->label('Perkiraan HPP per unit hasil')->visible($harga)
                        ->content(function (Get $get) {
                            $hasil = (float) $get('output_qty');
                            $bahanPerUnit = (float) $get('material_per_unit');
                            $biaya = 0.0;
                            foreach ($get('bahan') ?? [] as $k) {
                                $biaya += $hasil * $bahanPerUnit * (float) ($k['percent'] ?? 0) / 100 * (float) Item::query()->whereKey($k['item_id'] ?? 0)->value('avg_cost');
                            }
                            foreach ($get('komponen') ?? [] as $k) {
                                $biaya += $hasil * (float) ($k['per_unit'] ?? 0) * (float) Item::query()->whereKey($k['item_id'] ?? 0)->value('avg_cost');
                            }

                            return $hasil > 0 ? 'Rp '.Item::angka(($biaya + (float) $get('extra_cost')) / $hasil, 2).' / '.static::satuan($get('item_id')).' (dari HPP bahan saat ini)' : '-';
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
                TextColumn::make('komposisi')->label('Komposisi bahan')->state(fn (Recipe $r) => $r->ringkasanKomposisi() ?: '-')->wrap()->limit(80),
                TextColumn::make('components_count')->label('Baris')->alignEnd()->toggleable(isToggledHiddenByDefault: true),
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
