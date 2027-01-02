<?php

namespace App\Filament\Resources\Purchases;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Purchases\Pages\CreatePurchase;
use App\Filament\Resources\Purchases\Pages\EditPurchase;
use App\Filament\Resources\Purchases\Pages\ListPurchases;
use App\Filament\Resources\Purchases\RelationManagers\PaymentsRelationManager;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\Stok;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PurchaseResource extends Resource
{
    protected static ?string $navigationLabel = 'Nota pembelian';

    use Berizin;

    protected static string $izin = 'pembelian';

    protected static ?string $model = Purchase::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;
    protected static ?string $cluster = \App\Filament\Clusters\Pembelian::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'pembelian';

    protected static ?string $pluralModelLabel = 'Pembelian';

    protected static ?string $recordTitleAttribute = 'number';

    /** Staf gudang (stok.ubah) boleh membuka daftar untuk menerima barang, tanpa melihat harga. */
    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->can('pembelian.lihat') || $u?->can('stok.ubah'));
    }

    public static function canEdit(Model $record): bool
    {
        return (bool) auth()->user()?->can('pembelian.lihat');
    }

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && $record->bisaDiubah() && ! $record->payments()->exists();
    }

    public static function bolehTerima(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->can('pembelian.ubah') || $u?->can('stok.ubah'));
    }

    /** Menu Pembelian tidak ikut menyala saat membuka tab Hutang (punya menu sendiri). */
    public static function getNavigationItems(): array
    {
        return array_map(fn ($item) => $item->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.*') && request()->query('tab') !== 'hutang'),
            parent::getNavigationItems());
    }

    public static function getNavigationBadge(): ?string
    {
        if (! Stok::bolehLihatHarga()) {
            return null;
        }
        $n = Purchase::query()->where('is_cancelled', false)->where('payment_status', '!=', 'Lunas')
            ->whereNotNull('due_on')->whereDate('due_on', '<=', today()->addDays(7))->count();

        return $n ?: null;
    }

    public static function getNavigationBadgeColor(): ?string { return 'danger'; }

    public static function getNavigationBadgeTooltip(): ?string { return 'Hutang jatuh tempo dalam 7 hari'; }

    private static function rupiah(int|float|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }

    /** Pilihan satuan untuk barang: satuan dasar + satuan beli. */
    private static function satuan(?int $itemId): array
    {
        $item = $itemId ? Item::query()->with('units')->find($itemId) : null;
        if (! $item) {
            return [];
        }
        $out = [$item->unit => $item->unit.' (satuan dasar)'];
        foreach ($item->units as $u) {
            $out[$u->name] = $u->name.' = '.Item::angka($u->factor).' '.$item->unit;
        }

        return $out;
    }

    private static function faktor(?int $itemId, ?string $nama): float
    {
        $item = $itemId ? Item::query()->with('units')->find($itemId) : null;
        if (! $item || ! $nama || $nama === $item->unit) {
            return 1;
        }

        return (float) ($item->units->firstWhere('name', $nama)?->factor ?? 1);
    }

    private static function subtotalForm(Get $get, string $awal = ''): float
    {
        return collect($get($awal.'items') ?? [])->sum(fn ($b) => (float) ($b['qty'] ?? 0) * \App\Support\Rupiah::angka($b['price'] ?? 0));
    }

    public static function form(Schema $schema): Schema
    {
        $kunci = fn (?Purchase $record) => $record && ! $record->bisaDiubah();

        return $schema->columns(1)->components([
            \Filament\Schemas\Components\Tabs::make('pembelian')->persistTabInQueryString()->columnSpan(['default' => 'full', 'xl' => 'full'])->tabs([
                \Filament\Schemas\Components\Tabs\Tab::make('Nota & barang')->icon('heroicon-o-document-text')->schema([
                    Section::make('Nota')->columns(3)->disabled($kunci)
                        ->description(fn (?Purchase $record) => $record && ! $record->bisaDiubah()
                            ? ($record->is_cancelled ? 'Nota ini dibatalkan.' : 'Barang sudah diterima, jadi isi dan biaya nota terkunci agar harga pokok tidak berubah.')
                            : null)
                        ->schema([
                            Select::make('supplier_id')->label('Pemasok')->required()->searchable()->preload()->live()
                                ->relationship('supplier', 'name', fn ($query) => $query->where('is_active', true))
                                ->createOptionModalHeading('Pemasok baru')->createOptionForm([
                                    TextInput::make('name')->label('Nama pemasok')->required(),
                                    \App\Filament\Forms\Components\Telepon::make('phone')->label('WhatsApp / telepon'),
                                    TextInput::make('city')->label('Kota'),
                                    TextInput::make('payment_terms_days')->label('Termin bayar (hari)')->numeric()->default(0),
                                ])
                                ->afterStateUpdated(fn ($state, Get $get, Set $set) => static::aturJatuhTempo($state, $get('purchased_on'), $set)),
                            DatePicker::make('purchased_on')->label('Tanggal nota')->default(today())->required()->native(false)->maxDate(today())->live()
                                ->afterStateUpdated(fn ($state, Get $get, Set $set) => static::aturJatuhTempo($get('supplier_id'), $state, $set)),
                            Select::make('warehouse_id')->label('Masuk ke gudang')->required()->native(false)
                                ->options(fn () => Warehouse::query()->where('is_active', true)->pluck('name', 'id'))
                                ->default(fn () => Warehouse::query()->where('is_active', true)->value('id')),
                            TextInput::make('supplier_invoice')->label('Nomor nota pemasok')->maxLength(60),
                            DatePicker::make('due_on')->label('Jatuh tempo')->native(false)
                                ->helperText('Terisi otomatis dari termin pemasok. Kosong = tunai.'),
                        ]),
                    Section::make('Barang')->disabled($kunci)->schema([
                        Repeater::make('items')->relationship()->hiddenLabel()->orderColumn('sort')->columns(12)->minItems(1)
                            ->addActionLabel('Tambah barang')->reorderable(false)->live()
                            ->schema([
                                Select::make('item_id')->label('Barang')->required()->searchable()->columnSpan(6)->live()
                                    ->options(fn () => Item::query()->aktif()->whereIn('procurement', ['Beli', 'Beli & produksi'])->orderBy('code')->get()
                                        ->mapWithKeys(fn (Item $i) => [$i->id => $i->code.' · '.$i->name]))
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        $item = $state ? Item::query()->with('units')->find($state) : null;
                                        $satuan = $item?->units->first();
                                        $set('unit_name', $satuan?->name ?? $item?->unit);
                                        $set('unit_factor', (float) ($satuan?->factor ?? 1));
                                    }),
                                Select::make('unit_name')->label('Satuan beli')->required()->native(false)->columnSpan(3)->live()
                                    ->options(fn (Get $get) => static::satuan($get('item_id')))
                                    ->afterStateUpdated(fn ($state, Get $get, Set $set) => $set('unit_factor', static::faktor($get('item_id'), $state))),
                                Hidden::make('unit_factor')->default(1),
                                TextInput::make('qty')->label('Jumlah')->numeric()->required()->gt(0)->columnSpan(3)->live(onBlur: true),
                                \App\Filament\Forms\Components\Rupiah::make('price')->desimal()->label('Harga per satuan (Rp)')->numeric()->required()->minValue(0)->columnSpan(3)->live(onBlur: true),
                                Placeholder::make('jumlah_baris')->label('Nilai baris')->columnSpan(3)
                                    ->content(fn (Get $get) => static::rupiah((float) $get('qty') * (float) $get('price'))),
                                Hidden::make('received_qty')->dehydrated(false),
                                Placeholder::make('diterima')->label('Sudah diterima')->columnSpan(6)
                                    ->visibleOn('edit')
                                    ->content(fn (Get $get) => Item::angka((float) $get('received_qty')).' dari '.Item::angka((float) $get('qty')).' '.$get('unit_name')),
                            ]),
                    ]),
                    Section::make('Biaya dan total')->columns(4)->disabled($kunci)
                        ->description('Ongkir, biaya lain, dan diskon dibagi ke tiap barang sesuai nilainya dan masuk harga pokok. PPN dicatat terpisah, tidak masuk harga pokok.')
                        ->schema([
                            \App\Filament\Forms\Components\Rupiah::make('shipping')->label('Ongkir (Rp)')->numeric()->minValue(0)->default(0)->live(onBlur: true),
                            \App\Filament\Forms\Components\Rupiah::make('other_cost')->label('Biaya lain (Rp)')->numeric()->minValue(0)->default(0)->live(onBlur: true),
                            \App\Filament\Forms\Components\Rupiah::make('discount')->label('Diskon (Rp)')->numeric()->minValue(0)->default(0)->live(onBlur: true),
                            \App\Filament\Forms\Components\Rupiah::make('tax')->label('PPN (Rp)')->numeric()->minValue(0)->default(0)->live(onBlur: true),
                            Placeholder::make('subtotal_tampil')->label('Subtotal barang')
                                ->content(fn (Get $get) => static::rupiah(static::subtotalForm($get))),
                            Placeholder::make('total_tampil')->label('Total nota')
                                ->content(fn (Get $get) => static::rupiah(max(0, static::subtotalForm($get) + (float) $get('shipping') + (float) $get('other_cost') - (float) $get('discount') + (float) $get('tax')))),
                            Placeholder::make('status_tampil')->label('Status')->visibleOn('edit')->columnSpan(2)
                                ->content(fn (?Purchase $record) => $record ? $record->receive_status.' · '.$record->payment_status
                                    .($record->paid ? ' · dibayar '.static::rupiah($record->paid).', sisa '.static::rupiah($record->sisaBayar()) : '') : '-'),
                        ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Lampiran & catatan')->icon('heroicon-o-paper-clip')->schema([
                    Section::make('Lampiran dan catatan')->columns(2)->schema([
                        FileUpload::make('invoice_file')->label('Foto nota')->image()->disk('local')->directory('nota-pembelian')->visibility('private')
                            ->maxSize(5120)->imageResizeMode('contain')->imageResizeTargetWidth('1600')->imageResizeUpscale(false)->openable()->downloadable(),
                        Textarea::make('notes')->label('Catatan')->rows(4),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function aturJatuhTempo($supplierId, $tanggal, Set $set): void
    {
        $termin = (int) Supplier::query()->whereKey($supplierId)->value('payment_terms_days');
        $set('due_on', $termin > 0 && $tanggal ? Carbon::parse($tanggal)->addDays($termin)->toDateString() : null);
    }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['supplier:id,name', 'warehouse:id,name']))
            ->defaultSort('id', 'desc')
            ->recordUrl(fn (Purchase $r) => static::canEdit($r) ? static::getUrl('edit', ['record' => $r]) : null)
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->weight('bold')
                    ->description(fn (Purchase $r) => $r->supplier_invoice ? 'Nota '.$r->supplier_invoice : null),
                TextColumn::make('purchased_on')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('supplier.name')->label('Pemasok')->searchable()->wrap(),
                TextColumn::make('total')->label('Total')->alignEnd()->visible($harga)->sortable()
                    ->formatStateUsing(fn ($state) => static::rupiah($state)),
                TextColumn::make('receive_status')->label('Barang')->badge()
                    ->state(fn (Purchase $r) => $r->is_cancelled ? 'Dibatalkan' : $r->receive_status)
                    ->color(fn (string $state) => match ($state) { 'Diterima' => 'success', 'Sebagian' => 'warning', 'Dibatalkan' => 'gray', default => 'danger' }),
                TextColumn::make('payment_status')->label('Bayar')->badge()->visible($harga)
                    ->color(fn (string $state) => match ($state) { 'Lunas' => 'success', 'Sebagian' => 'warning', default => 'danger' }),
                TextColumn::make('due_on')->label('Jatuh tempo')->date('d M Y')->sortable()->visible($harga)
                    ->color(fn (Purchase $r) => $r->payment_status !== 'Lunas' && $r->due_on && $r->due_on->lte(today()->addDays(7)) ? 'danger' : null)
                    ->description(fn (Purchase $r) => $r->payment_status !== 'Lunas' && $r->sisaBayar() > 0 ? 'sisa '.static::rupiah($r->sisaBayar()) : null),
            ])
            ->filters([
                SelectFilter::make('supplier_id')->label('Pemasok')->relationship('supplier', 'name')->searchable()->preload(),
                SelectFilter::make('warehouse_id')->label('Gudang')->options(fn () => Warehouse::query()->pluck('name', 'id')),
            ])
            ->recordActions([
                ActionGroup::make([
                    static::aksiTerima(),
                    static::aksiBayar(),
                    EditAction::make()->label(fn (Purchase $r) => $r->bisaDiubah() ? 'Ubah' : 'Lihat'),
                ]),
            ]);
    }

    public static function aksiTerima(): Action
    {
        return Action::make('terima')->label('Terima barang')->icon(Heroicon::OutlinedInboxArrowDown)->color('success')
            ->visible(fn (Purchase $record) => static::bolehTerima() && ! $record->is_cancelled && $record->receive_status !== 'Diterima')
            ->modalHeading(fn (Purchase $record) => 'Terima barang '.$record->number)
            ->modalDescription('Isi jumlah yang benar-benar datang. Bila baru datang sebagian, sisanya bisa diterima nanti.')
            ->schema(fn (Purchase $record) => [
                DatePicker::make('tanggal')->label('Tanggal terima')->default(today())->required()->native(false)->maxDate(today()),
                ...$record->items()->with('item')->get()->filter(fn ($b) => $b->sisa() > 0)->map(fn ($b) => TextInput::make('q_'.$b->id)
                    ->label($b->item->name)->numeric()->minValue(0)->maxValue($b->sisa())->default($b->sisa())->suffix($b->unit_name)
                    ->helperText('Sisa belum diterima: '.Item::angka($b->sisa()).' '.$b->unit_name
                        .((float) $b->unit_factor != 1.0 ? ' (1 '.$b->unit_name.' = '.Item::angka($b->unit_factor).' '.$b->item->unit.')' : '')))->values()->all(),
            ])
            ->action(function (Purchase $record, array $data, Action $action) {
                $jumlah = [];
                foreach ($data as $k => $v) {
                    if (str_starts_with($k, 'q_')) {
                        $jumlah[(int) substr($k, 2)] = (float) $v;
                    }
                }
                try {
                    $n = $record->terima($jumlah, $data['tanggal']);
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title('Barang belum diterima')->body($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title($n ? "{$n} barang masuk stok" : 'Tidak ada barang yang diterima')->send();
            });
    }

    public static function aksiBayar(): Action
    {
        return Action::make('bayar')->label('Catat pembayaran')->icon(Heroicon::OutlinedBanknotes)
            ->visible(fn (Purchase $record) => static::bolehUbah() && ! $record->is_cancelled && $record->sisaBayar() > 0)
            ->modalHeading(fn (Purchase $record) => 'Pembayaran '.$record->number)
            ->modalDescription(fn (Purchase $record) => 'Total '.static::rupiah($record->total).', sudah dibayar '.static::rupiah($record->paid).'.')
            ->schema(fn (Purchase $record) => [
                DatePicker::make('paid_on')->label('Tanggal bayar')->default(today())->required()->native(false)->maxDate(today()),
                \App\Filament\Forms\Components\Rupiah::make('amount')->label('Jumlah (Rp)')->numeric()->required()->gt(0)->maxValue($record->sisaBayar())->default($record->sisaBayar()),
                Select::make('method')->label('Cara bayar')->options(Purchase::CARA_BAYAR)->default('Transfer')->required()->native(false)->live()
                    ->afterStateUpdated(fn ($state, \Filament\Schemas\Components\Utilities\Set $set) => $set('cash_account_id', $state === 'Tunai' ? \App\Support\Pembukuan::akunTunai() : \App\Support\Pembukuan::akunTransfer())),
                Select::make('cash_account_id')->label('Dibayar dari')->required()->native(false)
                    ->options(fn () => \App\Models\Account::query()->kas()->pluck('name', 'id'))
                    ->default(fn () => \App\Support\Pembukuan::akunTransfer())
                    ->helperText('Kas atau rekening yang dipakai membayar. Tercatat otomatis di Keuangan.'),
                FileUpload::make('proof_file')->label('Bukti bayar')->image()->disk('local')->directory('bukti-bayar-pembelian')->visibility('private')->maxSize(5120),
                TextInput::make('note')->label('Catatan')->maxLength(255),
            ])
            ->action(function (Purchase $record, array $data) {
                $record->payments()->create($data);
                $record->refresh();
                Notification::make()->success()->title('Pembayaran dicatat · '.$record->payment_status)->send();
            });
    }

    public static function getRelations(): array
    {
        return [PaymentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchases::route('/'),
            'create' => CreatePurchase::route('/create'),
            'edit' => EditPurchase::route('/{record}/edit'),
        ];
    }
}
