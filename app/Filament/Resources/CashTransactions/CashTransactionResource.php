<?php

namespace App\Filament\Resources\CashTransactions;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\CashTransactions\Pages;
use App\Models\Account;
use App\Models\CashTransaction;
use App\Support\Pembukuan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class CashTransactionResource extends Resource
{
    use Berizin;

    protected static string $izin = 'keuangan';

    protected static ?string $model = CashTransaction::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;
    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';


    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Uang masuk & keluar';

    protected static ?string $modelLabel = 'transaksi kas';

    protected static ?string $pluralModelLabel = 'Uang masuk & keluar';

    protected static ?string $slug = 'uang-masuk-keluar';

    public static function canEdit(Model $record): bool
    {
        return static::bolehUbah() && ! Pembukuan::terkunci($record->date->toDateString());
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    /** Formulir untuk jenis Masuk / Keluar / Pindah. */
    public static function isian(string $jenis): array
    {
        $kas = fn () => Account::query()->kas()->pluck('name', 'id');
        $minTgl = Pembukuan::tutupSampai() ? \Carbon\Carbon::parse(Pembukuan::tutupSampai())->addDay() : \Carbon\Carbon::parse(Pembukuan::mulai());

        return [
            Grid::make(2)->schema([
                \Filament\Forms\Components\Select::make('branch_id')->label('Cabang')->options(fn () => \App\Models\Branch::pilihan())->required()->native(false)
                ->default(fn () => \App\Models\Branch::pusatId())->helperText('Menentukan laba rugi cabang mana yang terkena transaksi ini.'),
                DatePicker::make('date')->label('Tanggal')->required()->default(today())->native(false)->maxDate(today())->minDate($minTgl),
                \App\Filament\Forms\Components\Rupiah::make('amount')->label('Jumlah')->required()->numeric()->integer()->minValue(1)->prefix('Rp'),
                Select::make('cash_account_id')->label(match ($jenis) { 'Masuk' => 'Masuk ke', 'Keluar' => 'Dibayar dari', default => 'Dari' })
                    ->options($kas)->required()->native(false)->default(fn () => Pembukuan::akunTunai()),
                $jenis === 'Pindah'
                    ? Select::make('to_account_id')->label('Ke')->options($kas)->required()->native(false)->different('cash_account_id')
                    : Select::make('category_account_id')->label('Kategori')->required()->searchable()
                        ->options(fn () => Account::query()->where('is_active', true)->where($jenis === 'Masuk' ? 'for_in' : 'for_out', true)
                            ->orderBy('code')->get()->groupBy('group')->map(fn ($g) => $g->pluck('name', 'id')->all())->all()),
                TextInput::make('description')->label('Keterangan')->required()->maxLength(200)->columnSpan($jenis === 'Pindah' ? 2 : 1)
                    ->placeholder(match ($jenis) { 'Masuk' => 'Mis. Setoran modal Januari', 'Keluar' => 'Mis. Upah harian 3 orang', default => 'Mis. Setor tunai ke bank' }),
                TextInput::make('party')->label($jenis === 'Masuk' ? 'Diterima dari' : 'Dibayar ke')->maxLength(120)->visible($jenis !== 'Pindah'),
                FileUpload::make('proofs')->label('Bukti / nota')->multiple()->maxFiles(4)->maxSize(5120)->columnSpanFull()
                    ->acceptedFileTypes(['image/*', 'application/pdf'])->disk('local')->directory('bukti-kas')->visibility('private'),
            ]),
        ];
    }

    public static function simpan(array $data, string $jenis, ?CashTransaction $record = null): CashTransaction
    {
        return DB::transaction(function () use ($data, $jenis, $record) {
            $data['type'] = $jenis;
            $t = $record ? tap($record)->update($data) : CashTransaction::query()->create($data);
            Pembukuan::kas($t->fresh());

            return $t;
        });
    }

    public static function aksiBuat(string $jenis): Action
    {
        [$label, $ikon, $warna] = match ($jenis) {
            'Masuk' => ['Uang masuk', Heroicon::OutlinedArrowDownTray, 'success'],
            'Keluar' => ['Uang keluar', Heroicon::OutlinedArrowUpTray, 'danger'],
            default => ['Pindah dana', Heroicon::OutlinedArrowsRightLeft, 'gray'],
        };

        return Action::make('buat'.$jenis)->label($label)->icon($ikon)->color($warna)
            ->visible(fn () => static::bolehUbah())
            ->modalHeading('Catat '.strtolower($label))->modalWidth('2xl')->modalSubmitActionLabel('Simpan')
            ->schema(static::isian($jenis))
            ->action(function (array $data, Action $action) use ($jenis) {
                try {
                    static::simpan($data, $jenis);
                } catch (\RuntimeException $e) {
                    Notification::make()->title('Belum tersimpan')->body($e->getMessage())->danger()->send();
                    $action->halt();
                }
                Notification::make()->title('Tercatat')->success()->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['cashAccount', 'categoryAccount', 'toAccount', 'user']))
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')->label('Tanggal')->date('j M Y')->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state) => CashTransaction::JENIS[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'Masuk' => 'success', 'Keluar' => 'danger', default => 'gray' }),
                TextColumn::make('description')->label('Keterangan')->searchable(['description', 'party'])->wrap()
                    ->description(fn (CashTransaction $r) => $r->party),
                TextColumn::make('kategori')->label('Kategori / tujuan')->wrap()
                    ->state(fn (CashTransaction $r) => $r->type === 'Pindah' ? '→ '.$r->toAccount?->name : $r->categoryAccount?->name),
                TextColumn::make('cashAccount.name')->label('Kas'),
                TextColumn::make('amount')->label('Jumlah')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state, CashTransaction $r) => ($r->type === 'Masuk' ? '+ ' : ($r->type === 'Keluar' ? '− ' : '')).'Rp '.number_format($state, 0, ',', '.'))
                    ->color(fn (CashTransaction $r) => match ($r->type) { 'Masuk' => 'success', 'Keluar' => 'danger', default => null })
                    ->summarize(\Filament\Tables\Columns\Summarizers\Summarizer::make()->label('Bersih')
                        ->using(fn ($query) => (int) (clone $query)->selectRaw("COALESCE(SUM(CASE WHEN type = 'Masuk' THEN amount WHEN type = 'Keluar' THEN -amount ELSE 0 END), 0) as n")->value('n'))
                        ->formatStateUsing(fn ($state) => Pembukuan::rp((int) $state))),
                TextColumn::make('bukti')->label('Bukti')->state(fn (CashTransaction $r) => count((array) $r->proofs) ?: null)->suffix(' file')->placeholder('-')->toggleable(),
                TextColumn::make('user.name')->label('Oleh')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('cash_account_id')->label('Kas')->options(fn () => Account::query()->kas()->pluck('name', 'id')),
                SelectFilter::make('category_account_id')->label('Kategori')->options(fn () => Account::query()->where(fn ($q) => $q->where('for_in', true)->orWhere('for_out', true))->orderBy('code')->pluck('name', 'id'))->searchable(),
                Filter::make('periode')->label('Periode')
                    ->schema([DatePicker::make('dari')->label('Dari')->native(false), DatePicker::make('sampai')->label('Sampai')->native(false)])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                        ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d))),
            ])
            ->recordActions([
                Action::make('ubah')->iconButton()->icon(Heroicon::OutlinedPencilSquare)->tooltip('Ubah')
                    ->visible(fn (CashTransaction $record) => static::canEdit($record))
                    ->modalHeading('Ubah catatan')->modalWidth('2xl')
                    ->fillForm(fn (CashTransaction $record) => $record->only(['date', 'amount', 'cash_account_id', 'category_account_id', 'to_account_id', 'description', 'party', 'proofs']))
                    ->schema(fn (CashTransaction $record) => static::isian($record->type))
                    ->action(function (array $data, CashTransaction $record, Action $action) {
                        try {
                            static::simpan($data, $record->type, $record);
                        } catch (\RuntimeException $e) {
                            Notification::make()->title('Belum tersimpan')->body($e->getMessage())->danger()->send();
                            $action->halt();
                        }
                        Notification::make()->title('Tersimpan')->success()->send();
                    }),
                Action::make('bukti')->iconButton()->icon(Heroicon::OutlinedPaperClip)->tooltip('Lihat bukti')
                    ->visible(fn (CashTransaction $record) => ! empty($record->proofs))
                    ->url(fn (CashTransaction $record) => route('admin.keuangan.bukti', ['transaksi' => $record->id, 'i' => 0]))->openUrlInNewTab(),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListCashTransactions::route('/')];
    }
}
