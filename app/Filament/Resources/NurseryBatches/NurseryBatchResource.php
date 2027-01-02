<?php

namespace App\Filament\Resources\NurseryBatches;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\NurseryBatches\Pages;
use App\Filament\Support\Warna;
use App\Models\Item;
use App\Models\NurseryBatch;
use App\Models\PlantProtocol;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Stok;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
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

class NurseryBatchResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pembibitan';

    protected static ?string $model = NurseryBatch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;
    protected static ?string $cluster = \App\Filament\Clusters\Pembibitan::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Batch bibit';

    protected static ?string $modelLabel = 'batch pembibitan';

    protected static ?string $pluralModelLabel = 'Batch pembibitan';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $slug = 'batch';

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && ! $record->logs()->exists() && ! $record->harvests()->exists();
    }

    public static function getNavigationBadge(): ?string
    {
        $n = count(NurseryBatch::jadwalJatuhTempo());

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return collect(NurseryBatch::jadwalJatuhTempo())->contains('terlambat', true) ? 'danger' : 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Jadwal perawatan hari ini / terlambat';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'seed_lot', 'protocol.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return ['Tanaman' => $record->protocol?->nama_lengkap, 'Tahap' => $record->stage];
    }

    private static function protokol(?int $id): ?PlantProtocol
    {
        return $id ? PlantProtocol::query()->with('components.item')->find($id) : null;
    }

    public static function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();

        return $schema->columns(3)->components([
            Section::make('Tanaman dan lokasi')->columns(3)->columnSpanFull()->schema([
                Select::make('plant_protocol_id')->label('Tanaman (protokol)')->required()->searchable()->live()->columnSpan(2)
                    ->disabledOn('edit')
                    ->options(fn () => PlantProtocol::query()->where('is_active', true)->orderBy('name')->get()->mapWithKeys(fn (PlantProtocol $p) => [$p->id => $p->nama_lengkap.' · '.$p->method]))
                    ->afterStateUpdated(fn ($state, Set $set) => $set('output_item_id', static::protokol($state)?->output_item_id))
                    ->helperText('Belum ada? Buat dulu di Pembibitan › Protokol tanaman.'),
                Select::make('output_item_id')->label('Barang hasil')->searchable()
                    ->options(fn () => Item::query()->where('is_active', true)->where('type', 'Produk')->orderBy('name')->get()->mapWithKeys(fn (Item $i) => [$i->id => $i->name])),
                Select::make('warehouse_id')->label('Lokasi')->required()->live()
                    ->options(fn () => Warehouse::query()->where('is_active', true)->pluck('name', 'id'))
                    ->default(fn () => Warehouse::query()->where('is_active', true)->value('id'))
                    ->afterStateUpdated(fn ($state, Set $set) => $set('overhead_rate', Warehouse::query()->find($state)?->tarifBibitHarian() ?? 0)),
                TextInput::make('spot')->label('Rak / bedeng / blok')->maxLength(60)->placeholder('Mis. Rak A2'),
                Select::make('user_id')->label('Penanggung jawab')->searchable()
                    ->options(fn () => User::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))->default(fn () => auth()->id()),
            ]),
            Section::make('Tanam')->columns(3)->columnSpanFull()->schema([
                DatePicker::make('sown_on')->label('Tanggal tanam')->required()->default(today())->maxDate(today())->native(false)->live()->disabledOn('edit'),
                TextInput::make('sown_qty')->label('Jumlah ditanam')->numeric()->integer()->required()->minValue(1)->live(onBlur: true)->disabledOn('edit')
                    ->suffix('benih / stek')->helperText(fn (Get $get) => ($p = static::protokol($get('plant_protocol_id'))) && $get('sown_qty')
                        ? 'Perkiraan jadi ±'.$p->perkiraanJadi((int) $get('sown_qty')).' bibit, siap sekitar '.\Carbon\Carbon::parse($get('sown_on') ?: today())->addDays($p->lamaHari())->translatedFormat('j M Y').'.' : null),
                Select::make('source')->label('Asal benih / bahan tanam')->options(['Beli' => 'Beli', 'Indukan sendiri' => 'Indukan sendiri'])->default('Beli')->required()->native(false)->live(),
                Select::make('supplier_id')->label('Pemasok benih')->searchable()->visible(fn (Get $get) => $get('source') === 'Beli')
                    ->options(fn () => Supplier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')),
                TextInput::make('seed_lot')->label('Nomor lot / asal indukan')->maxLength(80),
                \App\Filament\Forms\Components\Rupiah::make('overhead_rate')->desimal()->label('Overhead per bibit per hari')->numeric()->minValue(0)->prefix('Rp')->visible($harga)
                    ->default(fn () => Warehouse::query()->where('is_active', true)->first()?->tarifBibitHarian() ?? 0)
                    ->helperText('Otomatis dari pengaturan lokasi (Gudang › Lokasi). Boleh diubah.'),
                Toggle::make('ambil_bahan')->label('Catat bahan semai dari stok sekarang')->default(true)->visibleOn('create')->dehydrated(false)->live()->columnSpanFull(),
                Placeholder::make('bahan_semai')->label('Bahan yang akan keluar dari stok')->visibleOn('create')->columnSpanFull()
                    ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('ambil_bahan'))
                    ->content(function (Get $get) {
                        $p = static::protokol($get('plant_protocol_id'));
                        $n = (int) $get('sown_qty');
                        $bahan = $p?->components->where('stage', 'Semai');
                        if (! $p || ! $n || ! $bahan?->count()) {
                            return 'Pilih tanaman dan isi jumlah tanam. Protokol tanpa bahan "saat semai" tidak mengeluarkan stok.';
                        }

                        return new HtmlString('<ul class="atr-daftar">'.$bahan->map(fn ($k) => '<li>'.e($k->item?->name).': <b>'.e(Item::angka($k->kebutuhan($n), 2)).' '.e($k->item?->unit).'</b></li>')->implode('').'</ul>');
                    }),
                Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['protocol', 'warehouse', 'logs', 'harvests']))
            ->defaultSort('sown_on', 'desc')
            ->columns([
                TextColumn::make('code')->label('Batch')->searchable()->weight('bold')
                    ->description(fn (NurseryBatch $r) => trim(($r->warehouse?->name ?? '').($r->spot ? ' · '.$r->spot : ''))),
                TextColumn::make('protocol.name')->label('Tanaman')->searchable()->wrap()
                    ->formatStateUsing(fn ($state, NurseryBatch $r) => $r->protocol?->nama_lengkap)->description(fn (NurseryBatch $r) => $r->protocol?->method),
                TextColumn::make('sown_on')->label('Tanam')->date('j M Y')->sortable()->description(fn (NurseryBatch $r) => 'umur '.$r->umurHari().' hari'),
                TextColumn::make('stage')->label('Tahap')->badge()->color(fn (NurseryBatch $r) => $r->status === 'Berjalan' ? 'success' : Warna::status($r->status)),
                TextColumn::make('populasi')->label('Hidup / tanam')->alignEnd()
                    ->state(fn (NurseryBatch $r) => ($p = $r->populasi())['hidup'].' / '.$p['tanam'])
                    ->description(fn (NurseryBatch $r) => ($p = $r->populasi())['daya_tumbuh'] !== null ? 'tumbuh '.Item::angka($p['daya_tumbuh'], 1).'%' : null),
                TextColumn::make('expected_ready_on')->label('Perkiraan siap')->date('j M Y')->sortable()
                    ->color(fn (NurseryBatch $r) => $r->status === 'Berjalan' && $r->expected_ready_on?->isPast() ? 'warning' : null),
                TextColumn::make('hpp')->label('HPP / bibit')->visible($harga)->alignEnd()
                    ->state(fn (NurseryBatch $r) => $r->rincianBiaya()['per_bibit'])->formatStateUsing(fn ($state) => $state > 0 ? 'Rp '.number_format($state, 0, ',', '.') : '-'),
                TextColumn::make('status')->label('Status')->badge()->color(fn ($state) => Warna::status($state)),
            ])
            ->filters([
                SelectFilter::make('plant_protocol_id')->label('Tanaman')->relationship('protocol', 'name'),
                SelectFilter::make('warehouse_id')->label('Lokasi')->relationship('warehouse', 'name'),
            ])
            ->recordUrl(fn (NurseryBatch $record) => static::getUrl('view', ['record' => $record]));
    }

    /* ---------- Aksi di halaman batch ---------- */

    private static function bahanProtokol(NurseryBatch $b, string $tahap, int $jumlah): array
    {
        return $b->protocol?->components()->with('item')->where('stage', $tahap)->get()
            ->map(fn ($k) => ['item_id' => $k->item_id, 'qty' => $k->kebutuhan($jumlah)])->values()->all() ?? [];
    }

    public static function aksiCatat(): Action
    {
        return Action::make('catat')->label('Catat kegiatan')->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (NurseryBatch $record) => $record->status === 'Berjalan' && static::bolehUbah())
            ->modalHeading(fn (NurseryBatch $record) => 'Catat kegiatan · '.$record->code)
            ->modalWidth('3xl')
            ->modalSubmitActionLabel('Simpan catatan')
            ->fillForm(function (NurseryBatch $record, array $arguments) {
                $keg = $arguments['kegiatan'] ?? 'Siram';
                $isi = ['done_on' => today()->toDateString(), 'activity' => $keg, 'stage_to' => $record->stage, 'dead_qty' => 0, 'cull_qty' => 0, 'labor_people' => 1, 'labor_hours' => 0];
                if ($keg === 'Sapih / pindah pot') {
                    $isi['bahan'] = static::bahanProtokol($record, 'Sapih', $record->hidup());
                }

                return $isi;
            })
            ->schema(fn (NurseryBatch $record) => [
                Grid::make(3)->schema([
                    DatePicker::make('done_on')->label('Tanggal')->required()->native(false)->minDate($record->sown_on)->maxDate(today()),
                    Select::make('activity')->label('Kegiatan')->options(\App\Models\PlantProtocol::KEGIATAN)->required()->native(false)->live()
                        ->afterStateUpdated(function ($state, Set $set) use ($record) {
                            if ($state === 'Sapih / pindah pot') {
                                $set('bahan', static::bahanProtokol($record, 'Sapih', $record->hidup()));
                            }
                        }),
                    Select::make('stage_to')->label('Tahap sekarang')->native(false)
                        ->options(fn () => collect($record->protocol?->tahap() ?? [])->pluck('nama', 'nama')->put('Siap jual', 'Siap jual')->all()),
                ]),
                Section::make('Jumlah bibit')->compact()->columns(3)
                    ->description('Bibit hidup saat ini: '.$record->hidup().' dari '.$record->sown_qty.' yang ditanam.')
                    ->schema([
                        TextInput::make('germinated_qty')->label('Jumlah yang tumbuh')->numeric()->integer()->minValue(0)->maxValue($record->sown_qty)
                            ->helperText('Isi saat menghitung daya tumbuh.')->visible(fn (Get $get) => $get('activity') === 'Hitung tumbuh')->required(fn (Get $get) => $get('activity') === 'Hitung tumbuh'),
                        TextInput::make('dead_qty')->label('Mati')->numeric()->integer()->minValue(0),
                        TextInput::make('cull_qty')->label('Diafkir')->numeric()->integer()->minValue(0)->helperText('Tumbuh tapi tidak layak jual.'),
                    ]),
                Repeater::make('bahan')->label('Bahan yang dipakai (keluar dari stok '.$record->warehouse?->name.')')->defaultItems(0)->addActionLabel('Tambah bahan')
                    ->table([TableColumn::make('Barang')->width('70%')->markAsRequired(), TableColumn::make('Jumlah')->width('30%')->markAsRequired()])
                    ->schema([
                        Select::make('item_id')->hiddenLabel()->required()->searchable()->live()
                            ->options(fn () => Item::query()->where('is_active', true)->whereIn('type', ['Bahan baku', 'Komponen'])->orderBy('name')->get()->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' ('.$i->unit.')'])),
                        TextInput::make('qty')->hiddenLabel()->numeric()->required()->gt(0)
                            ->suffix(fn (Get $get) => Item::query()->whereKey($get('item_id') ?: 0)->value('unit')),
                    ]),
                Grid::make(3)->schema([
                    TextInput::make('labor_people')->label('Tenaga')->numeric()->integer()->minValue(0)->default(1)->suffix('orang'),
                    TextInput::make('labor_hours')->label('Lama kerja')->numeric()->minValue(0)->default(0)->suffix('jam')
                        ->helperText($record->warehouse?->labor_rate_hour ? 'Upah Rp '.number_format($record->warehouse->labor_rate_hour, 0, ',', '.').'/jam (pengaturan lokasi).' : 'Upah per jam belum diisi di pengaturan lokasi.'),
                ]),
                FileUpload::make('photos')->label('Foto (hama, kondisi bibit, dll.)')->image()->multiple()->maxFiles(6)->maxSize(5120)
                    ->imageResizeMode('contain')->imageResizeTargetWidth('1600')->imageResizeTargetHeight('1600')->imageResizeUpscale(false)
                    ->disk('public')->directory('pembibitan'),
                Textarea::make('notes')->label('Catatan')->rows(2)->placeholder('Mis. ada kutu daun di 10 bibit, sudah disemprot.'),
            ])
            ->action(function (array $data, NurseryBatch $record, Action $action) {
                try {
                    $record->catatKegiatan($data);
                } catch (\RuntimeException $e) {
                    Notification::make()->title('Belum tersimpan')->body($e->getMessage())->danger()->send();
                    $action->halt();
                }
                Notification::make()->title('Kegiatan tercatat')->success()->send();
            });
    }

    public static function aksiPanen(): Action
    {
        return Action::make('panen')->label('Panen bibit')->icon(Heroicon::OutlinedArchiveBoxArrowDown)->color('success')
            ->visible(fn (NurseryBatch $record) => $record->status === 'Berjalan' && static::bolehUbah() && $record->hidup() > 0)
            ->modalHeading(fn (NurseryBatch $record) => 'Panen bibit · '.$record->code)
            ->modalDescription(fn (NurseryBatch $record) => 'Bibit masuk ke stok sebagai barang Produk. Bibit hidup: '.$record->hidup().'.'
                .(Stok::bolehLihatHarga() ? ' HPP per bibit saat ini: Rp '.number_format($record->rincianBiaya()['per_bibit'], 0, ',', '.').'.' : ''))
            ->modalSubmitActionLabel('Masukkan ke stok')
            ->fillForm(fn (NurseryBatch $record) => ['harvested_on' => today()->toDateString(), 'item_id' => $record->output_item_id, 'grade' => 'A', 'warehouse_id' => $record->warehouse_id, 'qty' => $record->hidup()])
            ->schema(fn (NurseryBatch $record) => [
                Grid::make(2)->schema([
                    DatePicker::make('harvested_on')->label('Tanggal panen')->required()->native(false)->minDate($record->sown_on)->maxDate(today()),
                    Select::make('item_id')->label('Masuk sebagai barang')->required()->searchable()
                        ->options(fn () => Item::query()->where('is_active', true)->where('type', 'Produk')->orderBy('name')->get()->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' · '.$i->code])),
                    TextInput::make('qty')->label('Jumlah bibit')->numeric()->integer()->required()->minValue(1)->maxValue($record->hidup())->suffix('bibit'),
                    Select::make('grade')->label('Mutu')->options(['A' => 'Grade A', 'B' => 'Grade B'])->required()->native(false),
                    Select::make('warehouse_id')->label('Masuk ke lokasi')->required()->options(fn () => Warehouse::query()->where('is_active', true)->pluck('name', 'id')),
                    TextInput::make('notes')->label('Catatan')->maxLength(200),
                ]),
            ])
            ->action(function (array $data, NurseryBatch $record, Action $action) {
                try {
                    $h = $record->panen((int) $data['item_id'], (int) $data['qty'], $data['grade'], $data['harvested_on'], (int) $data['warehouse_id'], $data['notes'] ?? null);
                } catch (\RuntimeException $e) {
                    Notification::make()->title('Belum tersimpan')->body($e->getMessage())->danger()->send();
                    $action->halt();
                }
                Notification::make()->title($h->qty.' bibit masuk ke stok')->success()->send();
            });
    }

    public static function aksiTutup(): Action
    {
        return Action::make('tutup')->label('Tutup batch')->icon(Heroicon::OutlinedLockClosed)->color('gray')
            ->visible(fn (NurseryBatch $record) => $record->status === 'Berjalan' && static::bolehUbah())
            ->modalHeading('Tutup batch')
            ->modalDescription(fn (NurseryBatch $record) => $record->hidup() > 0
                ? 'Masih ada '.$record->hidup().' bibit hidup yang belum dipanen. Setelah ditutup, biayanya tidak dibebankan ke stok.'
                : 'Semua bibit sudah dipanen atau tercatat mati.')
            ->schema([
                Select::make('status')->label('Hasil')->options(['Selesai' => 'Selesai', 'Gagal' => 'Gagal'])->default('Selesai')->required()->native(false),
                DatePicker::make('tanggal')->label('Tanggal')->default(today())->required()->native(false)->maxDate(today()),
                Textarea::make('catatan')->label('Alasan / catatan')->rows(2),
            ])
            ->action(function (array $data, NurseryBatch $record) {
                $record->tutup($data['status'], $data['tanggal'], $data['catatan'] ?? null);
                Notification::make()->title('Batch ditutup')->success()->send();
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNurseryBatches::route('/'),
            'create' => Pages\CreateNurseryBatch::route('/create'),
            'view' => Pages\ViewNurseryBatch::route('/{record}'),
            'edit' => Pages\EditNurseryBatch::route('/{record}/edit'),
        ];
    }
}
