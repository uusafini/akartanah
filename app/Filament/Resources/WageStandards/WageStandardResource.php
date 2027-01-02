<?php

namespace App\Filament\Resources\WageStandards;

use App\Filament\Forms\Components\Rupiah;
use App\Filament\Resources\WageStandards\Pages;
use App\Models\WageStandard;
use App\Support\Rupiah as Rp;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/** Standar tunjangan per tahun (makan, transport, komunikasi, jabatan, operasional per jenjang/jabatan) + aturan loyalitas. Hanya sdm.gaji. */
class WageStandardResource extends Resource
{
    protected static ?string $model = WageStandard::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?string $navigationLabel = 'Standar tunjangan';

    protected static ?string $modelLabel = 'standar tunjangan';

    protected static ?string $pluralModelLabel = 'Standar tunjangan';

    protected static ?string $slug = 'sdm/standar-tunjangan';

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'year';

    public static function getBreadcrumb(): string
    {
        return 'Standar tunjangan';
    }

    public static function boleh(): bool
    {
        return (bool) auth()->user()?->can('sdm.gaji');
    }

    public static function canViewAny(): bool
    {
        return static::boleh();
    }

    public static function canCreate(): bool
    {
        return static::boleh();
    }

    public static function canEdit(Model $record): bool
    {
        return static::boleh();
    }

    public static function canDelete(Model $record): bool
    {
        return static::boleh() && WageStandard::berlaku()?->isNot($record);
    }

