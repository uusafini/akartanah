<?php

namespace App\Filament\Resources\Warehouses;

use App\Filament\Resources\Warehouses\Pages\CreateWarehouse;
use App\Filament\Resources\Warehouses\Pages\EditWarehouse;
use App\Filament\Resources\Warehouses\Pages\ListWarehouses;
use App\Models\Warehouse;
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

class WarehouseResource extends Resource
{
    use Berizin;

    protected static string $izin = 'stok';

    protected static ?string $model = Warehouse::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;
    protected static ?string $cluster = \App\Filament\Clusters\Gudang::class;


    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'lokasi';

    protected static ?string $pluralModelLabel = 'Lokasi';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true),
            \Filament\Forms\Components\Select::make('branch_id')->label('Cabang')->options(fn () => \App\Models\Branch::pilihan())->required()->native(false)
                ->helperText('Transaksi dari lokasi ini (stok, pesanan, pembelian, produksi) masuk laba rugi cabang ini.'),
            TextInput::make('name')->label('Nama')->required(),
            Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
            Toggle::make('is_active')->label('Aktif')->default(true),
            \Filament\Schemas\Components\Section::make('Pembibitan')->columnSpanFull()->columns(3)->visible(\App\Support\Stok::bolehLihatHarga())
                ->description('Dipakai menghitung HPP bibit secara otomatis. Kosongkan bila lokasi ini tidak dipakai untuk pembibitan.')
                ->schema([
                    \App\Filament\Forms\Components\Rupiah::make('nursery_overhead_monthly')->label('Biaya overhead per bulan')->numeric()->minValue(0)->default(0)->prefix('Rp')->live(onBlur: true)
                        ->helperText('Air, listrik, sewa area, penyusutan naungan/rak/paranet.'),
                    TextInput::make('nursery_capacity')->label('Kapasitas bibit')->numeric()->integer()->minValue(0)->default(0)->suffix('bibit')->live(onBlur: true)
                        ->helperText('Jumlah bibit yang muat di area ini.'),
                    \App\Filament\Forms\Components\Rupiah::make('labor_rate_hour')->label('Upah tenaga per jam')->numeric()->integer()->minValue(0)->default(0)->prefix('Rp'),
                    \Filament\Forms\Components\Placeholder::make('tarif')->label('Tarif overhead')->columnSpanFull()
                        ->content(fn (\Filament\Schemas\Components\Utilities\Get $get) => (int) $get('nursery_capacity') > 0
                            ? 'Rp '.number_format((int) $get('nursery_overhead_monthly') / 30 / (int) $get('nursery_capacity'), 2, ',', '.').' per bibit per hari'
                            : 'Isi biaya dan kapasitas untuk menghitung tarif.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode'),
                TextColumn::make('name')->label('Gudang')->searchable(),
                TextColumn::make('address')->label('Alamat')->toggleable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([

            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateWarehouse::route('/create'),
            'edit' => EditWarehouse::route('/{record}/edit'),
            'index' => ListWarehouses::route('/'),
        ];
    }
}
