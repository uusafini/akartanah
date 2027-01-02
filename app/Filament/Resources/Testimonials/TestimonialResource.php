<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\Testimonial;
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

class TestimonialResource extends Resource
{
    use Berizin;

    protected static string $izin = 'website';

    protected static ?string $model = Testimonial::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;
    protected static ?string $cluster = \App\Filament\Clusters\LayananPelanggan::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'testimoni';

    protected static ?string $pluralModelLabel = 'Testimoni';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function getNavigationBadge(): ?string { return \App\Filament\Support\Lencana::testimoni(); }

    public static function getNavigationBadgeColor(): ?string { return 'gray'; }

    public static function getNavigationBadgeTooltip(): ?string { return 'Testimoni belum punya izin tayang'; }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Pelanggan')->columns(3)->schema([
                TextInput::make('name')->label('Nama tampil')->required()->helperText('Nama depan dan inisial bila pelanggan minta privasi.'),
                TextInput::make('city')->label('Kota')->required(),
                TextInput::make('role')->label('Peran / konteks'),
            ]),
            Section::make('Testimoni')->columns(2)->schema([
                Textarea::make('quote')->label('Kutipan singkat')->rows(3)->required()->minLength(20)->maxLength(260)->columnSpanFull(),
                Select::make('rating')->options([5 => '5 bintang', 4 => '4 bintang', 3 => '3 bintang', 2 => '2 bintang', 1 => '1 bintang'])->default(5)->required(),
                Select::make('product_id')->label('Produk yang dipakai')->relationship('product', 'name')->searchable(),
                Textarea::make('story')->label('Cerita lengkap')->rows(5)->columnSpanFull(),
                TextInput::make('since')->label('Status pelanggan')->placeholder('Pelanggan sejak 2025'),
                TextInput::make('garden')->label('Kebun')->placeholder('Balkon 1,5 × 3 m'),
                FileUpload::make('photo')->label('Foto kiriman')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->disk('public')->directory('media/testimoni')->required(),
                FileUpload::make('avatar')->label('Foto profil')->image()->avatar()->disk('public')->directory('media/testimoni'),
            ]),
            Section::make('Izin dan tampilan')->columns(2)->schema([
                Toggle::make('consent')->label('Asli dari pelanggan dan sudah ada izin tayang')->live()->columnSpanFull(),
                TextInput::make('source')->label('Sumber')->placeholder('Chat WhatsApp, ulasan marketplace'),
                DatePicker::make('received_at')->label('Tanggal diterima'),
                Select::make('status')->options(['Tampil' => 'Tampil', 'Sembunyi' => 'Sembunyi'])->default('Sembunyi')->required()
                    ->disableOptionWhen(fn (string $value, Get $get): bool => $value === 'Tampil' && ! $get('consent'))
                    ->helperText('Testimoni hanya bisa tampil setelah izin tayang dikonfirmasi.'),
                TextInput::make('sort')->label('Urutan')->numeric()->default(0),
                Textarea::make('internal_note')->label('Catatan internal')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'avatar' => $record->photo ? \App\Support\Gambar::kecil($record->photo, 96) : \App\Filament\Support\AvatarInisial::svg($record->name),
            'judul' => $record->name,
            'sub' => trim($record->role.' · '.$record->city, ' ·') ?: null,
            'kutipan' => $record->quote,
            'badge' => [$record->status, \App\Filament\Support\Warna::status($record->status)],
            'lencana' => [$record->consent ? ['Izin tayang', 'success'] : ['Belum ada izin', 'danger']],
            'meta' => [$record->rating ? str_repeat('★', (int) $record->rating).' '.$record->rating.'/5' : null],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn ($record) => $record->photo ? \App\Support\Gambar::kecil($record->photo, 96) : \App\Filament\Support\AvatarInisial::svg($record->name))->circular()->imageSize(36),
                TextColumn::make('name')->label('Pelanggan')->searchable()->description(fn (Testimonial $r) => trim($r->role.' · '.$r->city, ' ·')),
                TextColumn::make('quote')->label('Kutipan')->limit(70)->toggleable(),
                TextColumn::make('rating')->label('Rating'),
                IconColumn::make('consent')->label('Izin')->boolean(),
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
            'create' => CreateTestimonial::route('/create'),
            'edit' => EditTestimonial::route('/{record}/edit'),
            'view' => \App\Filament\Resources\Testimonials\Pages\ViewTestimonial::route('/{record}'),
            'index' => ListTestimonials::route('/'),
        ];
    }
}
