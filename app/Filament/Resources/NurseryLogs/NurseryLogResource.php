<?php

namespace App\Filament\Resources\NurseryLogs;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\NurseryBatches\NurseryBatchResource;
use App\Models\NurseryLog;
use App\Models\PlantProtocol;
use App\Support\Stok;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Semua catatan kegiatan pembibitan (hanya baca; catatan dibuat dari halaman batch). */
class NurseryLogResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pembibitan';

    protected static ?string $model = NurseryLog::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;
    protected static ?string $cluster = \App\Filament\Clusters\Pembibitan::class;


    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Jurnal kegiatan';

    protected static ?string $modelLabel = 'catatan kegiatan';

    protected static ?string $pluralModelLabel = 'Jurnal kegiatan';

    protected static ?string $slug = 'jurnal-pembibitan';

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['batch.protocol', 'items.item', 'user']))
            ->defaultSort('done_on', 'desc')
            ->columns([
                TextColumn::make('done_on')->label('Tanggal')->date('j M Y')->sortable(),
                TextColumn::make('batch.code')->label('Batch')->searchable()->weight('bold')
                    ->description(fn (NurseryLog $r) => $r->batch?->protocol?->nama_lengkap),
                TextColumn::make('activity')->label('Kegiatan')->badge()->color('gray')
                    ->description(fn (NurseryLog $r) => $r->stage_to ? '→ '.$r->stage_to : null),
                TextColumn::make('perubahan')->label('Bibit')->state(fn (NurseryLog $r) => collect([
                    $r->germinated_qty !== null ? 'tumbuh '.$r->germinated_qty : null,
                    $r->dead_qty ? 'mati '.$r->dead_qty : null,
                    $r->cull_qty ? 'afkir '.$r->cull_qty : null,
                ])->filter()->implode(' · ') ?: '-'),
                TextColumn::make('bahan')->label('Bahan')->wrap()->limit(60)
                    ->state(fn (NurseryLog $r) => $r->items->map(fn ($i) => $i->item?->name.' '.\App\Models\Item::angka($i->qty, 2).' '.$i->item?->unit)->implode(', ') ?: '-'),
                TextColumn::make('biaya')->label('Biaya')->visible($harga)->alignEnd()
                    ->state(fn (NurseryLog $r) => (float) $r->material_cost + (int) $r->labor_cost)
                    ->formatStateUsing(fn ($state) => $state > 0 ? 'Rp '.number_format($state, 0, ',', '.') : '-'),
                TextColumn::make('foto')->label('Foto')->state(fn (NurseryLog $r) => count((array) $r->photos) ?: null)->suffix(' foto')->placeholder('-')->toggleable(),
                TextColumn::make('user.name')->label('Oleh')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('activity')->label('Kegiatan')->options(PlantProtocol::KEGIATAN),
                SelectFilter::make('nursery_batch_id')->label('Batch')->relationship('batch', 'code')->searchable(),
                Filter::make('ada_foto')->label('Ada foto')->query(fn (Builder $query) => $query->whereNotNull('photos')->where('photos', '!=', '[]')),
            ])
            ->recordUrl(fn (NurseryLog $record) => NurseryBatchResource::getUrl('view', ['record' => $record->nursery_batch_id]));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListNurseryLogs::route('/')];
    }
}