    public static function form(Schema $schema): Schema
    {
        $uang = fn (string $k) => Rupiah::make($k)->hiddenLabel()->minValue(0)->default(0)->placeholder('0');

        return $schema->columns(1)->components([
            Section::make('Tahun berlaku')->columns(3)->schema([
                TextInput::make('year')->label('Tahun')->required()->numeric()->minValue(2020)->maxValue(2100)->unique(ignoreRecord: true)
                    ->default(fn () => (int) (WageStandard::max('year') ?? date('Y') - 1) + 1)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $set, $get) => $get('effective_from') ? null : $set('effective_from', $state.'-01-01')),
                DatePicker::make('effective_from')->label('Mulai berlaku')->required()->native(false)->displayFormat('j M Y')
                    ->default(fn () => ((int) (WageStandard::max('year') ?? date('Y') - 1) + 1).'-01-01')
                    ->helperText('Standar yang dipakai = tahun terakhir yang sudah mulai berlaku.'),
                Textarea::make('notes')->label('Catatan / dasar keputusan')->rows(1)->placeholder('mis. SK Direksi No. …'),
            ]),
            Section::make('Tunjangan per jenjang')
                ->description('Angka per bulan; untuk makan/transportasi yang dihitung per hari hadir, isi nominal per hari. Tunjangan jabatan karyawan diambil dari jabatan utamanya: kalau ada baris untuk jabatan itu dipakai, kalau tidak pakai baris jenjangnya.')
                ->schema([
                    \Filament\Schemas\Components\Grid::make(4)->schema([
                        Select::make('meal_basis')->label('Tunjangan makan dihitung')->options(WageStandard::BASIS)->default('bulan')->required()->native(false)->live(),
                        Select::make('transport_basis')->label('Tunjangan transportasi dihitung')->options(WageStandard::BASIS)->default('bulan')->required()->native(false)->live(),
                        TextInput::make('work_days')->label('Perkiraan hari hadir / bulan')->numeric()->minValue(1)->maxValue(31)->default(26)->suffix('hari')
                            ->visible(fn (Get $get) => $get('meal_basis') === 'hari' || $get('transport_basis') === 'hari')
                            ->helperText('Untuk perkiraan; saat penggajian memakai absensi.'),
                        Toggle::make('daily_workers')->label('Berlaku juga untuk karyawan harian & borongan')->inline(false),
                    ]),
                    Repeater::make('rows')->hiddenLabel()->relationship()->orderColumn('sort')->addActionLabel('Tambah baris jenjang / jabatan')->defaultItems(0)
                        ->table([
                            TableColumn::make('Berlaku untuk')->width('24%')->markAsRequired(),
                            TableColumn::make('Makan')->width('15%'),
                            TableColumn::make('Transportasi')->width('15%'),
                            TableColumn::make('Komunikasi')->width('15%'),
                            TableColumn::make('Jabatan')->width('15%'),
                            TableColumn::make('Operasional')->width('15%'),
                        ])
                        ->schema([
                            Select::make('target')->hiddenLabel()->required()->native(false)->searchable()->options(fn () => WageStandard::pilihanTarget())
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                            $uang('meal'), $uang('transport'), $uang('communication'), $uang('position_pay'), $uang('operational'),
                        ]),
                ]),
            Section::make('Loyalitas')->description('Dihitung otomatis dari masa kerja (tanggal masuk karyawan).')->columns(3)->schema([
                Rupiah::make('loyalty_amount')->label('Kenaikan per tahun')->prefix('Rp')->minValue(0)->default(50000)->live(onBlur: true),
                TextInput::make('loyalty_start_year')->label('Mulai tahun ke-')->numeric()->minValue(1)->maxValue(30)->default(2)->required()->live(onBlur: true)
                    ->helperText('Tahun ke-2 = setelah genap 1 tahun bekerja.'),
                Rupiah::make('loyalty_max')->label('Batas maksimal (opsional)')->prefix('Rp')->minValue(0)->live(onBlur: true)->placeholder('Tanpa batas'),
                Placeholder::make('simulasi')->label('Contoh')->columnSpanFull()->content(function (Get $get) {
                    $s = new WageStandard(['loyalty_amount' => Rp::angka($get('loyalty_amount')), 'loyalty_start_year' => (int) ($get('loyalty_start_year') ?: 2),
                        'loyalty_max' => Rp::angka($get('loyalty_max')) ?: null]);
                    $sel = collect(range(1, 8))->map(fn ($k) => '<div class="at-loy"><span>Tahun ke-'.$k.'</span><b>'.($s->loyalitas($k - 1) ? 'Rp '.number_format($s->loyalitas($k - 1), 0, ',', '.') : '–').'</b></div>')->implode('');

                    return new HtmlString('<div class="at-loy-grid">'.$sel.'</div>');
                }),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (WageStandard $record) => static::getUrl('edit', ['record' => $record]))
            ->modifyQueryUsing(fn ($query) => $query->withCount('rows'))
            ->columns([
                TextColumn::make('year')->label('Tahun')->weight('bold')->sortable()
                    ->description(fn (WageStandard $record) => WageStandard::berlaku()?->is($record) ? 'Berlaku sekarang' : ($record->effective_from->isFuture() ? 'Akan berlaku' : 'Lama')),
                TextColumn::make('effective_from')->label('Mulai berlaku')->date('j M Y'),
                TextColumn::make('rows_count')->label('Baris')->suffix(' jenjang/jabatan'),
                TextColumn::make('loyalty_amount')->label('Loyalitas')
                    ->formatStateUsing(fn ($state, WageStandard $record) => 'Rp '.number_format((int) $state, 0, ',', '.').' / tahun, mulai tahun ke-'.$record->loyalty_start_year),
                TextColumn::make('notes')->label('Catatan')->limit(30)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('salin')->label('Salin ke tahun berikutnya')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                    ->visible(fn (WageStandard $record) => ! WageStandard::where('year', $record->year + 1)->exists())
                    ->requiresConfirmation()->modalHeading(fn (WageStandard $record) => 'Salin standar '.$record->year.' ke '.($record->year + 1).'?')
                    ->modalDescription('Semua angka disalin apa adanya, lalu kamu bisa menyesuaikan kenaikannya.')
                    ->action(function (WageStandard $record) {
                        $baru = $record->replicate(['rows_count'])->fill(['year' => $record->year + 1, 'effective_from' => ($record->year + 1).'-01-01', 'notes' => null]);
                        $baru->save();
                        foreach ($record->rows as $r) {
                            $baru->rows()->create($r->only(['target', 'meal', 'transport', 'communication', 'position_pay', 'operational', 'sort']));
                        }
                        Notification::make()->success()->title('Standar '.$baru->year.' dibuat')->send();

                        return redirect(static::getUrl('edit', ['record' => $baru]));
                    }),
                EditAction::make(),
            ])
            ->defaultSort('year', 'desc')
            ->emptyStateHeading('Belum ada standar tunjangan')->emptyStateDescription('Buat standar untuk tahun ini, lalu isi tunjangan per jenjang.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWageStandards::route('/'),
            'create' => Pages\CreateWageStandard::route('/create'),
            'edit' => Pages\EditWageStandard::route('/{record}/edit'),
        ];
    }
}
