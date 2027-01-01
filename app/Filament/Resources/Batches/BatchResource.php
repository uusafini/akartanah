<?php

namespace App\Filament\Resources\Batches;

use App\Filament\Resources\Batches\Pages\CreateBatch;
use App\Filament\Resources\Batches\Pages\EditBatch;
use App\Filament\Resources\Batches\Pages\ListBatches;
use App\Models\Batch;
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

class BatchResource extends Resource
{
    use Berizin;

    protected static string $izin = 'batch';

    protected static ?string $model = Batch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|UnitEnum|null $navigationGroup = 'Gudang & mutu';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'batch';

    protected static ?string $pluralModelLabel = 'Batch & Kartu Mutu';

    protected static ?string $recordTitleAttribute = 'code';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Batch')->columns(3)->schema([
                TextInput::make('code')->label('Kode batch')->required()->unique(ignoreRecord: true)->placeholder('GL-CP-2611-08'),
                Select::make('product_id')->label('Produk')->relationship('product', 'name')->searchable()->preload(),
                TextInput::make('size')->label('Ukuran / kemasan'),
                DatePicker::make('produced_at')->label('Tanggal produksi'),
                TextInput::make('origin')->label('Asal bahan')->columnSpan(2),
            ]),
            Section::make('Hasil uji')->columns(3)->schema([
                TextInput::make('ph')->label('pH')->numeric()->step(0.01),
                TextInput::make('ec')->label('EC (mS/cm)')->numeric()->step(0.01),
                TextInput::make('moisture')->label('Kadar air (%)')->numeric()->step(0.1),
                Select::make('status')->options(['Menunggu uji' => 'Menunggu uji', 'Lolos' => 'Lolos', 'Ditahan' => 'Ditahan'])->default('Menunggu uji')->required(),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpan(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable(),
                TextColumn::make('product.name')->label('Produk')->searchable()->wrap(),
                TextColumn::make('ph')->label('pH'),
                TextColumn::make('ec')->label('EC'),
                TextColumn::make('moisture')->label('Kadar air'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state): string => match ($state) {
                    'Terbit', 'Aktif', 'Tampil', 'Lolos', 'Selesai', 'Dibayar' => 'success',
                    'Perlu ditinjau', 'Uji pasar', 'Menunggu uji', 'Menunggu bayar', 'Dikemas' => 'warning',
                    'Dikirim' => 'info',
                    'Dibatalkan', 'Ditahan' => 'danger',
                    default => 'gray',
                }),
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
            'create' => CreateBatch::route('/create'),
            'edit' => EditBatch::route('/{record}/edit'),
            'index' => ListBatches::route('/'),
        ];
    }
}
