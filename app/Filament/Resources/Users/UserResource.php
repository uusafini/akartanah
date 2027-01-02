<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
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

class UserResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pengguna';

    protected static ?string $model = User::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna & peran';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Pegawai')->columns(2)->schema([
                FileUpload::make('photo')->label('Foto')->image()->avatar()->disk('public')->directory('media/pegawai')->columnSpanFull(),
                TextInput::make('name')->label('Nama')->required(),
                TextInput::make('email')->label('Email login')->email()->required()->unique(ignoreRecord: true),
                \App\Filament\Forms\Components\Telepon::make('phone')->label('No. WhatsApp'),
                TextInput::make('job_title')->label('Jabatan'),
                Select::make('roles')->label('Peran')->relationship('roles', 'name')->multiple()->preload()->required(),
                Toggle::make('is_active')->label('Aktif, boleh masuk dashboard')->default(true),
                TextInput::make('password')->label('Kata sandi')->password()->revealable()->minLength(10)
                    ->dehydrated(fn ($state) => filled($state))->required(fn (string $operation) => $operation === 'create')
                    ->helperText('Kosongkan bila tidak diganti. Minimal 10 karakter.'),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'avatar' => $record->getFilamentAvatarUrl() ?? \App\Filament\Support\AvatarInisial::svg($record->name),
            'judul' => $record->name,
            'sub' => $record->job_title ?: $record->email,
            'lencana' => [
                ...$record->roles->map(fn ($r) => [$r->name, $r->name === 'Superadmin' ? 'success' : 'info'])->all(),
                $record->is_active ? null : ['Nonaktif', 'danger'],
            ],
            'meta' => [$record->last_login_at ? 'Aktif '.$record->last_login_at->diffForHumans() : 'Belum pernah login'],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn ($record) => $record->getFilamentAvatarUrl() ?? \App\Filament\Support\AvatarInisial::svg($record->name))->circular()->imageSize(36),
                TextColumn::make('name')->label('Nama')->searchable()->description(fn (User $r) => $r->email),
                TextColumn::make('roles.name')->label('Peran')->badge(),
                TextColumn::make('job_title')->label('Jabatan')->toggleable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('last_login_at')->label('Terakhir aktif')->since()->sortable()->placeholder('Belum pernah'),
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
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
            'index' => ListUsers::route('/'),
        ];
    }
}
