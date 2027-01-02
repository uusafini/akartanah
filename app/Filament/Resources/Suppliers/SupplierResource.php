<?php

namespace App\Filament\Resources\Suppliers;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Resources\Suppliers\Pages\EditSupplier;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Models\Supplier;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class SupplierResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pembelian';

    protected static ?string $model = Supplier::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;
    protected static ?string $cluster = \App\Filament\Clusters\Pembelian::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pemasok';

    protected static ?string $pluralModelLabel = 'Pemasok';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && ! $record->items()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Pemasok')->columns(3)->schema([
                TextInput::make('name')->label('Nama usaha / pemasok')->required()->maxLength(255)->columnSpan(2),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                TextInput::make('contact_person')->label('Nama kontak')->maxLength(255),
                \App\Filament\Forms\Components\Telepon::make('phone')->label('WhatsApp / telepon')->placeholder('0812…'),
                TextInput::make('email')->label('Email')->email()->maxLength(255),
                TextInput::make('address')->label('Alamat')->maxLength(255)->columnSpan(2),
                TextInput::make('city')->label('Kota')->maxLength(80),
                TextInput::make('payment_terms_days')->label('Termin bayar')->numeric()->minValue(0)->default(0)->suffix('hari')
                    ->helperText('0 = bayar tunai saat barang datang.'),
                Textarea::make('bank_account')->label('Rekening')->rows(2)->placeholder('BCA 1234567890 a.n. …')->columnSpan(2),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Pemasok')->searchable()->sortable()->weight('bold')->description(fn (Supplier $r) => $r->contact_person),
                TextColumn::make('phone')->label('Kontak')->searchable(),
                TextColumn::make('city')->label('Kota')->searchable()->sortable(),
                TextColumn::make('payment_terms_days')->label('Termin')->formatStateUsing(fn ($state) => $state ? $state.' hari' : 'Tunai'),
                TextColumn::make('items_count')->label('Barang')->counts('items'),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Aktif')->default(true)])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\PurchasesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuppliers::route('/'),
            'create' => CreateSupplier::route('/create'),
            'edit' => EditSupplier::route('/{record}/edit'),
        ];
    }
}
