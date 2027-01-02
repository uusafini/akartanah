<?php

namespace App\Filament\Resources\Accounts;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Accounts\Pages;
use App\Models\Account;
use App\Support\Pembukuan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AccountResource extends Resource
{
    use Berizin;

    protected static string $izin = 'keuangan';

    protected static ?string $model = Account::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;
    protected static ?string $cluster = \App\Filament\Clusters\Keuangan::class;


    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Daftar akun';

    protected static ?string $modelLabel = 'akun';

    protected static ?string $pluralModelLabel = 'Daftar akun';

    protected static ?string $slug = 'daftar-akun';

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && ! $record->key && ! $record->lines()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(12)->unique(ignoreRecord: true)->placeholder('Mis. 6-111')
                ->helperText('Awalan: 1 aset, 2 kewajiban, 3 ekuitas, 4 pendapatan, 5 harga pokok, 6 beban operasional, 7 lain-lain.'),
            TextInput::make('name')->label('Nama akun')->required()->maxLength(120)->columnSpan(2),
            Select::make('type')->label('Jenis')->options(Account::JENIS)->required()->native(false)->live()->disabled(fn (?Account $record) => (bool) $record?->key),
            Select::make('group')->label('Kelompok di laporan')->required()->native(false)
                ->options(fn (Get $get) => collect(Account::KELOMPOK[$get('type')] ?? [])->mapWithKeys(fn ($k) => [$k => $k])->all()),
            Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
            Toggle::make('is_cash')->label('Kas / rekening bank')->inline(false)->live()->visible(fn (Get $get) => $get('type') === 'Aset')->disabled(fn (?Account $record) => (bool) $record?->key)
                ->helperText('Muncul sebagai pilihan "masuk ke / dibayar dari".'),
            TextInput::make('bank_name')->label('Nama bank')->maxLength(60)->visible(fn (Get $get) => (bool) $get('is_cash')),
            TextInput::make('bank_number')->label('Nomor rekening')->maxLength(40)->visible(fn (Get $get) => (bool) $get('is_cash')),
            Toggle::make('for_in')->label('Kategori uang masuk')->inline(false)->visible(fn (Get $get) => ! $get('is_cash')),
            Toggle::make('for_out')->label('Kategori uang keluar')->inline(false)->visible(fn (Get $get) => ! $get('is_cash')),
            TextInput::make('description')->label('Keterangan')->maxLength(200)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $saldo = fn () => once(fn () => Pembukuan::saldoAkun(null, today()->toDateString()));

        return $table
            ->defaultSort('code')
            ->paginated([50, 100])
            ->columns([
                TextColumn::make('code')->label('Kode')->sortable()->searchable()->weight('bold'),
                TextColumn::make('name')->label('Akun')->searchable()->description(fn (Account $r) => $r->description)
                    ->suffix(fn (Account $r) => $r->key ? '' : ''),
                TextColumn::make('type')->label('Jenis')->badge()->color(fn ($state) => match ($state) { 'Aset' => 'success', 'Kewajiban' => 'danger', 'Ekuitas' => 'info', 'Pendapatan' => 'primary', default => 'warning' }),
                TextColumn::make('group')->label('Kelompok')->toggleable(),
                TextColumn::make('kegunaan')->label('Dipakai untuk')->state(fn (Account $r) => collect([$r->is_cash ? 'Kas' : null, $r->for_in ? 'Uang masuk' : null, $r->for_out ? 'Uang keluar' : null, $r->key ? 'Otomatis' : null])->filter()->implode(' · ') ?: '-'),
                TextColumn::make('saldo')->label('Saldo')->alignEnd()
                    ->state(fn (Account $r) => Pembukuan::nilai($r, $saldo()[$r->id] ?? 0))->formatStateUsing(fn ($state) => Pembukuan::rp((int) $state)),
                IconColumn::make('is_active')->label('Aktif')->boolean()->toggleable(),
            ])
            ->filters([SelectFilter::make('type')->label('Jenis')->options(Account::JENIS)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccounts::route('/'),
            'create' => Pages\CreateAccount::route('/create'),
            'edit' => Pages\EditAccount::route('/{record}/edit'),
        ];
    }
}
