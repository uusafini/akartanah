<?php

namespace App\Filament\Resources\Productions;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Batches\BatchResource;
use App\Filament\Resources\Productions\Pages\CreateProduction;
use App\Filament\Resources\Productions\Pages\EditProduction;
use App\Filament\Resources\Productions\Pages\ListProductions;
use App\Models\Item;
use App\Models\Production;
use App\Models\Recipe;
use App\Models\Warehouse;
use App\Support\Stok;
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
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ProductionResource extends Resource
{
    use Berizin;

    protected static string $izin = 'produksi';

    protected static ?string $model = Production::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static ?string $cluster = \App\Filament\Clusters\Produksi::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'produksi';

    protected static ?string $pluralModelLabel = 'Produksi';

    protected static ?string $recordTitleAttribute = 'number';

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && $record->status === 'Rencana';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Production::query()->where('status', 'Berjalan')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string { return 'Produksi berjalan'; }

    private static function resep(?int $id): ?Recipe
    {
        return $id ? Recipe::query()->with('item')->find($id) : null;
    }

    public static function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();
        $kunci = fn (?Production $record) => $record && ! $record->bisaDiubah();

        return $schema->columns(1)->components([
            Section::make('Produksi')->columns(3)->disabled($kunci)
                ->description(fn (?Production $record) => $record && ! $record->bisaDiubah() ? 'Produksi sudah '.strtolower($record->status).'; rencana tidak bisa diubah.' : null)
                ->schema([
                    Select::make('recipe_id')->label('Resep')->required()->searchable()->live()->columnSpan(2)
                        ->default(fn () => request()->integer('resep') ?: null)
                        ->options(fn () => Recipe::query()->where('is_active', true)->with('item')->get()->sortBy('item.name')
                            ->mapWithKeys(fn (Recipe $r) => [$r->id => $r->item?->name.' · '.$r->name]))
                        ->afterStateUpdated(function ($state, Get $get, Set $set) {
                            $r = static::resep($state);
                            if ($r) {
                                $set('target_qty', (float) $r->output_qty);
                                $set('extra_cost', (int) $r->extra_cost);
                            }
                        }),
                    Select::make('warehouse_id')->label('Gudang')->required()->native(false)
                        ->options(fn () => Warehouse::query()->where('is_active', true)->pluck('name', 'id'))
                        ->default(fn () => Warehouse::query()->where('is_active', true)->value('id')),
                    DatePicker::make('produced_on')->label('Tanggal')->default(today())->required()->native(false),
                    TextInput::make('target_qty')->label('Target hasil')->numeric()->required()->gt(0)->live(onBlur: true)
                        ->default(fn () => request('target') ? (float) request('target') : (static::resep(request()->integer('resep') ?: null)?->output_qty ?? null))
                        ->suffix(fn (Get $get) => static::resep($get('recipe_id'))?->item?->unit)
                        ->afterStateUpdated(function ($state, Get $get, Set $set) {
                            $r = static::resep($get('recipe_id'));
                            if ($r && (float) $r->output_qty > 0) {
                                $set('extra_cost', (int) round((int) $r->extra_cost * (float) $state / (float) $r->output_qty));
                            }
                        }),
                    \App\Filament\Forms\Components\Rupiah::make('extra_cost')->label('Biaya tambahan (Rp)')->numeric()->minValue(0)->default(0)->visible($harga)
                        ->helperText('Dari tarif resep, disesuaikan dengan target. Bisa diubah.'),
                    Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                ]),
            Section::make('Cara produksi')->visibleOn('edit')->collapsible()
                ->description('Patokan tim dari resep. Cetak lembar kerja untuk dibawa ke area produksi.')
                ->schema([
                    Placeholder::make('cara_produksi')->hiddenLabel()->content(fn (?Production $record) => $record ? static::caraProduksi($record) : null),
                ]),
            Section::make('Kebutuhan bahan')->visibleOn('edit')->schema([
                Placeholder::make('tabel_bahan')->hiddenLabel()->content(fn (?Production $record) => $record ? static::tabelBahan($record) : null),
            ]),
            Section::make('Hasil')->visibleOn('edit')->columns(4)
                ->visible(fn (?Production $record) => $record && $record->status !== 'Rencana')
                ->schema([
                    Placeholder::make('status_tampil')->label('Status')->content(fn (?Production $record) => $record?->status),
                    Placeholder::make('batch_tampil')->label('Batch Kartu Mutu')
                        ->content(fn (?Production $record) => $record?->batch
                            ? new HtmlString('<a class="underline" href="'.e(BatchResource::getUrl('edit', ['record' => $record->batch])).'">'.e($record->batch->code).'</a> · '.e($record->batch->status))
                            : 'Tidak ada (barang hasil belum punya kode lini dan kode produk)'),
                    Placeholder::make('hasil_tampil')->label('Hasil nyata')
                        ->content(fn (?Production $record) => $record?->actual_qty !== null ? Item::angka($record->actual_qty).' '.$record->item?->unit.($record->is_held ? ' · tertahan menunggu uji' : '') : '-'),
                    Placeholder::make('hpp_tampil')->label('HPP per unit')->visible($harga)
                        ->content(fn (?Production $record) => $record?->unit_cost !== null ? 'Rp '.Item::angka($record->unit_cost, 2) : '-'),
                    Placeholder::make('asal_curah')->label('Dikemas dari')->columnSpanFull()
                        ->visible(fn (?Production $record) => (bool) $record?->parent_id)
                        ->content(fn (?Production $record) => $record?->parent ? new HtmlString('<a class="underline" href="'.e(static::getUrl('edit', ['record' => $record->parent])).'">'.e($record->parent->number).'</a> · '.e($record->parent->item?->name)) : '-'),
                    Placeholder::make('hasil_kemas')->label('Hasil kemas')->columnSpanFull()
                        ->visible(fn (?Production $record) => $record && $record->children()->exists())
                        ->content(fn (?Production $record) => $record ? static::daftarKemas($record) : null),
                ]),
        ]);
    }

    /** Langkah kerja dari resep, tampil di halaman produksi. */
    public static function caraProduksi(Production $p): HtmlString
    {
        $r = $p->recipe;
        $langkah = array_values(array_filter((array) $r?->steps, fn ($l) => filled($l['judul'] ?? null)));
        if (! $langkah) {
            return new HtmlString('<p style="font-size:14px;opacity:.75">Resep ini belum punya langkah kerja. Isi di Produksi › Resep › tab Cara produksi.</p>');
        }
        $html = '<ol class="at-langkah">';
        foreach ($langkah as $i => $l) {
            $html .= '<li><div class="at-langkah-kepala"><b>'.e($l['judul']).'</b>'
                .(filled($l['menit'] ?? null) ? '<span>'.e($l['menit']).' menit</span>' : '')
                .(! empty($l['cek']) ? '<span class="cek">Titik cek mutu</span>' : '').'</div>'
                .(filled($l['instruksi'] ?? null) ? '<p>'.nl2br(e($l['instruksi'])).'</p>' : '').'</li>';
        }
        $html .= '</ol>';
        if (filled($r->quality_check)) {
            $html .= '<div class="at-langkah-mutu"><b>Standar hasil:</b> '.nl2br(e($r->quality_check)).'</div>';
        }
        if (filled($r->notes)) {
            $html .= '<div class="at-langkah-catatan"><b>Catatan:</b> '.nl2br(e($r->notes)).'</div>';
        }

        return new HtmlString($html);
    }

    public static function tabelBahan(Production $p): HtmlString
    {
        $baris = '';
        $selesai = $p->status === 'Selesai';
        foreach ($p->kecukupan() as $k) {
            $kurang = ! $selesai && $k['kurang'] > 0;
            $comp = $p->components->firstWhere('item_id', $k['item']->id);
            $baris .= '<tr style="border-top:1px solid rgba(128,128,128,.2)">'
                .'<td style="padding:8px 6px">'.e($k['item']->code.' · '.$k['item']->name).'</td>'
                .'<td style="padding:8px 6px;text-align:right">'.e(Item::angka($comp?->planned_qty)).' '.e($k['item']->unit).'</td>'
                .'<td style="padding:8px 6px;text-align:right">'.($comp?->actual_qty !== null ? e(Item::angka($comp->actual_qty)).' '.e($k['item']->unit) : '-').'</td>'
                .($selesai ? '' : '<td style="padding:8px 6px;text-align:right'.($kurang ? ';color:#b42318;font-weight:600' : '').'">'.e(Item::angka($k['ada'])).' '.e($k['item']->unit)
                    .($kurang ? ' (kurang '.e(Item::angka($k['kurang'])).')' : '')
                    .($kurang && ($sub = static::resepUtama($k['item'])) ? '<br><a class="underline" style="font-weight:500" href="'.e(static::getUrl('create', ['resep' => $sub->id, 'target' => static::targetUntuk($sub, $k['kurang'])])).'">Buat '.e($k['item']->name).' dulu</a>' : '')
                    .'</td>')
                .'</tr>';
        }

        return new HtmlString('<table style="width:100%;font-size:14px;border-collapse:collapse"><thead><tr style="text-align:left;opacity:.7">'
            .'<th style="padding:6px">Bahan</th><th style="padding:6px;text-align:right">Rencana</th><th style="padding:6px;text-align:right">Terpakai</th>'
            .($selesai ? '' : '<th style="padding:6px;text-align:right">Stok di gudang</th>').'</tr></thead><tbody>'.$baris.'</tbody></table>');
    }

    /** Resep utama untuk barang buatan sendiri (resep bertingkat). */
    public static function resepUtama(Item $item): ?Recipe
    {
        return $item->bisaDiproduksi()
            ? Recipe::query()->where('item_id', $item->id)->where('is_active', true)->orderByDesc('is_default')->first()
            : null;
    }

    /** Target produksi yang cukup untuk menutup kekurangan (dibulatkan ke atas ke kelipatan hasil resep). */
    public static function targetUntuk(Recipe $r, float $kurang): float
    {
        $sekali = max(0.001, (float) $r->output_qty);

        return round(ceil($kurang / $sekali) * $sekali, 3);
    }

    public static function daftarKemas(Production $p): HtmlString
    {
        $baris = $p->children()->with('item')->get()->map(fn (Production $c) => '<li><a class="underline" href="'.e(static::getUrl('edit', ['record' => $c])).'">'.e($c->number).'</a> · '
            .e(Item::angka($c->actual_qty ?? $c->target_qty)).' × '.e($c->item?->name).' · '.e($c->status).'</li>')->implode('');

        return new HtmlString('<ul style="font-size:14px;line-height:1.8">'.$baris.'</ul><p style="font-size:13px;opacity:.75">Sisa curah belum dikemas: '
            .e(Item::angka($p->sisaCurah())).' '.e($p->item?->unit).'</p>');
    }

    public static function aksiKemas(): Action
    {
        return Action::make('kemas')->label('Kemas ke ukuran jual')->icon(Heroicon::OutlinedArchiveBox)->color('primary')
            ->visible(fn (Production $record) => static::bolehUbah() && $record->status === 'Selesai' && $record->sisaCurah() > 0 && $record->resepKemas()->isNotEmpty())
            ->modalHeading(fn (Production $record) => 'Kemas '.$record->item?->name)->modalSubmitActionLabel('Kemas sekarang')
            ->modalDescription(fn (Production $record) => 'Sisa curah '.Item::angka($record->sisaCurah()).' '.$record->item?->unit
                .($record->batch ? ' · batch '.$record->batch->code.' dipakai juga untuk semua kemasan, tanpa uji ulang.' : '.')
                .' Isi jumlah per ukuran; kemasan dan curah langsung keluar dari stok dan hasilnya masuk stok.')
            ->schema(fn (Production $record) => [
                DatePicker::make('tanggal')->label('Tanggal kemas')->default(today())->required()->native(false)->maxDate(today()),
                ...$record->resepKemas()->map(function (Recipe $r) use ($record) {
                    $isi = (float) $r->output_qty > 0 ? (float) $r->components->where('role', 'bahan')->where('item_id', $record->item_id)->sum('qty') / (float) $r->output_qty : 0;

                    return TextInput::make('r_'.$r->id)->label($r->item?->name)->numeric()->integer()->minValue(0)->default(0)
                        ->suffix($r->item?->unit)
                        ->helperText('Tiap unit memakai '.Item::angka($isi, 2).' '.$record->item?->unit.' curah · resep '.$r->name);
                })->values()->all(),
            ])
            ->action(function (Production $record, array $data, Action $action) {
                $baris = [];
                $butuh = 0.0;
                foreach ($record->resepKemas() as $r) {
                    $n = (float) ($data['r_'.$r->id] ?? 0);
                    if ($n > 0) {
                        $baris[$r->id] = $n;
                        $butuh += (float) $r->output_qty > 0 ? $n * (float) $r->components->where('role', 'bahan')->where('item_id', $record->item_id)->sum('qty') / (float) $r->output_qty : 0;
                    }
                }
                if ($butuh > $record->sisaCurah() + 0.0005) {
                    Notification::make()->danger()->title('Curah tidak cukup')
                        ->body('Butuh '.Item::angka($butuh).' '.$record->item?->unit.', sisa curah '.Item::angka($record->sisaCurah()).' '.$record->item?->unit.'.')->send();
                    $action->halt();
                }
                try {
                    $hasil = $record->kemas($baris, $data['tanggal']);
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title('Belum bisa dikemas')->body($e->getMessage())->send();
                    $action->halt();
                }
                Notification::make()->success()->title('Selesai dikemas')
                    ->body(collect($hasil)->map(fn ($p) => Item::angka($p->actual_qty).' × '.$p->item?->name)->implode(', ')
                        .($record->batch ? ' · batch '.$record->batch->code.($record->batch->status !== 'Lolos' ? ' (tertahan sampai Lolos uji)' : '') : ''))->send();
            });
    }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item', 'batch', 'recipe', 'parent']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('number')->label('Nomor')->searchable()->weight('bold'),
                TextColumn::make('produced_on')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('item.name')->label('Hasil')->wrap()
                    ->description(fn (Production $r) => $r->parent_id ? 'Kemas dari '.$r->parent?->number : $r->recipe?->name),
                TextColumn::make('target_qty')->label('Target / hasil')->alignEnd()
                    ->formatStateUsing(fn ($state, Production $r) => Item::angka($state).($r->actual_qty !== null ? ' / '.Item::angka($r->actual_qty) : '').' '.$r->item?->unit),
                TextColumn::make('batch.code')->label('Batch')->placeholder('-')
                    ->description(fn (Production $r) => $r->batch?->status),
                TextColumn::make('unit_cost')->label('HPP')->visible($harga)->alignEnd()
                    ->formatStateUsing(fn ($state) => $state !== null ? 'Rp '.Item::angka($state, 2) : '-'),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'Selesai' => 'success', 'Berjalan' => 'warning', 'Batal' => 'gray', default => 'info',
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options(Production::STATUS),
                SelectFilter::make('item_id')->label('Hasil')->relationship('item', 'name', fn ($query) => $query->whereIn('flow', Item::ALUR_RESEP)),
            ])
            ->recordActions([EditAction::make()->label(fn (Production $r) => $r->bisaDiubah() ? 'Ubah' : 'Lihat')]);
    }

    public static function aksiMulai(): Action
    {
        return Action::make('mulai')->label('Mulai produksi')->icon(Heroicon::OutlinedPlay)->color('warning')
            ->visible(fn (Production $record) => static::bolehUbah() && $record->status === 'Rencana')
            ->requiresConfirmation()
            ->modalDescription(function (Production $record) {
                $kurang = collect($record->kecukupan())->filter(fn ($k) => $k['kurang'] > 0);
                $batch = $record->source_batch_id
                    ? 'Memakai batch curah '.$record->sourceBatch?->code.' (tanpa uji ulang).'
                    : ($record->item?->batch_line && $record->item?->batch_code
                    ? 'Nomor batch Kartu Mutu dibuat otomatis dan hasilnya tertahan sampai batch Lolos uji.'
                    : 'Barang hasil belum punya kode lini dan kode produk, jadi tidak dibuatkan batch Kartu Mutu.');

                return ($kurang->isNotEmpty() ? 'Perhatian: stok '.$kurang->map(fn ($k) => $k['item']->name)->implode(', ').' belum cukup. ' : '').$batch;
            })
            ->schema([DatePicker::make('tanggal')->label('Tanggal mulai')->default(today())->required()->native(false)])
            ->action(function (Production $record, array $data) {
                $record->mulai($data['tanggal']);
                $record->refresh();
                Notification::make()->success()->title('Produksi dimulai'.($record->batch ? ' · batch '.$record->batch->code : ''))->send();
            });
    }

    public static function aksiSelesai(): Action
    {
        return Action::make('selesai')->label('Selesaikan')->icon(Heroicon::OutlinedCheckCircle)->color('success')
            ->visible(fn (Production $record) => static::bolehUbah() && $record->status === 'Berjalan')
            ->modalHeading(fn (Production $record) => 'Selesaikan '.$record->number)
            ->modalDescription('Isi hasil nyata dan bahan yang benar-benar terpakai. Bahan keluar dari stok dan hasil masuk dengan HPP dari pemakaian nyata.')
            ->schema(fn (Production $record) => [
                DatePicker::make('tanggal')->label('Tanggal selesai')->default(today())->required()->native(false)->maxDate(today()),
                TextInput::make('hasil')->label('Hasil nyata')->numeric()->required()->gt(0)->default((float) $record->target_qty)
                    ->suffix($record->item?->unit),
                ...$record->components()->with('item')->get()->map(fn ($k) => TextInput::make('b_'.$k->id)->label($k->item->name.' terpakai')
                    ->numeric()->minValue(0)->required()->default((float) $k->planned_qty)->suffix($k->item->unit)
                    ->helperText('Rencana '.Item::angka($k->planned_qty).' '.$k->item->unit))->values()->all(),
                \App\Filament\Forms\Components\Rupiah::make('biaya')->label('Biaya tambahan (Rp)')->numeric()->minValue(0)->default((int) $record->extra_cost)
                    ->visible(Stok::bolehLihatHarga()),
            ])
            ->action(function (Production $record, array $data, Action $action) {
                $pakai = [];
                foreach ($data as $k => $v) {
                    if (str_starts_with($k, 'b_')) {
                        $pakai[(int) substr($k, 2)] = (float) $v;
                    }
                }
                try {
                    $record->selesaikan((float) $data['hasil'], $pakai, isset($data['biaya']) ? (int) $data['biaya'] : null, $data['tanggal']);
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title('Produksi belum bisa diselesaikan')->body($e->getMessage())->send();
                    $action->halt();
                }
                $record->refresh();
                Notification::make()->success()->title('Produksi selesai: '.Item::angka($record->actual_qty).' '.$record->item->unit.' masuk stok')
                    ->body($record->is_held ? 'Stok tertahan sampai batch '.$record->batch->code.' Lolos uji.' : null)->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductions::route('/'),
            'create' => CreateProduction::route('/create'),
            'edit' => EditProduction::route('/{record}/edit'),
        ];
    }
}
