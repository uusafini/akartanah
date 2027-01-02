<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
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

class CustomerResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pelanggan';

    protected static ?string $model = Customer::class;

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'city'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return array_filter(['WhatsApp' => $record->phone, 'Kota' => $record->city]);
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;
    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Pelanggan')->columns(2)->schema([
                TextInput::make('name')->label('Nama')->required(),
                \App\Filament\Forms\Components\Telepon::make('phone')->label('No. WhatsApp')->required()->unique(ignoreRecord: true)->helperText('Kunci unik pelanggan, format 62812…'),
                TextInput::make('email')->label('Email')->email(),
                TextInput::make('city')->label('Kota'),
                Select::make('type')->label('Jenis')->options(['Pelanggan' => 'Pelanggan', 'Reseller' => 'Reseller', 'Mitra' => 'Mitra'])->default('Pelanggan'),
                TextInput::make('postal_code')->label('Kode pos'),
                Textarea::make('address')->label('Alamat lengkap')->rows(2)->columnSpanFull(),
                Toggle::make('marketing_consent')->label('Setuju menerima promo lewat WhatsApp/email'),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'avatar' => \App\Filament\Support\AvatarInisial::svg($record->name),
            'judul' => $record->name,
            'sub' => collect([$record->city, $record->phone])->filter()->implode(' · ') ?: null,
            'angka' => $record->orders_sum_total ? 'Rp '.number_format((int) $record->orders_sum_total, 0, ',', '.') : null,
            'lencana' => [$record->type ? [$record->type, 'gray'] : null],
            'meta' => [
                ((int) $record->orders_count).' pesanan',
                $record->orders_max_created_at ? 'Terakhir '.\Illuminate\Support\Carbon::parse($record->orders_max_created_at)->translatedFormat('j M Y') : 'Belum pernah pesan',
            ],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada pelanggan')->emptyStateDescription('Pelanggan tercatat otomatis saat memesan dari website.')->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->columns([
                TextColumn::make('name')->label('Pelanggan')->searchable()->sortable(),
                TextColumn::make('phone')->label('WhatsApp')->searchable(),
                TextColumn::make('city')->label('Kota')->sortable(),
                TextColumn::make('type')->label('Jenis'),
                TextColumn::make('orders_count')->label('Pesanan')->counts('orders')->alignEnd()->sortable(),
                TextColumn::make('orders_sum_total')->label('Total belanja')->sum('orders', 'total')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state) => $state ? 'Rp '.number_format((int) $state, 0, ',', '.') : '-'),
                TextColumn::make('orders_max_created_at')->label('Terakhir pesan')->max('orders', 'created_at')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? \Illuminate\Support\Carbon::parse($state)->translatedFormat('j M Y') : '-')->toggleable(),
            ])
            ->filters([
                TrashedFilter::make(),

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
            'create' => CreateCustomer::route('/create'),
            'edit' => EditCustomer::route('/{record}/edit'),
            'index' => ListCustomers::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
