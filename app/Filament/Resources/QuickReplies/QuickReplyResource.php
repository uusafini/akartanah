<?php

namespace App\Filament\Resources\QuickReplies;

use App\Filament\Resources\QuickReplies\Pages\CreateQuickReply;
use App\Filament\Resources\QuickReplies\Pages\EditQuickReply;
use App\Filament\Resources\QuickReplies\Pages\ListQuickReplies;
use App\Models\QuickReply;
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

class QuickReplyResource extends Resource
{
    use Berizin;

    protected static string $izin = 'chat';

    protected static ?string $model = QuickReply::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;
    protected static ?string $cluster = \App\Filament\Clusters\ChatAi::class;


    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'balasan cepat';

    protected static ?string $pluralModelLabel = 'Balasan cepat';

    protected static ?string $recordTitleAttribute = 'title';

    protected static int $kolomForm = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            TextInput::make('title')->label('Judul')->required(),
            TextInput::make('sort')->label('Urutan')->numeric()->default(0),
            Textarea::make('body')->label('Isi pesan')->rows(5)->required()->helperText('Pakai {nama} dan {kode} agar terisi otomatis.')->columnSpanFull(),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'judul' => $record->title,
            'kutipan' => \Illuminate\Support\Str::limit(strip_tags((string) $record->body), 140) ?: null,
            'meta' => ['Urutan '.$record->sort],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('title')->label('Judul')->searchable(),
                TextColumn::make('body')->label('Isi')->limit(80),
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
            'create' => CreateQuickReply::route('/create'),
            'edit' => EditQuickReply::route('/{record}/edit'),
            'view' => \App\Filament\Resources\QuickReplies\Pages\ViewQuickReply::route('/{record}'),
            'index' => ListQuickReplies::route('/'),
        ];
    }
}
