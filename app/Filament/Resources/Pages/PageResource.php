<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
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

class PageResource extends Resource
{
    use Berizin;

    protected static string $izin = 'website';

    protected static ?string $model = Page::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    protected static ?string $cluster = \App\Filament\Clusters\Konten::class;


    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'halaman';

    protected static ?string $pluralModelLabel = 'Halaman statis';

    protected static ?string $recordTitleAttribute = 'title';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Halaman')->columns(2)->schema([
                TextInput::make('title')->label('Judul')->required()
                    ->live(onBlur: true)->afterStateUpdated(fn ($state, $old, $set, $get, string $operation) => \App\Filament\Support\BagianSeo::ikutiJudul($get, $set, $state, $old, $operation)),
                TextInput::make('slug')->label('Alamat halaman')->required()->unique(ignoreRecord: true),
                TextInput::make('eyebrow')->label('Label kecil di atas judul'),
                Select::make('status')->options(['Terbit' => 'Terbit', 'Draf' => 'Draf'])->default('Draf')
                    ->live()->afterStateUpdated(fn ($state, $set, $get) => \App\Filament\Support\BagianSeo::ikutiStatus($get, $set, $state)),
                Textarea::make('intro')->label('Pembuka')->rows(3)->columnSpanFull()
                    ->live(onBlur: true)->afterStateUpdated(fn ($state, $old, $set, $get) => \App\Filament\Support\BagianSeo::ikutiIsi($get, $set, ['intro'], 'intro', $old)),
                TagsInput::make('summary')->label('Ringkasan poin')->columnSpanFull(),
                Toggle::make('show_in_footer')->label('Tampilkan di footer'),
                Toggle::make('is_legal')->label('Halaman hukum')->helperText('Sebaiknya ditinjau konsultan hukum sebelum diterbitkan.'),
            ]),
            Section::make('SEO & terbit')->columns(2)->collapsible()->schema(\App\Filament\Support\BagianSeo::kolom('halaman', ['intro'])),
            Section::make('Bagian isi')->schema([
                Repeater::make('sections')->label('Bagian')->addActionLabel('Tambah bagian')->schema([
                    TextInput::make('h')->label('Judul bagian'),
                    Repeater::make('p')->label('Paragraf')->simple(Textarea::make('p')->rows(3))->defaultItems(1),
                    TagsInput::make('list')->label('Daftar poin'),
                ])->collapsible()->itemLabel(fn (array $state): ?string => $state['h'] ?? null),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'atas' => $record->eyebrow ?: ($record->is_legal ? 'Halaman hukum' : 'Halaman'),
            'judul' => $record->title,
            'sub' => '/'.$record->slug,
            'kutipan' => \Illuminate\Support\Str::limit(strip_tags((string) ($record->summary ?: $record->intro)), 120) ?: null,
            'lencana' => [[$record->status ?: 'Draf', \App\Filament\Support\Warna::status($record->status)], $record->show_in_footer ? ['Di footer', 'gray'] : null],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('title')->label('Halaman')->searchable(),
                TextColumn::make('slug')->label('Alamat'),
                IconColumn::make('show_in_footer')->label('Footer')->boolean(),
                IconColumn::make('is_legal')->label('Hukum')->boolean(),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state): string => \App\Filament\Support\Warna::status($state)),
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
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
            'view' => \App\Filament\Resources\Pages\Pages\ViewPage::route('/{record}'),
            'index' => ListPages::route('/'),
        ];
    }
}
