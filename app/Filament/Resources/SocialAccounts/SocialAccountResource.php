<?php

namespace App\Filament\Resources\SocialAccounts;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\SocialAccounts\Pages\CreateSocialAccount;
use App\Filament\Resources\SocialAccounts\Pages\EditSocialAccount;
use App\Filament\Resources\SocialAccounts\Pages\ListSocialAccounts;
use App\Models\SocialAccount;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Akun media sosial perusahaan: username dan tautan resmi, untuk informasi tim dan website. */
class SocialAccountResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pengaturan';

    protected static ?string $model = SocialAccount::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAtSymbol;

    protected static ?string $navigationLabel = 'Medsos';

    protected static ?string $modelLabel = 'akun medsos';

    protected static ?string $pluralModelLabel = 'Medsos';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Akun')->columns(2)->schema([
                Select::make('platform')->label('Platform')->options(SocialAccount::pilihanBerlogo())->allowHtml()->required()->native(false)->live()
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => $get('username') && ($url = SocialAccount::tautanDari($state, $get('username'))) ? $set('url', $url) : null),
                TextInput::make('username')->label('Username')->maxLength(100)->placeholder('akartanah')
                    ->prefix(fn (Get $get) => (SocialAccount::PLATFORM[$get('platform')] ?? [4 => ''])[4] ?: null)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => ($url = SocialAccount::tautanDari($get('platform'), $state)) ? $set('url', $url) : null)
                    ->helperText('Tanpa tanda @. Tautan terisi otomatis untuk platform yang dikenal.'),
                TextInput::make('url')->label('Tautan')->required()->url()->maxLength(500)->columnSpanFull()
                    ->placeholder('https://www.instagram.com/akartanah')
                    ->suffixAction(Action::make('bukaTautan')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->tooltip('Buka tautan')
                        ->url(fn (Get $get) => $get('url') ?: null, shouldOpenInNewTab: true)),
                TextInput::make('name')->label('Nama tampilan')->maxLength(255)->placeholder('AkarTanah Official'),
                TextInput::make('description')->label('Keterangan internal')->maxLength(255)->placeholder('Mis. akun untuk edukasi, dipegang tim konten'),
            ]),
            Section::make('Tampilan')->columns(3)->schema([
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                Toggle::make('show_on_site')->label('Tampilkan di website')->default(true)->inline(false)
                    ->helperText('Bisa dipakai di kaki situs dan halaman profil.'),
                TextInput::make('sort')->label('Urutan')->numeric()->default(0),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'avatar' => $record->ikon(),
            'judul' => $record->name ?: $record->namaPlatform(),
            'sub' => $record->tampilUsername() ?? $record->namaPlatform(),
            'kutipan' => null,
            'lencana' => [
                [$record->namaPlatform(), 'gray'],
                $record->is_active ? null : ['Nonaktif', 'danger'],
                $record->show_on_site ? ['Tampil di website', 'success'] : null,
            ],
            'meta' => [preg_replace('#^https?://(www\.)?#', '', $record->url), $record->description],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort')
            ->defaultSort('sort')
            ->emptyStateHeading('Belum ada akun medsos')
            ->emptyStateDescription('Tambahkan akun Instagram, TikTok, YouTube, dan lainnya agar tim punya satu daftar tautan resmi.')
            ->emptyStateIcon(Heroicon::OutlinedAtSymbol)
            ->columns([
                ImageColumn::make('ikon')->label('')->state(fn (SocialAccount $record) => $record->ikon())->imageSize(36),
                TextColumn::make('name')->label('Akun')->searchable(['name', 'username', 'url'])
                    ->state(fn (SocialAccount $record) => $record->name ?: $record->namaPlatform())
                    ->description(fn (SocialAccount $record) => $record->tampilUsername()),
                TextColumn::make('platform')->label('Platform')->color('gray')
                    ->formatStateUsing(fn (SocialAccount $record) => $record->namaPlatform())->sortable(),
                TextColumn::make('url')->label('Tautan')->limit(40)->color('primary')
                    ->url(fn (SocialAccount $record) => $record->url, shouldOpenInNewTab: true)
                    ->copyable()->copyMessage('Tautan disalin'),
                IconColumn::make('show_on_site')->label('Di website')->boolean(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('platform')->options(SocialAccount::pilihan()),
            ])
            ->recordActions([
                Action::make('buka')->label('Buka')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->iconButton()->tooltip('Buka akun')
                    ->url(fn (SocialAccount $record) => $record->url, shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSocialAccounts::route('/'),
            'create' => CreateSocialAccount::route('/create'),
            'edit' => EditSocialAccount::route('/{record}/edit'),
        ];
    }
}
