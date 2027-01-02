<?php

namespace App\Filament\Resources\Items;

use App\Exceptions\StokKurang;
use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Items\Pages\CreateItem;
use App\Filament\Resources\Items\Pages\EditItem;
use App\Filament\Resources\Items\Pages\ListItems;
use App\Filament\Resources\Items\RelationManagers\LevelsRelationManager;
use App\Filament\Resources\Items\RelationManagers\MovementsRelationManager;
use App\Models\Item;
use App\Models\Warehouse;
use App\Support\Stok;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ItemResource extends Resource
{
    use Berizin;

    protected static string $izin = 'stok';

    protected static ?string $model = Item::class;

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Kode' => $record->code, 'Kategori' => $record->type];
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;
    protected static ?string $cluster = \App\Filament\Clusters\Gudang::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'barang';

    protected static ?string $pluralModelLabel = 'Barang';

    protected static ?string $recordTitleAttribute = 'name';


    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->denganStok();
    }

    /** Produk dan Setengah jadi punya alur produk. */
    private static function berAlur(Get $get): bool
    {
        return in_array($get('type'), ['Produk', 'Setengah jadi'], true);
    }

    /** Dibuat lewat resep/pembibitan (punya nomor batch). */
    private static function dibuatSendiri(Get $get): bool
    {
        return static::berAlur($get) && $get('flow') && $get('flow') !== 'DG';
    }

    /** Bisa masuk lewat pembelian (pemasok & satuan beli). */
    private static function bisaDibeli(Get $get): bool
    {
        if ($get('type') === 'Bahan baku' && $get('own_source')) {
            return false;
        }

        return ! static::dibuatSendiri($get) || $get('can_buy');
    }

    public static function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();

        return $schema->columns(1)->components([
            Section::make('Barang')->columns(3)->schema([
                TextInput::make('code')->label('Kode')->required()->maxLength(40)->unique(ignoreRecord: true)
                    ->placeholder('BB-SABUT')->helperText('Kode unik, boleh SKU pemasok atau kode sendiri.'),
                TextInput::make('name')->label('Nama barang')->required()->maxLength(255)->columnSpan(2),
                Select::make('type')->label('Kategori')->options(Item::JENIS)->required()->native(false)->live()
                    ->afterStateUpdated(fn ($state, Set $set, Get $get) => in_array($state, ['Produk', 'Setengah jadi'], true) && (! $get('flow') || ($state === 'Setengah jadi' && $get('flow') === 'DG'))
                        ? $set('flow', $state === 'Produk' ? 'DG' : 'RC') : null)
                    ->helperText(fn (Get $get) => Item::KETERANGAN_JENIS[$get('type')] ?? 'Bahan baku dan komponen menjadi dasar resep produksi.'),
                Select::make('flow')->label('Alur produk')->options(Item::pilihanAlur())->native(false)->live()
                    ->visible(fn (Get $get) => static::berAlur($get))->required(fn (Get $get) => static::berAlur($get))
                    ->helperText(fn (Get $get) => Item::ALUR[$get('flow')][1] ?? null),
                Toggle::make('can_buy')->label('Boleh juga dibeli jadi')->inline(false)->live()
                    ->visible(fn (Get $get) => static::berAlur($get) && $get('flow') && $get('flow') !== 'DG')
                    ->helperText('Mis. saat stok produksi kurang, barang ini bisa masuk lewat nota pembelian.'),
                Toggle::make('own_source')->label('Hasil sendiri (tidak dibeli)')->inline(false)->live()
                    ->visible(fn (Get $get) => $get('type') === 'Bahan baku')
                    ->helperText('Mis. daun kering, sampah organik, kohe dari kebun sendiri.'),
                \App\Filament\Forms\Components\Rupiah::make('est_cost')->desimal()->label(fn (Get $get) => 'Taksiran harga pasar per '.($get('unit') ?: 'satuan'))
                    ->prefix('Rp')->minValue(0)->visible(fn (Get $get) => $harga && $get('type') === 'Bahan baku' && $get('own_source'))
                    ->helperText('Dipakai sebagai harga pokok bahan ini di resep dan saat stok ditambahkan.'),
                TextInput::make('unit')->label('Satuan dasar stok')->required()->maxLength(20)->default('pcs')
                    ->datalist(Item::SATUAN)->helperText('Stok selalu dihitung dalam satuan ini.'),
                TextInput::make('min_stock')->label('Stok minimum')->numeric()->minValue(0)->default(0)
                    ->suffix(fn (Get $get) => $get('unit'))->helperText('Di bawah angka ini, barang ditandai menipis.'),
                Select::make('supplier_id')->label('Pemasok utama')->relationship('supplier', 'name', fn ($query) => $query->where('is_active', true))
                    ->searchable()->preload()->visible(fn (Get $get) => static::bisaDibeli($get)),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                TextInput::make('batch_line')->label('Kode lini (nomor batch)')->maxLength(10)->placeholder('GL')
                    ->visible(fn (Get $get) => static::dibuatSendiri($get)),
                TextInput::make('batch_code')->label('Kode produk (nomor batch)')->maxLength(10)->placeholder('CP')
                    ->visible(fn (Get $get) => static::dibuatSendiri($get))
                    ->helperText('Nomor batch produksi: GL-CP-2701-01.'),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Satuan beli')->description('Bila pemasok menjual dalam satuan lain, mis. 1 karung = 25 kg.')
                ->visible(fn (Get $get) => static::bisaDibeli($get))->collapsible()->schema([
                    Repeater::make('units')->relationship()->hiddenLabel()->columns(2)->defaultItems(0)->addActionLabel('Tambah satuan beli')
                        ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null) ? '1 '.$state['name'].' = '.Item::angka($state['factor'] ?? 0).' satuan dasar' : null)
                        ->schema([
                            TextInput::make('name')->label('Nama satuan')->required()->maxLength(30)->placeholder('karung')->distinct(),
                            TextInput::make('factor')->label('Isi dalam satuan dasar')->numeric()->required()->gt(0)->placeholder('25'),
                        ]),
                ]),
            Section::make('Stok dan harga pokok')->columns(3)->visibleOn('edit')->schema([
                Placeholder::make('stok')->label('Stok semua gudang')
                    ->content(fn (?Item $record) => $record ? Item::angka($record->totalStok()).' '.$record->unit.' · '.$record->keadaan() : '-'),
                Placeholder::make('hpp')->label('HPP rata-rata')->visible($harga)
                    ->content(fn (?Item $record) => $record ? 'Rp '.Item::angka($record->avg_cost, 2).' / '.$record->unit : '-'),
                Placeholder::make('nilai')->label('Nilai stok')->visible($harga)
                    ->content(fn (?Item $record) => $record ? 'Rp '.number_format($record->totalStok() * (float) $record->avg_cost, 0, ',', '.') : '-'),
                Placeholder::make('dijual')->label('Dijual di website sebagai')->columnSpanFull()
                    ->content(fn (?Item $record) => $record?->variant ? $record->variant->product?->name.' · '.$record->variant->name.' (SKU '.$record->variant->sku.')' : 'Tidak dijual langsung'),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        $stok = $record->totalStok();
        $min = (float) $record->min_stock;
        $keadaan = $record->keadaan();
        $warna = match ($keadaan) { 'Habis' => 'danger', 'Menipis' => 'warning', default => 'success' };
        $harga = \App\Support\Stok::bolehLihatHarga();

        return [
            'atas' => $record->code,
            'judul' => $record->name,
            'sub' => $record->type,
            'angka' => \App\Models\Item::angka($stok).' '.$record->unit,
            'bilah' => ['persen' => $min > 0 ? $stok / ($min * 2) * 100 : ($stok > 0 ? 100 : 0), 'warna' => $warna, 'label' => $keadaan],
            'badge' => [$stok <= 0 ? 'Belum ada stok' : $keadaan, $warna],
            'meta' => [$min > 0 ? 'min '.\App\Models\Item::angka($min) : null, $harga ? 'HPP Rp '.\App\Models\Item::angka($record->avg_cost, 0) : null, $record->alurLabel() ?? ($record->own_source ? 'Hasil sendiri' : null)],
        ];
    }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->deferLoading()
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->weight('bold')->size('sm'),
                TextColumn::make('name')->label('Barang')->searchable()->sortable()->wrap(),
                TextColumn::make('type')->label('Kategori')->badge()->sortable()
                    ->color(fn (?string $state) => match ($state) { 'Bahan baku' => 'warning', 'Komponen' => 'info', 'Setengah jadi' => 'primary', 'Produk' => 'success', default => 'gray' }),
                TextColumn::make('total_qty')->label('Stok')->default(0)->sortable()->alignEnd()
                    ->formatStateUsing(fn ($state, Item $r) => Item::angka($state ?? 0).' '.$r->unit)
                    ->color(fn (Item $r) => match ($r->keadaan()) { 'Habis' => 'danger', 'Menipis' => 'warning', default => null })
                    ->description(fn (Item $r) => (float) $r->min_stock > 0 ? 'min '.Item::angka($r->min_stock) : null),
                TextColumn::make('avg_cost')->label('HPP')->visible($harga)->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state, Item $r) => 'Rp '.Item::angka($state, 2)),
                TextColumn::make('nilai')->label('Nilai stok')->visible($harga)->alignEnd()
                    ->state(fn (Item $r) => $r->totalStok() * (float) $r->avg_cost)
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((float) $state, 0, ',', '.')),
                TextColumn::make('flow')->label('Alur')->badge()->toggleable()
                    ->formatStateUsing(fn (?string $state) => Item::ALUR[$state][0] ?? $state)
                    ->color(fn (?string $state) => Item::ALUR[$state][2] ?? 'gray')
                    ->tooltip(fn (?string $state) => Item::ALUR[$state][1] ?? null)
                    ->placeholder('-'),
                TextColumn::make('supplier.name')->label('Pemasok')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->label('Kategori')->options(Item::JENIS),
                SelectFilter::make('flow')->label('Alur produk')->options(Item::pilihanAlur()),
                Filter::make('menipis')->label('Stok menipis atau habis')->query(fn (Builder $query) => $query
                    ->whereRaw('COALESCE((select sum(qty) from stock_levels where stock_levels.item_id = items.id), 0) <= items.min_stock')),
                TernaryFilter::make('is_active')->label('Aktif')->default(true),
            ])
            ->recordActions([
                ActionGroup::make([
                    static::aksiSesuaikan(),
                    static::aksiTransfer(),
                    EditAction::make(),
                ]),
            ]);
    }

    public static function aksiSesuaikan(): Action
    {
        return Action::make('sesuaikan')->label('Sesuaikan stok')->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->visible(fn () => static::bolehUbah())
            ->modalDescription('Untuk koreksi kecil, barang rusak, atau kedaluwarsa. Untuk hitung fisik banyak barang, pakai Opname.')
            ->schema(fn (Item $record) => [
                Select::make('warehouse_id')->label('Gudang')->options(Warehouse::query()->where('is_active', true)->pluck('name', 'id'))
                    ->default(Warehouse::query()->where('is_active', true)->value('id'))->required()->native(false),
                Select::make('jenis')->label('Jenis')->options(['Penyesuaian' => 'Penyesuaian (tambah atau kurang)', 'Rusak' => 'Rusak atau kedaluwarsa (kurang)'])
                    ->default('Penyesuaian')->required()->native(false)->live(),
                TextInput::make('jumlah')->label('Jumlah')->numeric()->required()->suffix($record->unit)
                    ->helperText(fn (Get $get) => $get('jenis') === 'Rusak' ? 'Isi angka positif; stok akan dikurangi.' : 'Positif = tambah, negatif = kurang.'),
                \App\Filament\Forms\Components\Rupiah::make('harga')->desimal()->label('Harga pokok per '.$record->unit.' (Rp)')->numeric()->minValue(0)
                    ->visible(fn (Get $get) => Stok::bolehLihatHarga() && $get('jenis') === 'Penyesuaian' && (float) $get('jumlah') > 0)
                    ->default($record->own_source && (float) $record->est_cost > 0 ? (float) $record->est_cost : null)
                    ->helperText($record->own_source ? 'Bahan hasil sendiri: terisi taksiran harga pasar.' : 'Kosongkan untuk memakai HPP saat ini.'),
                DatePicker::make('tanggal')->label('Tanggal')->default(today())->required()->native(false)->maxDate(today()),
                TextInput::make('catatan')->label('Alasan')->required()->maxLength(255),
            ])
            ->action(function (Item $record, array $data, Action $action) {
                $jumlah = (float) $data['jumlah'];
                if ($data['jenis'] === 'Rusak') {
                    $jumlah = -abs($jumlah);
                }
                try {
                    Stok::catat($record, (int) $data['warehouse_id'], $jumlah, $data['jenis'],
                        hargaPokok: filled($data['harga'] ?? null) ? (float) $data['harga'] : null,
                        catatan: $data['catatan'], tanggal: $data['tanggal']);
                } catch (StokKurang|\InvalidArgumentException $e) {
                    Notification::make()->danger()->title('Tidak bisa disimpan')->body($e->getMessage())->send();
                    $action->halt();
                }
                $sisa = (float) $record->levels()->where('warehouse_id', $data['warehouse_id'])->value('qty');
                $sisa < 0
                    ? Notification::make()->warning()->title('Stok '.$record->name.' sekarang minus ('.Item::angka($sisa).' '.$record->unit.')')
                        ->body('Hanya Superadmin yang bisa membuat stok minus. Betulkan lewat opname atau penyesuaian.')->persistent()->send()
                    : Notification::make()->success()->title('Stok '.$record->name.' disesuaikan')->send();
            });
    }

    public static function aksiTransfer(): Action
    {
        return Action::make('transfer')->label('Pindah gudang')->icon(Heroicon::OutlinedArrowsRightLeft)
            ->visible(fn () => static::bolehUbah() && Warehouse::query()->where('is_active', true)->count() > 1)
            ->schema(fn (Item $record) => [
                Select::make('dari')->label('Dari gudang')->options(Warehouse::query()->where('is_active', true)->pluck('name', 'id'))->required()->native(false),
                Select::make('ke')->label('Ke gudang')->options(Warehouse::query()->where('is_active', true)->pluck('name', 'id'))->required()->native(false)->different('dari'),
                TextInput::make('jumlah')->label('Jumlah')->numeric()->required()->gt(0)->suffix($record->unit),
                TextInput::make('catatan')->label('Catatan')->maxLength(255),
            ])
            ->action(function (Item $record, array $data, Action $action) {
                try {
                    Stok::transfer($record, (int) $data['dari'], (int) $data['ke'], (float) $data['jumlah'], $data['catatan'] ?? null);
                } catch (StokKurang|\InvalidArgumentException $e) {
                    Notification::make()->danger()->title('Tidak bisa disimpan')->body($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Stok dipindahkan')->send();
            });
    }

    public static function getRelations(): array
    {
        return [LevelsRelationManager::class, MovementsRelationManager::class, RelationManagers\PurchaseItemsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItems::route('/'),
            'create' => CreateItem::route('/create'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }
}
