<?php

namespace App\Filament\Resources\Branches;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Branches\Pages;
use App\Models\Branch;
use App\Models\Employee;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Cabang: Kantor Pusat dan cabang operasional. Tiap lokasi gudang terikat ke satu cabang; laba rugi dihitung per cabang. */
class BranchResource extends Resource
{
    use Berizin;

    protected static string $izin = 'sdm';

    protected static ?string $model = Branch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?string $navigationLabel = 'Cabang';

    protected static ?string $modelLabel = 'cabang';

    protected static ?string $pluralModelLabel = 'Cabang';

    protected static ?string $slug = 'sdm/cabang';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    /** Cabang yang masih punya transaksi tidak boleh dihapus; cukup dinonaktifkan. */
    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && $record->type !== 'Pusat' && ! $record->warehouses()->exists()
            && ! \Illuminate\Support\Facades\DB::table('journals')->where('branch_id', $record->id)->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Cabang')->columns(3)->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(120)->columnSpan(2)->placeholder('Cabang Bandung'),
                TextInput::make('code')->label('Kode')->required()->maxLength(10)->unique(ignoreRecord: true)->placeholder('BDG')
                    ->helperText('Dipakai di laporan dan nomor dokumen cabang.'),
                Select::make('type')->label('Jenis')->options(['Pusat' => 'Kantor Pusat', 'Cabang' => 'Cabang'])->default('Cabang')->required()->native(false),
                CheckboxList::make('functions')->label('Fungsi')->options(Branch::FUNGSI)->columns(3)->columnSpan(2),
                Textarea::make('address')->label('Alamat')->rows(2)->columnSpan(2),
                \App\Filament\Forms\Components\Telepon::make('phone')->label('Telepon / WA'),
                Select::make('head_employee_id')->label('Kepala cabang')->searchable()
                    ->options(fn () => Employee::query()->where('status', 'Aktif')->orderBy('name')->pluck('name', 'id')->all())
                    ->placeholder('Belum ditunjuk (dipegang Direktur)'),
                TextInput::make('sort')->label('Urutan')->numeric()->default(0),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
            ]),
            Section::make('Isi cabang')->visibleOn(['view', 'edit'])->columns(2)->schema([
                Placeholder::make('gudang')->label('Lokasi / gudang')
                    ->content(fn (?Branch $record) => $record?->warehouses()->pluck('name')->implode(', ') ?: 'Belum ada lokasi. Tambahkan di Gudang › Lokasi.'),
                Placeholder::make('orang')->label('Karyawan aktif')
                    ->content(fn (?Branch $record) => ($n = $record?->employees()->where('status', 'Aktif')->count()) ? $n.' orang' : 'Belum ada'),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'atas' => ($record->type === 'Pusat' ? 'Kantor Pusat' : 'Cabang').' · '.$record->code,
            'judul' => $record->name,
            'sub' => $record->address,
            'lencana' => [
                [$record->is_active ? 'Aktif' : 'Nonaktif', $record->is_active ? 'success' : 'gray'],
                ...collect((array) $record->functions)->map(fn ($f) => [Branch::FUNGSI[$f] ?? $f, 'gray'])->all(),
            ],
            'meta' => [
                'Kepala: '.($record->head?->name ?? 'belum ditunjuk'),
                $record->warehouses()->count().' lokasi', $record->employees()->where('status', 'Aktif')->count().' karyawan',
            ],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')->label('Cabang')->weight('bold')->description(fn ($record) => $record->code)->searchable(),
                TextColumn::make('type')->label('Jenis')->badge()->color(fn ($state) => $state === 'Pusat' ? 'primary' : 'gray'),
                TextColumn::make('functions')->label('Fungsi')->state(fn ($record) => collect((array) $record->functions)->map(fn ($f) => Branch::FUNGSI[$f] ?? $f)->implode(', ')),
                TextColumn::make('head.name')->label('Kepala')->placeholder('Belum ditunjuk'),
                TextColumn::make('warehouses_count')->label('Lokasi')->counts('warehouses'),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('sort');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBranches::route('/'),
            'create' => Pages\CreateBranch::route('/create'),
            'view' => Pages\ViewBranch::route('/{record}'),
            'edit' => Pages\EditBranch::route('/{record}/edit'),
        ];
    }
}
