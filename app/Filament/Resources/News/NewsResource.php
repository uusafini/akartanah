<?php

namespace App\Filament\Resources\News;

use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Filament\Resources\News\Pages\ListNews;
use App\Models\News;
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

class NewsResource extends Resource
{
    use Berizin;

    protected static string $izin = 'kabar';

    protected static ?string $model = News::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;
    protected static ?string $cluster = \App\Filament\Clusters\Konten::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'kabar';

    protected static ?string $pluralModelLabel = 'Kabar AkarTanah';

    protected static ?string $recordTitleAttribute = 'title';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            \Filament\Schemas\Components\Tabs::make('kabar')->persistTabInQueryString()->columnSpan(['default' => 'full', 'xl' => 'full'])->tabs([
                \Filament\Schemas\Components\Tabs\Tab::make('Isi kabar')->icon('heroicon-o-newspaper')->schema([
                    Section::make('Isi kabar')->columns(2)->schema([
                        TextInput::make('title')->label('Judul')->required()->maxLength(255)->columnSpanFull()
                            ->live(onBlur: true)->afterStateUpdated(fn ($state, $old, $set, $get, string $operation) => \App\Filament\Support\BagianSeo::ikutiJudul($get, $set, $state, $old, $operation)),
                        TextInput::make('slug')->label('Alamat halaman')->required()->unique(ignoreRecord: true),
                        Select::make('category')->label('Kategori')->options(News::KATEGORI)->default('Pengumuman')->required(),
                        DatePicker::make('date')->label('Tanggal terbit')->default(now())->required(),
                        FileUpload::make('image')->label('Gambar 16:9')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->disk('public')->directory('media/kabar'),
                        TextInput::make('image_caption')->label('Keterangan gambar'),
                        Textarea::make('excerpt')->label('Ringkasan')->rows(2)->maxLength(400)->required()->columnSpanFull()
                            ->live(onBlur: true)->afterStateUpdated(fn ($state, $old, $set, $get) => \App\Filament\Support\BagianSeo::ikutiIsi($get, $set, ['excerpt'], 'excerpt', $old)),
                        Repeater::make('body')->label('Paragraf')->simple(Textarea::make('p')->rows(3)->required())->minItems(1)->columnSpanFull(),
                        TagsInput::make('highlights')->label('Poin penting (maks. 5)')->columnSpanFull(),
                        Select::make('cta_target')->label('Tombol di akhir')->options(['whatsapp' => 'Chat WhatsApp', 'catalog' => 'Buka katalog', 'community' => 'Halaman komunitas', 'profile' => 'Profil / standar mutu']),
                        TextInput::make('cta_label')->label('Teks tombol'),
                    ]),
                ]),
                \Filament\Schemas\Components\Tabs\Tab::make('Tampilan & terbit')->icon('heroicon-o-eye')->schema([
                    Section::make('Tampilan dan terbit')->columns(2)->schema([
                        Toggle::make('featured')->label('Tampil di slide halaman depan'),
                        DatePicker::make('featured_until')->label('Di slide sampai'),
                        Toggle::make('pinned')->label('Sematkan di atas halaman Kabar'),
                        DatePicker::make('pinned_until')->label('Sematkan sampai')->helperText('Cocok untuk info sementara seperti jadwal libur.'),
                            Select::make('status')->label('Status')->options(['Draf' => 'Draf', 'Perlu ditinjau' => 'Perlu ditinjau', 'Terbit' => 'Terbit', 'Diarsipkan' => 'Diarsipkan'])->default('Draf')->required()
                                ->disableOptionWhen(fn (string $value): bool => in_array($value, ['Terbit', 'Diarsipkan']) && ! static::bolehTerbit())
                                ->helperText('Tim Konten menyimpan draf atau mengirim untuk ditinjau; Admin dan Superadmin menerbitkan.')
                                ->live()->afterStateUpdated(fn ($state, $set, $get) => \App\Filament\Support\BagianSeo::ikutiStatus($get, $set, $state, 'date')),
                    ]),
                    Section::make('SEO')->columns(2)->schema(\App\Filament\Support\BagianSeo::kolom('kabar', ['excerpt'], null)),
                ]),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'gambar' => \App\Support\Gambar::kecil($record->image, 480),
            'rasio' => '16/9',
            'badge' => [$record->status, \App\Filament\Support\Warna::status($record->status)],
            'atas' => $record->category,
            'judul' => $record->title,
            'meta' => [$record->date?->translatedFormat('j M Y'), $record->pinned ? 'Disematkan' : null],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                ImageColumn::make('image')->label('')->state(fn ($record) => \App\Support\Gambar::kecil($record->image, 160))->imageHeight(40),
                TextColumn::make('title')->label('Judul')->searchable()->wrap()->limit(80),
                TextColumn::make('category')->label('Kategori'),
                TextColumn::make('date')->label('Tanggal')->date('j M Y')->sortable(),
                IconColumn::make('pinned')->label('Sematan')->boolean(),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state): string => \App\Filament\Support\Warna::status($state)),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('status')->options(['Draf' => 'Draf', 'Perlu ditinjau' => 'Perlu ditinjau', 'Terbit' => 'Terbit', 'Diarsipkan' => 'Diarsipkan']),
                SelectFilter::make('category')->label('Kategori')->options(News::KATEGORI),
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
            'create' => CreateNews::route('/create'),
            'edit' => EditNews::route('/{record}/edit'),
            'view' => \App\Filament\Resources\News\Pages\ViewNews::route('/{record}'),
            'index' => ListNews::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
