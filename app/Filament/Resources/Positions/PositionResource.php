<?php

namespace App\Filament\Resources\Positions;

use App\Filament\Concerns\Berizin;
use App\Filament\Forms\Components\Rupiah;
use App\Filament\Resources\Positions\Pages;
use App\Models\Division;
use App\Models\Position;
use BackedEnum;
use Filament\Actions\EditAction;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Jabatan: jenjang J1–J5, divisi, atasan, lingkup (pusat / tiap cabang), uraian tugas, target kerja, kisaran gaji (hanya sdm.gaji). */
class PositionResource extends Resource
{
    use Berizin;

    protected static string $izin = 'sdm';

    protected static ?string $model = Position::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?string $navigationLabel = 'Jabatan';

    protected static ?string $modelLabel = 'jabatan';

    protected static ?string $pluralModelLabel = 'Jabatan';

    protected static ?string $slug = 'sdm/jabatan';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        $gaji = (bool) auth()->user()?->can('sdm.gaji');

        return $schema->columns(1)->components([
            Section::make('Jabatan')->columns(3)->schema([
                TextInput::make('name')->label('Nama jabatan')->required()->maxLength(120)->columnSpan(2),
                TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true)->placeholder('KA-PRD'),
                Select::make('division_id')->label('Divisi')->relationship('division', 'name')->preload()->native(false)
                    ->createOptionForm([
                        TextInput::make('name')->label('Nama divisi')->required(),
                        TextInput::make('code')->label('Kode')->required()->maxLength(10)->unique('divisions', 'code'),
                    ])->helperText('Kosongkan untuk pimpinan atau Kepala Cabang.'),
                Select::make('level')->label('Jenjang')->options(Position::JENJANG)->required()->native(false),
                Select::make('scope')->label('Lingkup')->options(Position::LINGKUP)->default('pusat')->required()->native(false)
                    ->helperText('"Tiap cabang" = jabatan yang ada di setiap cabang.'),
                Select::make('parent_id')->label('Atasan')->searchable()->columnSpan(2)
                    ->options(fn (?Position $record) => Position::query()->when($record, fn ($q) => $q->whereKeyNot($record->id))->orderBy('sort')->get()
                        ->mapWithKeys(fn (Position $p) => [$p->id => $p->name.' ('.$p->level.($p->scope === 'cabang' ? ', cabang' : '').')'])->all()),
                TextInput::make('sort')->label('Urutan')->numeric()->default(0),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
            ]),
            Section::make('Tugas & target')->columns(2)->schema([
                Textarea::make('duties')->label('Uraian tugas')->rows(4),
                Textarea::make('kpi')->label('Target kerja (KPI)')->rows(4)->placeholder('Mis. produksi tepat jadwal ≥ 95%, batch lolos uji ≥ 98%'),
            ]),
            Section::make('Kisaran gaji')->columns(2)->visible($gaji)->description('Hanya terlihat oleh Owner dan Superadmin.')->schema([
                Rupiah::make('salary_min')->label('Gaji terendah')->prefix('Rp')->minValue(0),
                Rupiah::make('salary_max')->label('Gaji tertinggi')->prefix('Rp')->minValue(0),
            ]),
            Section::make('Pemegang')->visibleOn(['view', 'edit'])->schema([
                Placeholder::make('pemegang_tampil')->hiddenLabel()
                    ->content(fn (?Position $record) => $record ? (static::daftarPemegang($record) ?: 'Belum ada yang memegang jabatan ini.') : '-'),
            ]),
        ]);
    }

    public static function daftarPemegang(Position $p): string
    {
        return $p->pemegang()->map(fn ($x) => $x['orang']->name.' · '.$x['orang']->branch?->name.($x['rangkap'] ? ' (rangkap)' : ''))->implode("\n");
    }

    public static function kartu($record): array
    {
        $pem = $record->pemegang();

        return [
            'atas' => trim(($record->division?->name ?? ($record->scope === 'cabang' ? 'Cabang' : 'Pimpinan')).' · '.$record->level, ' ·'),
            'judul' => $record->name,
            'sub' => $record->parent ? 'Atasan: '.$record->parent->name : 'Jabatan tertinggi',
            'lencana' => [
                $pem->isEmpty() ? ['Belum terisi', 'warning'] : [$pem->count().' orang', 'success'],
                $record->scope === 'cabang' ? ['Tiap cabang', 'info'] : null,
            ],
            'meta' => [$pem->pluck('orang.name')->take(3)->implode(', ') ?: null],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['division', 'parent']))
            ->columns([
                TextColumn::make('name')->label('Jabatan')->searchable(['name', 'code'])->weight('bold')->description(fn ($record) => $record->code),
                TextColumn::make('division.name')->label('Divisi')->placeholder('-'),
                TextColumn::make('level')->label('Jenjang')->badge()->color('gray'),
                TextColumn::make('parent.name')->label('Atasan')->placeholder('-'),
                TextColumn::make('scope')->label('Lingkup')->formatStateUsing(fn ($state) => Position::LINGKUP[$state] ?? $state),
                TextColumn::make('pemegang')->label('Pemegang')->wrap()
                    ->state(fn ($record) => $record->pemegang()->pluck('orang.name')->implode(', ') ?: 'Belum terisi'),
            ])
            ->filters([
                SelectFilter::make('division_id')->label('Divisi')->relationship('division', 'name'),
                SelectFilter::make('level')->label('Jenjang')->options(Position::JENJANG),
                SelectFilter::make('scope')->label('Lingkup')->options(Position::LINGKUP),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('sort')
            ->paginated([50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPositions::route('/'),
            'create' => Pages\CreatePosition::route('/create'),
            'view' => Pages\ViewPosition::route('/{record}'),
            'edit' => Pages\EditPosition::route('/{record}/edit'),
        ];
    }
}
