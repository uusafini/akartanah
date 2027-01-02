<?php

namespace App\Filament\Resources\FixedAssets;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\FixedAssets\Pages;
use App\Models\Account;
use App\Models\FixedAsset;
use App\Support\Pembukuan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FixedAssetResource extends Resource
{
    use Berizin;

    protected static string $izin = 'keuangan';

    protected static ?string $model = FixedAsset::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;
    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';


    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Aset tetap';

    protected static ?string $modelLabel = 'aset tetap';

    protected static ?string $pluralModelLabel = 'Aset tetap';

    protected static ?string $slug = 'aset-tetap';

    public static function canEdit(Model $record): bool
    {
        return static::bolehUbah() && ! Pembukuan::terkunci($record->acquired_on->toDateString()) && ! $record->disposed_on;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record) && ! \App\Models\Journal::query()->where('source_key', 'like', 'susut:'.$record->id.':%')->whereDate('date', '<=', (string) Pembukuan::tutupSampai())->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('name')->label('Nama aset')->required()->maxLength(160)->columnSpan(2)->placeholder('Mis. Mesin pengayak, Motor roda tiga, Paranet greenhouse'),
            Select::make('category')->label('Kategori')->required()->native(false)->live()
                ->options(collect(FixedAsset::KATEGORI)->map(fn ($x) => $x[0])->all())->default('Peralatan')
                ->afterStateUpdated(fn ($state, Set $set) => $set('life_months', FixedAsset::KATEGORI[$state][1] ?? 48)),
            DatePicker::make('acquired_on')->label('Tanggal perolehan')->required()->default(today())->native(false)->maxDate(today())->live()
                ->afterStateUpdated(fn ($state, Set $set) => $state && $state < Pembukuan::mulai() ? $set('funding', 'Saldo awal') : null),
            \App\Filament\Forms\Components\Rupiah::make('cost')->label('Harga perolehan')->required()->numeric()->integer()->minValue(1)->prefix('Rp')->live(onBlur: true)
                ->helperText('Harga beli + ongkos kirim/pasang.'),
            TextInput::make('life_months')->label('Umur manfaat')->required()->numeric()->integer()->minValue(1)->default(48)->suffix('bulan')->live(onBlur: true),
            \App\Filament\Forms\Components\Rupiah::make('residual')->label('Nilai sisa di akhir umur')->numeric()->integer()->minValue(0)->default(0)->prefix('Rp')->live(onBlur: true),
            Select::make('funding')->label('Cara perolehan')->required()->native(false)->live()
                ->options(fn (Get $get) => $get('acquired_on') && $get('acquired_on') < Pembukuan::mulai() ? ['Saldo awal' => FixedAsset::SUMBER['Saldo awal']] : collect(FixedAsset::SUMBER)->except('Saldo awal')->all())
                ->default('Kas'),
            Select::make('cash_account_id')->label('Dibayar dari')->native(false)->visible(fn (Get $get) => $get('funding') === 'Kas')->required(fn (Get $get) => $get('funding') === 'Kas')
                ->options(fn () => Account::query()->kas()->pluck('name', 'id'))->default(fn () => Pembukuan::akunTransfer()),
            TextInput::make('location')->label('Lokasi')->maxLength(120),
            \Filament\Forms\Components\Select::make('branch_id')->label('Cabang')->options(fn () => \App\Models\Branch::pilihan())->required()->native(false)
                ->default(fn () => \App\Models\Branch::pusatId())->helperText('Menentukan laba rugi cabang mana yang terkena transaksi ini.'),
            Placeholder::make('hitung')->label('Penyusutan')->columnSpanFull()
                ->content(function (Get $get) {
                    $biaya = (int) $get('cost') - (int) $get('residual');
                    $umur = max(1, (int) $get('life_months'));

                    return $biaya > 0 ? Pembukuan::rp((int) round($biaya / $umur)).' per bulan selama '.$umur.' bulan ('.round($umur / 12, 1).' tahun), dimulai bulan setelah perolehan. Metode garis lurus.' : 'Isi harga perolehan.';
                }),
            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $hari = today()->toDateString();

        return $table
            ->defaultSort('acquired_on', 'desc')
            ->columns([
                TextColumn::make('name')->label('Aset')->searchable()->weight('bold')->description(fn (FixedAsset $r) => $r->category.($r->location ? ' · '.$r->location : '')),
                TextColumn::make('acquired_on')->label('Perolehan')->date('j M Y')->sortable(),
                TextColumn::make('cost')->label('Harga')->alignEnd()->formatStateUsing(fn ($state) => Pembukuan::rp((int) $state)),
                TextColumn::make('susut')->label('Susut / bulan')->alignEnd()->state(fn (FixedAsset $r) => Pembukuan::rp((int) round($r->susutBulanan())))
                    ->description(fn (FixedAsset $r) => $r->life_months.' bulan'),
                TextColumn::make('akum')->label('Akumulasi')->alignEnd()->state(fn (FixedAsset $r) => Pembukuan::rp($r->akumulasi($hari))),
                TextColumn::make('buku')->label('Nilai buku')->alignEnd()->weight('bold')->state(fn (FixedAsset $r) => $r->disposed_on ? '-' : Pembukuan::rp($r->nilaiBuku($hari))),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn (FixedAsset $r) => $r->disposed_on ? 'Dilepas' : ($r->bulanSusut($hari) >= $r->life_months ? 'Habis disusutkan' : 'Aktif'))
                    ->color(fn ($state) => match ($state) { 'Aktif' => 'success', 'Dilepas' => 'gray', default => 'warning' }),
            ])
            ->filters([
                SelectFilter::make('category')->label('Kategori')->options(collect(FixedAsset::KATEGORI)->map(fn ($x) => $x[0])->all()),
                TernaryFilter::make('aktif')->label('Masih dimiliki')->default(true)
                    ->queries(true: fn (Builder $q) => $q->whereNull('disposed_on'), false: fn (Builder $q) => $q->whereNotNull('disposed_on')),
            ])
            ->recordActions([EditAction::make(), static::aksiLepas()]);
    }

    public static function aksiLepas(): Action
    {
        return Action::make('lepas')->label('Jual / lepas')->icon(Heroicon::OutlinedArchiveBoxXMark)->color('gray')
            ->visible(fn (FixedAsset $record) => static::bolehUbah() && ! $record->disposed_on)
            ->modalHeading(fn (FixedAsset $record) => 'Jual / lepas aset: '.$record->name)
            ->modalDescription(fn (FixedAsset $record) => 'Nilai buku saat ini '.Pembukuan::rp($record->nilaiBuku()).'. Selisih dengan harga jual dicatat sebagai laba/rugi pelepasan aset.')
            ->schema([
                DatePicker::make('disposed_on')->label('Tanggal')->required()->default(today())->native(false)->maxDate(today()),
                \App\Filament\Forms\Components\Rupiah::make('disposal_amount')->label('Harga jual (0 bila dibuang / rusak)')->numeric()->integer()->minValue(0)->default(0)->prefix('Rp'),
                Select::make('disposal_account_id')->label('Uang masuk ke')->native(false)->options(fn () => Account::query()->kas()->pluck('name', 'id'))->default(fn () => Pembukuan::akunTunai()),
            ])
            ->action(function (array $data, FixedAsset $record) {
                $record->update($data);
                Notification::make()->title('Aset dilepas')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFixedAssets::route('/'),
            'create' => Pages\CreateFixedAsset::route('/create'),
            'edit' => Pages\EditFixedAsset::route('/{record}/edit'),
        ];
    }
}
