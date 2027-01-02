<?php

namespace App\Filament\Resources\Personas;

use App\Filament\Resources\Personas\Pages\CreatePersona;
use App\Filament\Resources\Personas\Pages\EditPersona;
use App\Filament\Resources\Personas\Pages\ListPersonas;
use App\Models\Persona;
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

class PersonaResource extends Resource
{
    use Berizin;

    protected static string $izin = 'chat';

    protected static ?string $model = Persona::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;
    protected static ?string $cluster = \App\Filament\Clusters\ChatAi::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'persona';

    protected static ?string $pluralModelLabel = 'Persona chat';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Persona')->columns(2)->schema([
                FileUpload::make('photo')->label('Foto')->image()->avatar()->disk('public')->directory('media/persona')->imageEditor()->columnSpanFull(),
                TextInput::make('name')->label('Nama tampil')->required(),
                TextInput::make('role')->label('Jabatan / bidang')->required(),
                TextInput::make('nickname')->label('Nama panggilan di chat'),
                TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true),
                \App\Filament\Forms\Components\Telepon::make('whatsapp')->label('Nomor WhatsApp tujuan')->required()->placeholder('62812…'),
                TextInput::make('intro')->label('Perkenalan')->placeholder('dari tim agronomi AkarTanah'),
                Textarea::make('focus')->label('Fokus topik')->rows(3)->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif, tampil di daftar chat pelanggan')->default(true),
                TextInput::make('sort')->label('Urutan')->numeric()->default(0),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'avatar' => $record->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($record->photo) : \App\Filament\Support\AvatarInisial::svg($record->name),
            'judul' => $record->name,
            'sub' => trim($record->role.' · '.$record->nickname, ' ·') ?: null,
            'kutipan' => \Illuminate\Support\Str::limit(strip_tags((string) $record->intro), 110) ?: null,
            'lencana' => [$record->is_active ? ['Aktif', 'success'] : ['Nonaktif', 'gray']],
            'meta' => [$record->whatsapp ? 'WA '.$record->whatsapp : null],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                ImageColumn::make('photo')->label('')->disk('public')->circular(),
                TextColumn::make('name')->label('Persona')->searchable()->description(fn (Persona $r) => $r->role),
                TextColumn::make('nickname')->label('Panggilan'),
                TextColumn::make('whatsapp')->label('WhatsApp'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('sort')->label('Urutan')->sortable(),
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
            'create' => CreatePersona::route('/create'),
            'edit' => EditPersona::route('/{record}/edit'),
            'view' => \App\Filament\Resources\Personas\Pages\ViewPersona::route('/{record}'),
            'index' => ListPersonas::route('/'),
        ];
    }
}
