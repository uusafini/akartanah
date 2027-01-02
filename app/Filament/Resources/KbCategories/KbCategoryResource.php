<?php

namespace App\Filament\Resources\KbCategories;

use App\Filament\Resources\KbCategories\Pages\CreateKbCategory;
use App\Filament\Resources\KbCategories\Pages\EditKbCategory;
use App\Filament\Resources\KbCategories\Pages\ListKbCategories;
use App\Models\KbCategory;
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

class KbCategoryResource extends Resource
{
    use Berizin;

    protected static string $izin = 'chat';

    protected static ?string $model = KbCategory::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;
    protected static ?string $cluster = \App\Filament\Clusters\ChatAi::class;


    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'kategori pengetahuan';

    protected static ?string $pluralModelLabel = 'Kategori pengetahuan';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('slug')->label('Kode')->required()->unique(ignoreRecord: true),
            TextInput::make('description')->label('Keterangan untuk AI')->columnSpanFull(),
            TextInput::make('sort')->label('Urutan')->numeric()->default(0),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'atas' => 'Urutan '.$record->sort,
            'judul' => $record->name,
            'sub' => \Illuminate\Support\Str::limit((string) $record->description, 110) ?: null,
            'meta' => [$record->items()->count().' item'],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('sort')->label('Urutan')->sortable(),
                TextColumn::make('name')->label('Kategori')->searchable(),
                TextColumn::make('description')->label('Keterangan')->toggleable(),
                TextColumn::make('items_count')->label('Item')->counts('items'),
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
            'create' => CreateKbCategory::route('/create'),
            'edit' => EditKbCategory::route('/{record}/edit'),
            'view' => \App\Filament\Resources\KbCategories\Pages\ViewKbCategory::route('/{record}'),
            'index' => ListKbCategories::route('/'),
        ];
    }
}
