<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages;
use App\Models\ActivityLog;
use App\Support\Aktivitas;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Log aktivitas: hanya baca, untuk Superadmin dan Owner. */
class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Log aktivitas';

    protected static ?string $modelLabel = 'catatan aktivitas';

    protected static ?string $pluralModelLabel = 'Log aktivitas';

    protected static ?string $slug = 'log-aktivitas';

    public static function canViewAny(): bool { return (bool) auth()->user()?->can('log.lihat'); }
    public static function canView(Model $record): bool { return static::canViewAny(); }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $n = ActivityLog::query()->where('event', 'login_gagal')->where('created_at', '>=', now()->subDay())->count();

        return $n >= 3 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string { return 'danger'; }

    public static function getNavigationBadgeTooltip(): ?string { return 'Login gagal dalam 24 jam terakhir'; }

    public static function warnaAksi(string $e): string
    {
        return match ($e) { 'buat' => 'success', 'ubah' => 'info', 'hapus' => 'danger', 'aksi' => 'warning', 'login_gagal' => 'danger', default => 'gray' };
    }

    /** Tautan ke data yang tercatat, bila masih ada dan punya halaman. */
    public static function tautanData(ActivityLog $r): ?string
    {
        if (! $r->subject_type || ! $r->subject_id || $r->event === 'hapus') {
            return null;
        }
        try {
            $kelas = \Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($r->subject_type) ?? $r->subject_type;
            $res = Filament::getModelResource($kelas);
            if (! $res || ! $kelas::query()->whereKey($r->subject_id)->exists()) {
                return null;
            }
            foreach (['view', 'edit'] as $hal) {
                if ($res::hasPage($hal)) {
                    return $res::getUrl($hal, ['record' => $r->subject_id]);
                }
            }
        } catch (\Throwable) {
        }

        return null;
    }

    public static function ringkasan(ActivityLog $r): string
    {
        if ($r->event === 'ubah' && $r->changes) {
            $bagian = collect($r->changes)->take(2)->map(fn ($v, $k) => Aktivitas::labelKolom($k).': '.self::pendek($v[0]).' → '.self::pendek($v[1]));
            $sisa = count($r->changes) - 2;

            return $bagian->implode(' · ').($sisa > 0 ? " · +{$sisa} lainnya" : '');
        }
        if ($r->event === 'login_gagal') {
            return 'Email: '.($r->changes['email'][1] ?? '-');
        }

        return $r->description ?? (['buat' => 'Data baru dibuat', 'hapus' => 'Data dihapus'][$r->event] ?? '');
    }

    private static function pendek(mixed $v): string
    {
        $v = $v === null || $v === '' ? '(kosong)' : (string) $v;

        return mb_strlen($v) > 40 ? mb_substr($v, 0, 38).'…' : $v;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([View::make('filament.log.detail')->columnSpanFull()]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100])
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y, H:i')->sortable()->description(fn (ActivityLog $r) => $r->created_at->diffForHumans()),
                TextColumn::make('user_name')->label('Pengguna')->searchable()->placeholder('Tidak dikenal')
                    ->description(fn (ActivityLog $r) => $r->user_role),
                TextColumn::make('event')->label('Aksi')->badge()->formatStateUsing(fn ($state) => ActivityLog::AKSI[$state] ?? $state)
                    ->color(fn ($state) => static::warnaAksi($state)),
                TextColumn::make('module')->label('Modul')->searchable()->toggleable(),
                TextColumn::make('subject_label')->label('Data')->searchable()->wrap()->placeholder('-')
                    ->url(fn (ActivityLog $r) => static::tautanData($r))->color(fn (ActivityLog $r) => static::tautanData($r) ? 'primary' : null),
                TextColumn::make('ringkasan')->label('Ringkasan')->state(fn (ActivityLog $r) => static::ringkasan($r))->wrap()->limit(110)
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")->orWhere('changes', 'like', "%{$search}%"))),
                TextColumn::make('ip')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('user_id')->label('Pengguna')->options(fn () => \App\Models\User::query()->orderBy('name')->pluck('name', 'id'))->searchable(),
                SelectFilter::make('module')->label('Modul')->options(fn () => ActivityLog::query()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module', 'module')->all()),
                SelectFilter::make('event')->label('Aksi')->options(ActivityLog::AKSI),
                Filter::make('periode')->label('Periode')
                    ->schema([DatePicker::make('dari')->label('Dari')->native(false), DatePicker::make('sampai')->label('Sampai')->native(false)])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['sampai'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()->iconButton()->slideOver()->modalHeading(fn (ActivityLog $r) => (ActivityLog::AKSI[$r->event] ?? $r->event).' · '.($r->module ?? ''))])
            ->recordAction('view');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListActivityLogs::route('/')];
    }
}
