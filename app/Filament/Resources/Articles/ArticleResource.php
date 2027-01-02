<?php

namespace App\Filament\Resources\Articles;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Models\Article;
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

class ArticleResource extends Resource
{
    use Berizin;

    protected static string $izin = 'artikel';

    protected static ?string $model = Article::class;

    public static function getGloballySearchableAttributes(): array
    {
        return ['title'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Status' => $record->status, 'Pilar' => $record->pillar];
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;
    protected static ?string $cluster = \App\Filament\Clusters\Konten::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'artikel';

    protected static ?string $pluralModelLabel = 'Artikel & panduan';

    protected static ?string $recordTitleAttribute = 'title';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'xl' => 3])->components([
            \Filament\Schemas\Components\Tabs::make('artikel')->persistTabInQueryString()->columnSpan(fn (string $operation) => $operation === 'edit' ? ['default' => 'full', 'xl' => 2] : 'full')->tabs([
                \Filament\Schemas\Components\Tabs\Tab::make('Isi')->icon('heroicon-o-document-text')->schema([
                    Section::make('Isi')->columns(2)->schema([
                        TextInput::make('title')->label('Judul')->required()->maxLength(255)->columnSpanFull()
                            ->live(onBlur: true)->afterStateUpdated(fn ($state, $old, $set, $get, string $operation) => \App\Filament\Support\BagianSeo::ikutiJudul($get, $set, $state, $old, $operation)),
                        TextInput::make('slug')->label('Alamat halaman')->required()->unique(ignoreRecord: true),
                        Select::make('pillar')->label('Pilar')->options(fn () => collect(array_keys(config('situs.warna_pilar')))->mapWithKeys(fn ($p) => [$p => $p])->all()),
                        TextInput::make('audience')->label('Untuk siapa'),
                        TextInput::make('author')->label('Penulis')->default('Tim Agronomi AkarTanah'),
                        Textarea::make('excerpt')->label('Ringkasan kartu')->rows(2)->maxLength(400)->columnSpanFull()
                            ->live(onBlur: true)->afterStateUpdated(fn ($state, $old, $set, $get) => \App\Filament\Support\BagianSeo::ikutiIsi($get, $set, ['excerpt', 'summary'], 'excerpt', $old)),
                        Textarea::make('summary')->label('Ringkasan jawaban (paragraf pembuka)')->rows(3)->columnSpanFull()
                            ->live(onBlur: true)->afterStateUpdated(fn ($state, $old, $set, $get) => \App\Filament\Support\BagianSeo::ikutiIsi($get, $set, ['excerpt', 'summary'], 'summary', $old)),
                        TagsInput::make('checklist')->label('Checklist cepat')->columnSpanFull(),
                        Repeater::make('steps')->label('Langkah teknis')->simple(Textarea::make('step')->rows(2))->defaultItems(0)->columnSpanFull(),
                        Textarea::make('note')->label('Catatan penting')->rows(2)->columnSpanFull(),
                        Repeater::make('faq')->label('Tanya jawab')->schema([
                            TextInput::make('q')->label('Pertanyaan')->required(),
                            Textarea::make('a')->label('Jawaban')->rows(2)->required(),
                        ])->defaultItems(0)->collapsible()->columnSpanFull(),
                        Repeater::make('references')->label('Rujukan')->schema([
                            TextInput::make('title')->label('Judul')->required(),
                            TextInput::make('url')->label('Tautan')->url(),
                        ])->columns(2)->defaultItems(0)->columnSpanFull(),
                        TagsInput::make('related_products')->label('Kode produk terkait')->columnSpanFull(),
                        FileUpload::make('image')->label('Gambar')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->disk('public')->directory('media/artikel')->columnSpanFull(),
                    ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Tata letak khusus')->icon('heroicon-o-rectangle-group')->schema([
                    Section::make('Isi HTML (artikel tata letak khusus)')
                        ->description('Artikel dari prototipe yang tata letaknya khusus. Ubah teks di antara tag dengan hati-hati; jangan menghapus tag atau atribut class.')
                        ->visible(fn ($record) => filled($record?->body))->collapsed()->schema([
                            Textarea::make('body')->label('HTML')->rows(24)->extraInputAttributes(['style' => 'font-family:ui-monospace,Menlo,monospace;font-size:12px']),
                        ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('SEO & terbit')->icon('heroicon-o-globe-alt')->schema([
                    Section::make('SEO dan terbit')->columns(2)->schema([
                            Select::make('status')->label('Status')->options(['Draf' => 'Draf', 'Perlu ditinjau' => 'Perlu ditinjau', 'Terbit' => 'Terbit', 'Diarsipkan' => 'Diarsipkan'])->default('Draf')->required()
                                ->disableOptionWhen(fn (string $value): bool => in_array($value, ['Terbit', 'Diarsipkan']) && ! static::bolehTerbit())
                                ->helperText('Tim Konten menyimpan draf atau mengirim untuk ditinjau; Admin dan Superadmin menerbitkan.')
                                ->live()->afterStateUpdated(fn ($state, $set, $get) => \App\Filament\Support\BagianSeo::ikutiStatus($get, $set, $state)),
                        ...\App\Filament\Support\BagianSeo::kolom('panduan', ['excerpt', 'summary']),
                    ]),
                ]),
            ]),
            \Filament\Schemas\Components\Section::make('Ringkasan')->columnSpan(['default' => 'full', 'xl' => 1])->visibleOn('edit')->schema([
                \Filament\Schemas\Components\View::make('filament.pratinjau.artikel'),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'gambar' => \App\Support\Gambar::kecil($record->image, 480),
            'rasio' => '16/9',
            'badge' => [$record->status, \App\Filament\Support\Warna::status($record->status)],
            'atas' => $record->pillar,
            'judul' => $record->title,
            'meta' => [$record->published_at?->translatedFormat('j M Y') ?? 'Belum terbit'],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Belum ada artikel')->emptyStateDescription('Klik "Buat artikel" untuk menulis panduan pertama.')->emptyStateIcon(Heroicon::OutlinedBookOpen)
            ->columns([
                ImageColumn::make('image')->label('')->state(fn ($record) => \App\Support\Gambar::kecil($record->image, 160))->imageHeight(40),
                TextColumn::make('title')->label('Judul')->searchable()->sortable()->wrap()->limit(80),
                TextColumn::make('pillar')->label('Pilar')->toggleable(),
                TextColumn::make('published_at')->label('Terbit')->date('j M Y')->sortable(),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state): string => \App\Filament\Support\Warna::status($state)),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')->options(['Draf' => 'Draf', 'Perlu ditinjau' => 'Perlu ditinjau', 'Terbit' => 'Terbit', 'Diarsipkan' => 'Diarsipkan']),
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
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
            'view' => \App\Filament\Resources\Articles\Pages\ViewArticle::route('/{record}'),
            'index' => ListArticles::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
