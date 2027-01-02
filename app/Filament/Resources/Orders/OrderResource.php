<?php

namespace App\Filament\Resources\Orders;

use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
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

class OrderResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pesanan';

    protected static ?string $model = Order::class;

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'recipient_name', 'recipient_phone'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Pelanggan' => $record->recipient_name, 'Total' => 'Rp '.number_format((int) $record->total, 0, ',', '.'), 'Status' => $record->status];
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;
    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'Pesanan';

    protected static ?string $recordTitleAttribute = 'number';

    protected static int $kolomForm = 1;

    public static function getNavigationBadge(): ?string
    {
        return \App\Filament\Support\Lencana::pesanan();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pesanan baru dari situs menunggu konfirmasi';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Pesanan')->columns(3)->schema([
                TextInput::make('number')->label('Nomor')->required()->unique(ignoreRecord: true)
                    ->default(fn () => 'AT-'.now()->format('ymd').'-'.Str::upper(Str::random(4))),
                Select::make('customer_id')->label('Pelanggan')->relationship('customer', 'name')->searchable()->preload()
                    ->createOptionForm([TextInput::make('name')->label('Nama')->required(), \App\Filament\Forms\Components\Telepon::make('phone')->label('No. WA')->required()]),
                Select::make('channel')->label('Kanal')->options(Order::KANAL)->default('web')->required(),
                Select::make('warehouse_id')->label('Dikirim dari gudang')->relationship('warehouse', 'name', fn ($query) => $query->where('is_active', true))
                    ->default(fn () => \App\Models\Warehouse::query()->where('is_active', true)->value('id'))
                    ->disabled(fn (?Order $record) => filled($record?->stock_snapshot))->dehydrated()
                    ->helperText(fn (?Order $record) => filled($record?->stock_snapshot) ? 'Terkunci karena stok pesanan ini sudah dicadangkan atau dikirim.' : null),
                Select::make('status')->options(Order::STATUS)->default('Menunggu bayar')->required()
                    ->helperText('Pesanan dari situs masuk sebagai "Menunggu konfirmasi". Isi ongkir, kirim rincian ke WhatsApp, lalu ubah ke "Menunggu bayar".'),
                Select::make('payment_method')->label('Pembayaran')->options(['transfer' => 'Transfer bank', 'qris' => 'QRIS', 'cash' => 'Tunai', 'gateway' => 'Payment gateway']),
                DatePicker::make('paid_at')->label('Tanggal bayar'),
            ]),
            Section::make('Barang')->schema([
                Repeater::make('items')->label('Barang')->addActionLabel('Tambah barang')->relationship()->schema([
                    Select::make('product_variant_id')->label('Varian')->relationship('variant', 'name', fn ($query) => $query->with('product'))
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->product?->name.' — '.$record->name)->searchable()->preload()->columnSpan(2),
                    TextInput::make('name')->label('Nama di nota')->required()->columnSpan(2),
                    TextInput::make('qty')->label('Jumlah')->numeric()->minValue(1)->default(1)->required(),
                    \App\Filament\Forms\Components\Rupiah::make('price')->label('Harga (Rp)')->numeric()->required(),
                    \App\Filament\Forms\Components\Rupiah::make('total')->label('Total (Rp)')->numeric()->required(),
                    Select::make('batch_id')->label('Batch')->relationship('batch', 'code'),
                ])->columns(8)->defaultItems(1),
            ]),
            Section::make('Biaya dan pengiriman')->columns(3)->schema([
                \App\Filament\Forms\Components\Rupiah::make('subtotal')->label('Subtotal (Rp)')->numeric()->default(0),
                \App\Filament\Forms\Components\Rupiah::make('shipping')->label('Ongkir (Rp)')->numeric()->default(0),
                \App\Filament\Forms\Components\Rupiah::make('discount')->label('Diskon (Rp)')->numeric()->default(0),
                \App\Filament\Forms\Components\Rupiah::make('total')->label('Total (Rp)')->numeric()->default(0)->helperText('Dihitung otomatis saat disimpan: subtotal + ongkir − diskon.'),
                TextInput::make('courier')->label('Kurir'),
                TextInput::make('shipping_service')->label('Layanan kurir')->placeholder('mis. REG'),
                TextInput::make('tracking_number')->label('No. resi'),
                TextInput::make('destination_label')->label('Tujuan (RajaOngkir)')->columnSpan(2)->disabled()->dehydrated(false)
                    ->helperText(fn ($record) => $record?->weight_gram ? 'Berat dihitung '.number_format($record->weight_gram, 0, ',', '.').' g'.($record->shipping_etd ? ' · estimasi '.$record->shipping_etd.' hari' : '') : null)
                    ->visible(fn ($record) => filled($record?->destination_label)),
                TextInput::make('recipient_name')->label('Nama penerima'),
                \App\Filament\Forms\Components\Telepon::make('recipient_phone')->label('WhatsApp penerima')->helperText('Format 62…'),
                TextInput::make('city')->label('Kota/kabupaten'),
                Textarea::make('shipping_address')->label('Alamat kirim')->rows(2)->columnSpanFull(),
                TextInput::make('postal_code')->label('Kode pos'),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada pesanan')->emptyStateDescription('Pesanan dari website dan yang dicatat admin muncul di sini. Bagikan katalog ke pelanggan lewat WhatsApp untuk mulai menerima pesanan.')->emptyStateIcon(Heroicon::OutlinedShoppingCart)
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->sortable(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable()->description(fn (Order $r) => $r->city),
                TextColumn::make('channel')->label('Kanal')->formatStateUsing(fn ($state) => Order::KANAL[$state] ?? $state),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state) => $state === null ? '-' : 'Rp '.number_format((int) $state, 0, ',', '.'))->sortable(),
                TextColumn::make('created_at')->label('Tanggal')->dateTime('j M Y H:i')->sortable(),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state): string => \App\Filament\Support\Warna::status($state)),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')->options(Order::STATUS),
                SelectFilter::make('channel')->label('Kanal')->options(Order::KANAL),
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
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
            'index' => ListOrders::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
