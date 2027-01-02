<?php

namespace App\Filament\Resources\Journals;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Journals\Pages;
use App\Models\Account;
use App\Models\Journal;
use App\Support\Pembukuan;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use UnitEnum;

class JournalResource extends Resource
{
    use Berizin;

    protected static string $izin = 'keuangan';

    protected static ?string $model = Journal::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;
    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';


    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Jurnal umum';

    protected static ?string $modelLabel = 'jurnal';

    protected static ?string $pluralModelLabel = 'Jurnal umum';

    protected static ?string $slug = 'jurnal-umum';

    public static function canEdit(Model $record): bool { return false; }

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && $record->kind === 'Manual' && ! Pembukuan::terkunci($record->date->toDateString());
    }

    public static function form(Schema $schema): Schema
    {
        $akun = fn () => Account::query()->where('is_active', true)->orderBy('code')->get()->groupBy('type')->map(fn ($g) => $g->pluck('label', 'id')->all())->all();

        return $schema->columns(3)->components([
            \Filament\Forms\Components\Select::make('branch_id')->label('Cabang')->options(fn () => \App\Models\Branch::pilihan())->required()->native(false)
                ->default(fn () => \App\Models\Branch::pusatId())->helperText('Menentukan laba rugi cabang mana yang terkena transaksi ini.'),
            DatePicker::make('date')->label('Tanggal')->required()->default(today())->native(false)->maxDate(today())
                ->minDate(Pembukuan::tutupSampai() ? \Carbon\Carbon::parse(Pembukuan::tutupSampai())->addDay() : \Carbon\Carbon::parse(Pembukuan::mulai())),
            TextInput::make('description')->label('Keterangan')->required()->maxLength(200)->columnSpan(2)->placeholder('Mis. Koreksi salah kategori, reklasifikasi, piutang'),
            Repeater::make('baris')->label('Baris jurnal')->columnSpanFull()->minItems(2)->defaultItems(2)->addActionLabel('Tambah baris')->live()
                ->table([TableColumn::make('Akun')->width('44%')->markAsRequired(), TableColumn::make('Debit')->width('18%'), TableColumn::make('Kredit')->width('18%'), TableColumn::make('Catatan')->width('20%')])
                ->schema([
                    Select::make('account_id')->hiddenLabel()->options($akun)->required()->searchable(),
                    \App\Filament\Forms\Components\Rupiah::make('debit')->hiddenLabel()->numeric()->integer()->minValue(0)->prefix('Rp')->live(onBlur: true),
                    \App\Filament\Forms\Components\Rupiah::make('credit')->hiddenLabel()->numeric()->integer()->minValue(0)->prefix('Rp')->live(onBlur: true),
                    TextInput::make('memo')->hiddenLabel()->maxLength(120),
                ]),
            Placeholder::make('neraca')->hiddenLabel()->columnSpanFull()->content(function (Get $get) {
                $d = collect($get('baris'))->sum(fn ($b) => (int) \App\Support\Rupiah::angka($b['debit'] ?? 0));
                $k = collect($get('baris'))->sum(fn ($b) => (int) \App\Support\Rupiah::angka($b['credit'] ?? 0));
                $ok = $d === $k && $d > 0;

                return new HtmlString('<div class="at-resep-ringkas"><span>Debit <b>'.e(Pembukuan::rp($d)).'</b></span><span>Kredit <b>'.e(Pembukuan::rp($k)).'</b></span><span class="'.($ok ? 'ok' : 'kurang').'">'.($ok ? 'Seimbang' : 'Belum seimbang: selisih '.e(Pembukuan::rp(abs($d - $k)))).'</span></div>');
            }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lines.account']))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('j M Y')->sortable()->description(fn (Journal $r) => $r->number),
                TextColumn::make('kind')->label('Jenis')->badge()->color(fn ($state) => match ($state) { 'Otomatis' => 'info', 'Manual' => 'warning', 'Saldo awal' => 'success', 'Penyusutan' => 'gray', default => 'primary' }),
                TextColumn::make('description')->label('Keterangan')->searchable(['description', 'number'])->wrap()->limit(90),
                TextColumn::make('akun')->label('Akun')->wrap()->html()
                    ->state(fn (Journal $r) => $r->lines->map(fn ($l) => ($l->credit ? '<span style="padding-left:14px">' : '<span>').e($l->account?->name).'</span>')->implode('<br>')),
                TextColumn::make('amount')->label('Jumlah')->alignEnd()->sortable()->formatStateUsing(fn ($state) => Pembukuan::rp((int) $state)),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Jenis')->options(array_combine(Journal::JENIS, Journal::JENIS)),
                SelectFilter::make('akun')->label('Akun')->searchable()
                    ->options(fn () => Account::query()->orderBy('code')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => $data['value'] ? $query->whereHas('lines', fn ($q) => $q->where('account_id', $data['value'])) : $query),
                Filter::make('periode')->label('Periode')
                    ->schema([DatePicker::make('dari')->label('Dari')->native(false), DatePicker::make('sampai')->label('Sampai')->native(false)])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
            ])
            ->recordActions([ViewAction::make(), DeleteAction::make()->iconButton()])
            ->recordUrl(fn (Journal $record) => static::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJournals::route('/'),
            'create' => Pages\CreateJournal::route('/create'),
            'view' => Pages\ViewJournal::route('/{record}'),
        ];
    }
}
