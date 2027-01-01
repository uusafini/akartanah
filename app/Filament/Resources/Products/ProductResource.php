<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Filament\Concerns\Berizin;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class ProductResource extends Resource
{
    use Berizin;

    protected static string $izin = 'produk';

    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Informasi dasar')->columns(2)->schema([
                TextInput::make('name')->label('Nama produk')->required()->maxLength(255)
                    ->live(onBlur: true)->afterStateUpdated(fn ($state, $set, $get) => $get('slug') ? null : $set('slug', Str::slug($state))),
                TextInput::make('slug')->label('Alamat halaman')->required()->unique(ignoreRecord: true)->helperText('Dipakai di /produk/alamat-halaman'),
                TextInput::make('code')->label('Kode produk')->required()->unique(ignoreRecord: true)->maxLength(30),
                Select::make('status')->label('Status')->options(Product::STATUS)->default('Aktif')->required(),
                Select::make('category_id')->label('Kategori')->relationship('category', 'name')->searchable()->preload(),
                TextInput::make('subcategory')->label('Subkategori'),
                Select::make('line')->label('Lini')->options(Product::LINI),
                TextInput::make('badge')->label('Label kartu'),
                TagsInput::make('collections')->label('Koleksi')->columnSpanFull(),
            ]),
            Section::make('Deskripsi')->schema([
                TextInput::make('short_description')->label('Deskripsi singkat')->maxLength(300),
                Textarea::make('description')->label('Deskripsi lengkap')->rows(6),
                Grid::make(2)->schema([
                    Textarea::make('suitability')->label('Cocok untuk')->rows(2),
                    Textarea::make('limitation')->label('Perhatian / batasan')->rows(2),
                ]),
                Repeater::make('specs')->label('Spesifikasi')->schema([
                    TextInput::make('label')->label('Nama')->required(),
                    TextInput::make('value')->label('Nilai')->required(),
                ])->columns(2)->defaultItems(0)->collapsible()->addActionLabel('Tambah spesifikasi'),
            ]),
            Section::make('Varian dan harga')->description('Harga ditulis sebagai angka rupiah tanpa titik, mis. 39000.')->schema([
                Repeater::make('variants')->label('Varian')->addActionLabel('Tambah varian')->relationship()->orderColumn('sort')->schema([
                    TextInput::make('name')->label('Nama varian')->required(),
                    TextInput::make('sku')->label('SKU')->required()->distinct(),
                    TextInput::make('price')->label('Harga (Rp)')->numeric()->minValue(0)->required(),
                    TextInput::make('compare_price')->label('Harga coret (Rp)')->numeric()->minValue(0)
                        ->helperText('Hanya bila harga ini benar pernah berlaku.')
                        ->rule(fn ($get) => fn ($attr, $value, $fail) => $value && $value <= (int) $get('price') ? $fail('Harga coret harus lebih tinggi dari harga jual.') : null),
                    TextInput::make('weight_gram')->label('Berat (gram)')->numeric()->minValue(0),
                    Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                    Select::make('item_id')->label('Barang (stok)')->columnSpan(4)->searchable()->live()
                        ->relationship('item', 'name', fn ($query) => $query->whereIn('type', ['Barang jadi beli', 'Barang jadi produksi']))
                        ->getOptionLabelFromRecordUsing(fn (\App\Models\Item $r) => $r->code.' · '.$r->name)
                        ->unique('product_variants', 'item_id', ignoreRecord: true)
                        ->helperText('Stok varian ini diambil dari barang tersebut. Kosong = stok tidak dilacak (mis. paket, kelas).'),
                    Toggle::make('allow_preorder')->label('Boleh pre-order saat habis')->inline(false)->columnSpan(2),
                    Repeater::make('components')->label('Isi paket')->relationship()->orderColumn('sort')->columnSpanFull()->columns(6)
                        ->visible(fn (\Filament\Schemas\Components\Utilities\Get $get) => blank($get('item_id')))
                        ->defaultItems(0)->addActionLabel('Tambah isi paket')->collapsible()
                        ->helperText('Untuk paket yang dirakit saat terjual: stok paket dihitung dari isinya, dan stok isinya berkurang saat paket dikirim. Kosongkan untuk varian yang stoknya tidak dilacak (mis. kelas online).')
                        ->itemLabel(fn (array $state): ?string => filled($state['item_id'] ?? null) ? \App\Models\Item::query()->whereKey($state['item_id'])->value('name').' × '.\App\Models\Item::angka($state['qty'] ?? 0) : null)
                        ->schema([
                            Select::make('item_id')->label('Barang')->required()->searchable()->distinct()->columnSpan(4)
                                ->options(fn () => \App\Models\Item::query()->aktif()->orderBy('code')->get()->mapWithKeys(fn ($i) => [$i->id => $i->code.' · '.$i->name])),
                            TextInput::make('qty')->label('Jumlah per paket')->numeric()->required()->gt(0)->default(1)->columnSpan(2),
                        ]),
                ])->columns(6)->minItems(1)->itemLabel(fn (array $state): ?string => $state['name'] ?? null),
            ]),
            Section::make('Foto dan SEO')->columns(2)->schema([
                FileUpload::make('image')->label('Foto utama')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->disk('public')->directory('media/produk')->imageEditor(),
                FileUpload::make('gallery')->label('Galeri')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->multiple()->reorderable()->disk('public')->directory('media/produk'),
                TextInput::make('seo_title')->label('Judul SEO')->maxLength(60)->helperText('Maksimal 60 karakter'),
                Textarea::make('seo_description')->label('Deskripsi SEO')->maxLength(160)->rows(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->label('')->disk('public')->square(),
                TextColumn::make('name')->label('Produk')->searchable()->sortable()->description(fn (Product $r) => $r->code),
                TextColumn::make('category.name')->label('Kategori')->sortable()->toggleable(),
                TextColumn::make('line')->label('Lini')->toggleable(),
                TextColumn::make('variants_min_price')->label('Harga mulai')->min('variants', 'price')->formatStateUsing(fn ($state) => $state === null ? '-' : 'Rp '.number_format((int) $state, 0, ',', '.'))->sortable(),
                TextColumn::make('variants_count')->label('Varian')->counts('variants'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state): string => match ($state) {
                    'Terbit', 'Aktif', 'Tampil', 'Lolos', 'Selesai', 'Dibayar' => 'success',
                    'Perlu ditinjau', 'Uji pasar', 'Menunggu uji', 'Menunggu bayar', 'Dikemas' => 'warning',
                    'Dikirim' => 'info',
                    'Dibatalkan', 'Ditahan' => 'danger',
                    default => 'gray',
                }),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')->options(Product::STATUS),
                SelectFilter::make('category_id')->label('Kategori')->relationship('category', 'name'),
                SelectFilter::make('line')->label('Lini')->options(Product::LINI),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
            'index' => ListProducts::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
