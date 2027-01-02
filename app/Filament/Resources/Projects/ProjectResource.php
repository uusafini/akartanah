<?php

namespace App\Filament\Resources\Projects;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Project;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ProjectResource extends Resource
{
    use Berizin;

    protected static string $izin = 'website';

    protected static ?string $model = Project::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;
    protected static ?string $cluster = \App\Filament\Clusters\Konten::class;


    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Hasil kerja (Layanan)';

    protected static ?string $modelLabel = 'proyek';

    protected static ?string $pluralModelLabel = 'Hasil kerja';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Kartu proyek')
                ->description('Tampil di halaman Layanan, bagian "Hasil kerja kami". Saat foto diketuk, semua isi di bawah muncul di kartu informasi.')
                ->columns(2)->schema([
                    FileUpload::make('image')->label('Foto proyek')->image()->required()
                        ->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)
                        ->maxSize(5120)->disk('public')->directory('media/proyek')->columnSpanFull()
                        ->helperText('Foto tegak (potret) paling bagus. Diperkecil otomatis ke 1200 px.'),
                    TextInput::make('title')->label('Judul proyek')->required()->maxLength(80)->placeholder('Balkon sayur 1,5 × 3 meter')->columnSpanFull(),
                    TextInput::make('tag')->label('Label di foto')->required()->maxLength(30)->placeholder('Penataan balkon')
                        ->datalist(fn () => Project::query()->distinct()->orderBy('tag')->pluck('tag')->all()),
                    TextInput::make('duration')->label('Durasi')->maxLength(60)->placeholder('4 hari'),
                    TextInput::make('location')->label('Jenis tempat dan kota')->maxLength(80)->placeholder('Apartemen, Jakarta Selatan')->columnSpanFull(),
                ]),
            Section::make('Kutipan klien')->columns(2)->schema([
                Textarea::make('quote')->label('Kutipan')->rows(2)->maxLength(200)->columnSpanFull()
                    ->placeholder('Sekarang tiap minggu bisa petik selada dan kangkung sendiri.')
                    ->helperText('Tulis tanpa tanda kutip. Kosongkan bila tidak ada.'),
                TextInput::make('client')->label('Nama dan peran klien')->maxLength(80)->placeholder('Ratna, pemilik unit'),
                Toggle::make('consent')->label('Kutipan asli dan klien sudah mengizinkan tayang')->inline(false)
                    ->helperText('Tanpa izin ini, kutipan tidak ditampilkan di situs.'),
            ]),
            Section::make('Tampilan')->columns(3)->schema([
                Select::make('status')->options(Project::STATUS)->default('Tampil')->required(),
                TextInput::make('sort')->label('Urutan')->numeric()->default(fn () => (int) Project::max('sort') + 1)
                    ->helperText('Bisa juga diurutkan dengan seret di daftar.'),
                Toggle::make('is_sample')->label('Data contoh')->inline(false)
                    ->helperText('Data contoh hanya tampil di komputer lokal, tidak di situs online.'),
                Textarea::make('notes')->label('Catatan internal')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'gambar' => \App\Support\Gambar::kecil($record->image, 480),
            'rasio' => '4/3',
            'badge' => [$record->status, $record->status === 'Tampil' ? 'success' : 'gray'],
            'atas' => $record->tag,
            'judul' => $record->title,
            'sub' => $record->keterangan() ?: null,
            'lencana' => [$record->is_sample ? ['Contoh', 'warning'] : ['Asli', 'success']],
            'meta' => ['Urutan '.$record->sort],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->reorderable('sort')
            ->defaultSort('sort')
            ->columns([
                ImageColumn::make('image')->label('')->state(fn ($record) => \App\Support\Gambar::kecil($record->image, 160))->imageHeight(48),
                TextColumn::make('title')->label('Proyek')->searchable()->wrap()
                    ->description(fn (Project $r) => $r->keterangan()),
                TextColumn::make('tag')->label('Label')->badge()->color('gray'),
                IconColumn::make('consent')->label('Izin kutipan')->boolean(),
                TextColumn::make('is_sample')->label('Jenis')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Contoh' : 'Asli')
                    ->color(fn (bool $state) => $state ? 'warning' : 'success'),
                TextColumn::make('status')->label('Status')->badge()
                    ->color(fn (string $state) => $state === 'Tampil' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options(Project::STATUS),
                SelectFilter::make('is_sample')->label('Jenis')->options([1 => 'Contoh', 0 => 'Asli']),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'create' => CreateProject::route('/create'),
            'edit' => EditProject::route('/{record}/edit'),
            'view' => \App\Filament\Resources\Projects\Pages\ViewProject::route('/{record}'),
        ];
    }
}
