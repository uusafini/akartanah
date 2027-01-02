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

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'code'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Status' => $record->status, 'Kategori' => $record->category?->name];
    }

    public static function getGlobalSearchEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['category']);
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;
    protected static ?string $cluster = \App\Filament\Clusters\Katalog::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'produk';

    protected static ?string $pluralModelLabel = 'Produk';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'xl' => 3])->components([
            \Filament\Schemas\Components\Tabs::make('produk')->persistTabInQueryString()->columnSpan(fn (string $operation) => $operation === 'edit' ? ['default' => 'full', 'xl' => 2] : 'full')->tabs([
                \Filament\Schemas\Components\Tabs\Tab::make('Informasi')->icon('heroicon-o-information-circle')->schema([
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
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Varian & harga')->icon('heroicon-o-swatch')->schema([
                    Section::make('Varian dan harga')->description(fn () => \App\Support\Harga::bolehUbah()
                        ? 'Harga ditulis sebagai angka rupiah tanpa titik, mis. 39000.'
                        : 'Harga jual hanya bisa diubah Owner atau Superadmin. Varian baru akan disimpan nonaktif sampai Owner mengisi harganya.')->schema([
                        Repeater::make('variants')->label('Varian')->addActionLabel('Tambah varian')->relationship()->orderColumn('sort')->schema([
                            TextInput::make('name')->label('Nama varian')->required(),
                            TextInput::make('sku')->label('SKU')->required()->distinct(),
                            \App\Filament\Forms\Components\Rupiah::make('price')->label('Harga (Rp)')->numeric()->minValue(0)
                                ->required(fn () => \App\Support\Harga::bolehUbah())->disabled(fn () => ! \App\Support\Harga::bolehUbah())
                                ->placeholder(fn () => \App\Support\Harga::bolehUbah() ? null : 'Diisi Owner')
                                ->helperText(fn (\Filament\Schemas\Components\Utilities\Get $get) => match (true) {
                                    (bool) $get('price_pending') => 'Menunggu harga Owner.',
                                    ! \App\Support\Harga::bolehUbah() => 'Diatur Owner.',
                                    default => null,
                                }),
                            \Filament\Forms\Components\Hidden::make('price_pending')->dehydrated(false),
                            \App\Filament\Forms\Components\Rupiah::make('compare_price')->label('Harga coret (Rp)')->numeric()->minValue(0)
                                ->disabled(fn () => ! \App\Support\Harga::bolehUbah())
                                ->helperText('Hanya bila harga ini benar pernah berlaku.')
                                ->rule(fn ($get) => fn ($attr, $value, $fail) => $value && $value <= (int) $get('price') ? $fail('Harga coret harus lebih tinggi dari harga jual.') : null),
                            TextInput::make('weight_gram')->label('Berat (gram)')->numeric()->minValue(0),
                            Toggle::make('is_active')->label('Aktif')->default(true)->inline(false)
                                ->disabled(fn (\Filament\Schemas\Components\Utilities\Get $get) => (bool) $get('price_pending') && ! \App\Support\Harga::bolehUbah()),
                            Select::make('item_id')->label('Barang (stok)')->columnSpan(4)->searchable()->live()
                                ->relationship('item', 'name', fn ($query) => $query->whereIn('type', ['Produk']))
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
                    Section::make('Harga & margin')->visibleOn('edit')->visible(fn () => \App\Support\Stok::bolehLihatHarga())
                        ->description('HPP dari resep utama (barang produksi) atau HPP rata-rata stok (barang beli).')
                        ->schema([
                            \Filament\Forms\Components\Placeholder::make('harga_margin')->hiddenLabel()
                                ->content(fn (?Product $record) => $record ? static::tabelMargin($record) : null),
                        ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Foto & SEO')->icon('heroicon-o-photo')->schema([
                    Section::make('Foto dan SEO')->columns(2)->schema([
                        FileUpload::make('image')->label('Foto utama')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->disk('public')->directory('media/produk')->imageEditor(),
                        FileUpload::make('gallery')->label('Galeri')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->multiple()->reorderable()->disk('public')->directory('media/produk'),
                        TextInput::make('seo_title')->label('Judul SEO')->maxLength(60)->helperText('Maksimal 60 karakter'),
                        Textarea::make('seo_description')->label('Deskripsi SEO')->maxLength(160)->rows(2),
                    ]),
                ]),
            ]),
            \Filament\Schemas\Components\Section::make('Ringkasan')->columnSpan(['default' => 'full', 'xl' => 1])->visibleOn('edit')->schema([
                \Filament\Schemas\Components\View::make('filament.pratinjau.produk'),
            ]),
        ]);
    }

    public static function ingatkanHarga(Product $record): void
    {
        $record->load(['variants.item']);
        $menunggu = $record->variants->where('price_pending', true)->count();
        if ($menunggu && ! \App\Support\Harga::bolehUbah()) {
            \Filament\Notifications\Notification::make()->info()->title("$menunggu varian menunggu harga")
                ->body('Varian disimpan nonaktif. Owner akan mengisi harganya di Katalog › Harga jual, lalu varian otomatis tayang.')
                ->persistent()->send();
        }
        if (! \App\Support\Harga::bolehUbah() || ! \App\Support\Stok::bolehLihatHarga()) {
            return;
        }
        $pesan = $record->variants->where('price_pending', false)->map(fn ($v) => \App\Support\Harga::peringatan($v))->filter()->values();
        if ($pesan->isNotEmpty()) {
            \Filament\Notifications\Notification::make()->warning()->title('Periksa harga')
                ->body($pesan->map(fn ($t) => e($t))->implode('<br>'))->persistent()->send();
        }
    }

    /** Unit siap jual (jumlah semua varian aktif); null bila stok belum dihubungkan atau tidak dilacak. */
    public static function stok(Product $record): ?int
    {
        if (! \App\Support\Ketersediaan::aktif()) {
            return null;
        }
        $hasil = null;
        foreach ($record->variants as $v) {
            $n = \App\Support\Ketersediaan::jumlah($v);
            if ($n !== null) {
                $hasil = ($hasil ?? 0) + (int) floor($n);
            }
        }

        return $hasil;
    }

    /** Per varian: HPP, harga sekarang, margin website, dan saran harga per saluran. */
    public static function tabelMargin(Product $record): \Illuminate\Support\HtmlString
    {
        $varian = $record->variants()->with('item')->orderBy('sort')->get();
        if ($varian->isEmpty()) {
            return new \Illuminate\Support\HtmlString('<p class="at-hpp-ket">Belum ada varian.</p>');
        }
        $saluran = \App\Support\Harga::saluran();
        $langsung = collect($saluran)->firstWhere('jenis', 'langsung') ?? $saluran[0];
        $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
        $kepala = '<th>Varian</th><th>HPP</th><th>Harga sekarang</th><th>Margin</th>';
        foreach ($saluran as $s) {
            $kepala .= '<th>'.e($s['nama']).'</th>';
        }
        $baris = '';
        foreach ($varian as $v) {
            $hpp = \App\Support\Harga::hppBarang($v->item);
            $baris .= '<tr><td><b>'.e($v->name).'</b><small>'.e($v->sku).'</small></td>';
            if (! $hpp) {
                $baris .= '<td colspan="'.(3 + count($saluran)).'" class="kosong">HPP belum ada: '.($v->item ? 'isi resep atau catat pembelian/opname barang ini.' : 'varian belum terhubung ke barang.').'</td></tr>';
                continue;
            }
            $m = \App\Support\Harga::margin((float) $v->price, $hpp, $langsung);
            $aman = $m !== null && $m + 0.05 >= $langsung['margin'];
            $baris .= '<td class="angka">'.e($rp(round($hpp))).'</td><td class="angka">'.e($rp($v->price)).'</td>'
                .'<td class="angka"><span class="'.($aman ? 'ok' : 'kurang').'">'.e(\App\Models\Item::angka((float) $m, 1)).'%</span></td>';
            $saran = collect(\App\Support\Harga::saran($hpp))->keyBy('nama');
            foreach ($saluran as $s) {
                $x = $saran[$s['nama']] ?? null;
                $baris .= '<td class="angka">'.($x ? e($rp($x['harga'])).'<small>'.e(\App\Models\Item::angka((float) $x['margin'], 1)).'%</small>' : '-').'</td>';
            }
            $baris .= '</tr>';
        }

        return new \Illuminate\Support\HtmlString('<div class="at-harga-gulir"><table class="at-harga at-harga-lebar"><thead><tr>'.$kepala.'</tr></thead><tbody>'.$baris.'</tbody></table></div>'
            .'<p class="at-hpp-ket">Margin = margin bersih di website (target '.e(\App\Models\Item::angka($langsung['margin'], 0)).'%). Kolom saluran berisi saran harga dan margin bersihnya. Atur di Pengaturan situs › Harga jual.</p>');
    }

    /** Muat stok semua produk di halaman sekaligus (dipanggil tampilan kartu). */
    public static function siapkanKartu($records): void
    {
        if (\App\Support\Ketersediaan::aktif()) {
            \App\Support\Ketersediaan::muat(collect($records)->flatMap(fn ($p) => $p->variants->flatMap(fn ($v) => array_keys(\App\Support\Ketersediaan::kebutuhan($v))))->all());
        }
    }

    public static function kartu(Product $record): array
    {
        $stok = static::stok($record);
        $harga = $record->variants->min('price');

        return [
            'gambar' => \App\Support\Gambar::kecil($record->image, 400),
            'rasio' => '1/1',
            'badge' => [$record->status, \App\Filament\Support\Warna::status($record->status)],
            'atas' => $record->category?->name,
            'judul' => $record->name,
            'angka' => $harga !== null ? 'Rp '.number_format((int) $harga, 0, ',', '.') : null,
            'meta' => [
                $record->variants->count().' varian',
                $stok === null ? null : ($stok < 1 ? 'Stok habis' : 'Stok '.number_format($stok, 0, ',', '.')),
                $record->line,
            ],
        ];
    }

    public static function table(Table $table): Table
    {
        $stokAktif = \App\Support\Ketersediaan::aktif();

        return $table
            ->emptyStateHeading('Belum ada produk')->emptyStateDescription('Klik "Buat produk" untuk menambahkan produk pertama.')->emptyStateIcon(Heroicon::OutlinedShoppingBag)
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'category:id,name',
                'variants' => fn ($q) => $q->where('is_active', true)->with('components'),
            ]))
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('image')->label('')->state(fn (Product $record) => \App\Support\Gambar::kecil($record->image, 160))->square()->imageSize(44),
                TextColumn::make('name')->label('Produk')->searchable(['name', 'code'])->sortable()->wrap()
                    ->description(fn (Product $record) => $record->category?->name),
                TextColumn::make('line')->label('Lini')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('variants_min_price')->label('Harga mulai')->min('variants', 'price')->alignEnd()
                    ->formatStateUsing(fn ($state) => $state === null ? '-' : 'Rp '.number_format((int) $state, 0, ',', '.'))->sortable(),
                TextColumn::make('stok')->label('Stok')->alignEnd()->visible($stokAktif)
                    ->state(fn (Product $record) => static::stok($record))
                    ->formatStateUsing(fn ($state) => $state === null ? 'Tidak dilacak' : number_format((int) $state, 0, ',', '.'))
                    ->color(fn ($state) => $state === null ? 'gray' : ($state < 1 ? 'danger' : null))
                    ->placeholder('Tidak dilacak'),
                TextColumn::make('variants_count')->label('Varian')->counts('variants')->alignEnd()->toggleable(),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state) => \App\Filament\Support\Warna::status($state)),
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
