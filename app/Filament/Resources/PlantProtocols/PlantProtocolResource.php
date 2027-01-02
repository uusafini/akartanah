<?php

namespace App\Filament\Resources\PlantProtocols;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\PlantProtocols\Pages;
use App\Models\Item;
use App\Models\PlantProtocol;
use App\Models\PlantProtocolItem;
use App\Support\Stok;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use UnitEnum;

class PlantProtocolResource extends Resource
{
    use Berizin;

    protected static string $izin = 'pembibitan';

    protected static ?string $model = PlantProtocol::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    protected static ?string $cluster = \App\Filament\Clusters\Pembibitan::class;


    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Protokol tanaman';

    protected static ?string $modelLabel = 'protokol tanaman';

    protected static ?string $pluralModelLabel = 'Protokol tanaman';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'protokol-tanaman';

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && ! $record->batches()->exists();
    }

    private static function satuan(?int $id): string
    {
        return $id ? (string) Item::query()->whereKey($id)->value('unit') : '';
    }

    public static function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();

        return $schema->columns(1)->components([
            Tabs::make('protokol')->persistTabInQueryString()->tabs([
                Tab::make('Tanaman')->icon(Heroicon::OutlinedDocumentText)->columns(3)->schema([
                    TextInput::make('name')->label('Nama tanaman')->required()->maxLength(120)->placeholder('Mis. Monstera, Jeruk, Alpukat'),
                    TextInput::make('variety')->label('Varietas / jenis')->maxLength(120)->placeholder('Mis. Adansonii, Dekopon, Miki'),
                    Select::make('category')->label('Kategori')->options(PlantProtocol::KATEGORI)->default('Tanaman hias')->required()->native(false),
                    Select::make('method')->label('Cara perbanyakan')->options(PlantProtocol::METODE)->default('Semai biji')->required()->native(false)->live()
                        ->afterStateUpdated(function ($state, Get $get, Set $set) {
                            if (blank($get('stages'))) {
                                $set('stages', PlantProtocol::TAHAP_BAWAAN[$state] ?? []);
                            }
                        }),
                    TextInput::make('target_germination')->label('Target tumbuh')->numeric()->minValue(1)->maxValue(100)->default(80)->suffix('%')->live(onBlur: true)
                        ->helperText('Dari yang ditanam, berapa persen yang tumbuh / berakar.'),
                    TextInput::make('target_survival')->label('Target jadi bibit')->numeric()->minValue(1)->maxValue(100)->default(90)->suffix('%')->live(onBlur: true)
                        ->helperText('Dari yang tumbuh, berapa persen yang sampai siap jual.'),
                    Select::make('output_item_id')->label('Barang hasil (bibit siap jual)')->searchable()->columnSpan(2)
                        ->options(fn () => Item::query()->where('is_active', true)->where('type', 'Produk')->orderBy('name')->get()->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' · '.$i->code]))
                        ->helperText('Barang kategori Produk. Bila belum ada, buat dulu di Gudang › Barang. Bisa dipilih ulang saat panen.'),
                    Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
                    Placeholder::make('ringkas')->hiddenLabel()->columnSpanFull()
                        ->content(function (Get $get) {
                            $tum = (float) $get('target_germination');
                            $jadi = (float) $get('target_survival');
                            $hari = array_sum(array_map(fn ($x) => (int) ($x['hari'] ?? 0), (array) $get('stages')));

                            return new HtmlString('<div class="at-resep-ringkas"><span>Dari <b>100</b> yang ditanam, perkiraan jadi <b>'.e((int) floor(100 * $tum / 100 * $jadi / 100)).' bibit</b>.</span>'
                                .($hari ? '<span>Perkiraan siap jual <b>'.e($hari).' hari</b> setelah tanam.</span>' : '').'</div>');
                        }),
                ]),

                Tab::make('Kebutuhan per bibit')->icon(Heroicon::OutlinedBeaker)->schema([
                    Placeholder::make('info_bahan')->hiddenLabel()
                        ->content('Isi benih/stek, media, wadah, dan label untuk satu bibit. Bahan "saat semai" dihitung dari jumlah tanam; bahan "saat sapih" dari bibit yang hidup saat dipindah pot. Pupuk dan pestisida dicatat di jurnal kegiatan.'),
                    Repeater::make('components')->hiddenLabel()->relationship()->orderColumn('sort')->defaultItems(0)->addActionLabel('Tambah bahan')
                        ->table([
                            TableColumn::make('Barang')->width('40%')->markAsRequired(),
                            TableColumn::make('Dipakai')->width('26%'),
                            TableColumn::make('Per bibit')->width('18%')->markAsRequired(),
                            TableColumn::make('Susut')->width('16%'),
                        ])
                        ->schema([
                            Select::make('item_id')->hiddenLabel()->required()->searchable()->live()
                                ->options(fn () => Item::query()->where('is_active', true)->whereIn('type', ['Bahan baku', 'Komponen'])->orderBy('name')->get()->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' ('.$i->unit.')'])),
                            Select::make('stage')->hiddenLabel()->options(PlantProtocolItem::KAPAN)->default('Semai')->required()->native(false)->live(),
                            TextInput::make('per_seedling')->hiddenLabel()->numeric()->required()->gt(0)->default(1)->live(onBlur: true)->suffix(fn (Get $get) => static::satuan($get('item_id'))),
                            TextInput::make('loss_pct')->hiddenLabel()->numeric()->minValue(0)->maxValue(90)->default(0)->suffix('%')->live(onBlur: true),
                        ]),
                    Placeholder::make('perkiraan')->label('Perkiraan biaya bahan per bibit jadi')->visible($harga)
                        ->content(function (Get $get) {
                            $tanam = 1000;
                            $tumbuh = $tanam * (float) $get('target_germination') / 100;
                            $jadi = max(1, floor($tumbuh * (float) $get('target_survival') / 100));
                            $total = 0.0;
                            foreach ((array) $get('components') as $k) {
                                $hpp = (float) Item::query()->whereKey($k['item_id'] ?? 0)->value('avg_cost');
                                $dasar = ($k['stage'] ?? 'Semai') === 'Sapih' ? $tumbuh : $tanam;
                                $total += $dasar * (float) ($k['per_seedling'] ?? 0) / max(0.05, 1 - (float) ($k['loss_pct'] ?? 0) / 100) * $hpp;
                            }

                            return new HtmlString('<b>Rp '.number_format($total / $jadi, 0, ',', '.').'</b> <span class="at-hpp-ket">dari HPP stok saat ini. Biaya bibit yang tidak tumbuh/mati sudah ikut dibebankan. Belum termasuk perawatan, tenaga, dan overhead.</span>');
                        }),
                ]),

                Tab::make('Tahap & perawatan')->icon(Heroicon::OutlinedCalendarDays)->schema([
                    Repeater::make('stages')->label('Tahap pembibitan')->defaultItems(0)->reorderableWithButtons()->addActionLabel('Tambah tahap')
                        ->default(PlantProtocol::TAHAP_BAWAAN['Semai biji'])
                        ->table([TableColumn::make('Tahap')->width('70%')->markAsRequired(), TableColumn::make('Lama')->width('30%')])
                        ->schema([
                            TextInput::make('nama')->hiddenLabel()->required()->maxLength(40),
                            TextInput::make('hari')->hiddenLabel()->numeric()->integer()->minValue(0)->suffix('hari'),
                        ]),
                    Repeater::make('care')->label('Jadwal perawatan (jadi pengingat)')->defaultItems(0)->addActionLabel('Tambah jadwal')
                        ->table([
                            TableColumn::make('Kegiatan')->width('28%')->markAsRequired(),
                            TableColumn::make('Mulai hari ke')->width('15%'),
                            TableColumn::make('Ulangi tiap')->width('15%'),
                            TableColumn::make('Sampai hari ke')->width('15%'),
                            TableColumn::make('Catatan')->width('27%'),
                        ])
                        ->schema([
                            Select::make('kegiatan')->hiddenLabel()->options(PlantProtocol::KEGIATAN)->required()->native(false),
                            TextInput::make('mulai_hari')->hiddenLabel()->numeric()->integer()->minValue(0)->default(0),
                            TextInput::make('tiap_hari')->hiddenLabel()->numeric()->integer()->minValue(0)->suffix('hari')->placeholder('0 = sekali'),
                            TextInput::make('sampai_hari')->hiddenLabel()->numeric()->integer()->minValue(0)->placeholder('sampai siap'),
                            TextInput::make('catatan')->hiddenLabel()->maxLength(160)->placeholder('Mis. NPK 1 g/L'),
                        ]),
                    Placeholder::make('info_jadwal')->hiddenLabel()
                        ->content('Hari ke-0 = tanggal tanam. Contoh: Pupuk, mulai hari ke 14, ulangi tiap 7 hari → pengingat muncul di hari ke 14, 21, 28, dan seterusnya.'),
                ]),

                Tab::make('Standar siap jual')->icon(Heroicon::OutlinedCheckBadge)->schema([
                    Textarea::make('ready_standard')->label('Ciri bibit siap jual')->rows(4)
                        ->placeholder("Mis. tinggi 25–30 cm, minimal 4 daun sehat, akar memenuhi polybag, bebas hama."),
                    Textarea::make('notes')->label('Catatan perawatan')->rows(3)->placeholder('Mis. naungan 50%, hindari siram berlebih di musim hujan.'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['batches as aktif_count' => fn ($q) => $q->where('status', 'Berjalan')]))
            ->columns([
                TextColumn::make('name')->label('Tanaman')->searchable(['name', 'variety'])->weight('bold')
                    ->formatStateUsing(fn ($state, PlantProtocol $r) => $r->nama_lengkap)->description(fn (PlantProtocol $r) => $r->method),
                TextColumn::make('category')->label('Kategori')->badge()->color(fn ($state) => $state === 'Tanaman buah' ? 'warning' : 'success'),
                TextColumn::make('lama')->label('Siap jual')->state(fn (PlantProtocol $r) => $r->lamaHari().' hari'),
                TextColumn::make('target')->label('Target jadi')->state(fn (PlantProtocol $r) => $r->perkiraanJadi(100).'%')
                    ->description(fn (PlantProtocol $r) => 'tumbuh '.Item::angka($r->target_germination, 0).'% × jadi '.Item::angka($r->target_survival, 0).'%'),
                TextColumn::make('aktif_count')->label('Batch berjalan')->alignEnd(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')->label('Kategori')->options(PlantProtocol::KATEGORI),
                TernaryFilter::make('is_active')->label('Aktif')->default(true),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlantProtocols::route('/'),
            'create' => Pages\CreatePlantProtocol::route('/create'),
            'edit' => Pages\EditPlantProtocol::route('/{record}/edit'),
        ];
    }
}
