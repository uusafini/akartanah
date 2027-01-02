<?php

namespace App\Filament\Resources\Recipes;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Recipes\Pages\CreateRecipe;
use App\Filament\Resources\Recipes\Pages\EditRecipe;
use App\Filament\Resources\Recipes\Pages\ListRecipes;
use App\Filament\Resources\Recipes\Pages\ViewRecipe;
use App\Models\Item;
use App\Models\Recipe;
use App\Support\Stok;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class RecipeResource extends Resource
{
    use Berizin;

    protected static string $izin = 'produksi';

    protected static ?string $model = Recipe::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;
    protected static ?string $cluster = \App\Filament\Clusters\Produksi::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'resep';

    protected static ?string $pluralModelLabel = 'Resep';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canDelete(Model $record): bool
    {
        return static::bolehUbah() && ! $record->productions()->exists();
    }

    private static function satuan(?int $itemId): ?string
    {
        return $itemId ? Item::query()->whereKey($itemId)->value('unit') : null;
    }

    /** Pilihan barang hasil: Setengah jadi dan Produk (nama produk · varian), yang dibuat lewat resep. */
    public static function pilihanHasil(): array
    {
        return Item::query()->aktif()->whereIn('flow', Item::ALUR_RESEP)->with('variant.product')->get()
            ->sortBy(fn (Item $i) => ($i->type === 'Setengah jadi' ? '1' : '2').($i->variant?->product?->name ?? $i->name).' '.str_pad((string) ($i->variant?->sort ?? 0), 4, '0', STR_PAD_LEFT))
            ->groupBy(fn (Item $i) => $i->type === 'Setengah jadi' ? 'Setengah jadi' : 'Produk')
            ->map(fn ($g) => $g->mapWithKeys(fn (Item $i) => [$i->id => ($i->variant?->product ? $i->variant->product->name.' · '.$i->variant->name : $i->name).' · '.$i->alurLabel()])->all())
            ->all();
    }

    /** Buat barang hasil baru dari formulir resep; kode dibuat otomatis. */
    public static function buatBarangHasil(array $data): int
    {
        $dasar = ($data['type'] === 'Setengah jadi' ? 'SJ-' : 'PR-').strtoupper(\Illuminate\Support\Str::slug(\Illuminate\Support\Str::limit($data['name'], 24, ''), '-'));
        $kode = $dasar;
        for ($i = 2; Item::query()->where('code', $kode)->exists(); $i++) {
            $kode = $dasar.'-'.$i;
        }

        return Item::query()->create([
            'code' => $kode, 'name' => $data['name'], 'type' => $data['type'], 'flow' => $data['flow'], 'unit' => $data['unit'],
            'batch_line' => $data['batch_line'] ?? null, 'batch_code' => $data['batch_code'] ?? null, 'is_active' => true, 'min_stock' => 0,
        ])->id;
    }

    /** Alur barang hasil dari isian formulir. */
    public static function alur(Get $get, string $awal = ''): ?string
    {
        $id = $get($awal.'item_id');

        return $id ? Item::query()->whereKey($id)->value('flow') : null;
    }

    /** Pilihan isi resep, dikelompokkan per kategori; barang hasil sendiri tidak ikut. @return array<string, array<int,string>> */
    public static function pilihanBahan($hasilId, array $jenis): array
    {
        return Item::query()->aktif()->whereIn('type', $jenis)->when($hasilId, fn ($q) => $q->whereKeyNot($hasilId))
            ->orderByRaw("case type when 'Bahan baku' then 1 when 'Setengah jadi' then 2 when 'Komponen' then 3 else 4 end")->orderBy('name')->get()
            ->groupBy('type')
            ->map(fn ($g) => $g->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' ('.$i->unit.')'.($i->bisaDiproduksi() ? ' · dibuat sendiri' : '')])->all())
            ->all();
    }

    /** Faktor susut: kebutuhan = bersih ÷ (1 − susut). */
    private static function faktor($susut): float
    {
        return 1 / max(0.01, 1 - min(95, max(0, (float) $susut)) / 100);
    }

    private static function rp(float $n): string
    {
        return 'Rp '.number_format(round($n), 0, ',', '.');
    }

    /** Hitung biaya dari isian formulir (belum disimpan). */
    public static function hitungForm(Get $get): array
    {
        $hasil = (float) $get('output_qty');
        $bahanPerUnit = (float) $get('material_per_unit');
        $hpp = fn ($id) => (float) (Item::query()->find($id ?: 0)?->hppAcuan() ?? 0);
        $bahan = 0.0;
        foreach ($get('bahan') ?? [] as $k) {
            $bahan += $hasil * $bahanPerUnit * (float) ($k['percent'] ?? 0) / 100 * static::faktor($k['loss_pct'] ?? 0) * $hpp($k['item_id'] ?? null);
        }
        $komponen = 0.0;
        foreach ($get('komponen') ?? [] as $k) {
            $komponen += $hasil * (float) ($k['per_unit'] ?? 0) * static::faktor($k['loss_pct'] ?? 0) * $hpp($k['item_id'] ?? null);
        }
        $tenaga = (int) $get('labor_people') * (int) $get('labor_rate');
        $overhead = (int) $get('overhead_cost');
        $total = $bahan + $komponen + $tenaga + $overhead;

        return compact('bahan', 'komponen', 'tenaga', 'overhead', 'total') + ['per_unit' => $hasil > 0 ? $total / $hasil : 0, 'hasil' => $hasil];
    }

    public static function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();
        $Tabs = \Filament\Schemas\Components\Tabs::class;
        $Tab = \Filament\Schemas\Components\Tabs\Tab::class;
        $Kolom = \Filament\Forms\Components\Repeater\TableColumn::class;

        return $schema->columns(1)->components([
            $Tabs::make('resep')->persistTabInQueryString()->tabs([

                // 1. Apa yang dibuat
                $Tab::make('Resep')->icon(Heroicon::OutlinedBookOpen)->columns(3)->schema([
                    Select::make('item_id')->label('Barang hasil')->required()->searchable()->live()->columnSpan(2)
                        ->options(fn () => static::pilihanHasil())
                        ->createOptionForm([
                            TextInput::make('name')->label('Nama barang')->required()->maxLength(255)->placeholder('Sekam bakar'),
                            Select::make('type')->label('Kategori')->options(['Setengah jadi' => 'Setengah jadi (curah, dipakai/dikemas lagi)', 'Produk' => 'Produk (langsung dijual)'])
                                ->default('Setengah jadi')->required()->native(false),
                            Select::make('flow')->label('Alur')->required()->native(false)->default('OL')
                                ->options(collect(Item::ALUR_RESEP)->mapWithKeys(fn ($k) => [$k => Item::ALUR[$k][0].' · '.Item::ALUR[$k][1]])->all()),
                            TextInput::make('unit')->label('Satuan stok')->required()->default('kg')->datalist(Item::SATUAN),
                            TextInput::make('batch_line')->label('Kode lini (nomor batch)')->maxLength(10)->placeholder('GL'),
                            TextInput::make('batch_code')->label('Kode produk (nomor batch)')->maxLength(10)->placeholder('SB')
                                ->helperText('Isi keduanya agar tiap produksi dapat nomor batch, mis. GL-SB-2701-01.'),
                        ])
                        ->createOptionUsing(fn (array $data) => static::buatBarangHasil($data))
                        ->createOptionModalHeading('Barang hasil baru')
                        ->helperText(fn (Get $get) => ($a = static::alur($get)) ? 'Alur '.Item::ALUR[$a][0].': '.Item::ALUR[$a][1] : 'Barang dengan alur Kemas, Racik, Olah, atau Murni.'),
                    TextInput::make('name')->label('Nama resep')->required()->maxLength(255)->placeholder('Mis. Campuran standar'),
                    TextInput::make('output_qty')->label('Hasil sekali produksi')->numeric()->required()->gt(0)->default(100)->live(onBlur: true)
                        ->suffix(fn (Get $get) => static::satuan($get('item_id'))),
                    TextInput::make('material_per_unit')->label(fn (Get $get) => static::alur($get) === 'KM' ? 'Isi per unit' : 'Isi bahan per unit')->numeric()->minValue(0)->live(onBlur: true)
                        ->suffix(fn (Get $get) => $get('material_unit') ?: 'kg')
                        ->helperText(fn (Get $get) => static::alur($get) === 'KM'
                            ? 'Jumlah barang yang dikemas per unit hasil, mis. pouch 5 L dari curah → 5; botol dari barang jadi → 1 (satuan pcs).'
                            : 'Mis. kemasan 5 kg → 5. Kosongkan bila tidak ada bahan.'),
                    Select::make('material_unit')->label('Satuan bahan')->options(array_combine(Item::SATUAN, Item::SATUAN))->default('kg')->native(false)->live(),
                    Toggle::make('is_default')->label('Resep utama')->inline(false)->default(true),
                    Toggle::make('is_active')->label('Aktif')->inline(false)->default(true),
                ]),

                // 2. Bahan baku dan komponen
                $Tab::make('Bahan & komponen')->icon(Heroicon::OutlinedBeaker)->schema([
                    Placeholder::make('ringkas_bahan')->hiddenLabel()
                        ->content(function (Get $get) {
                            $t = collect($get('bahan') ?? [])->sum(fn ($k) => (float) ($k['percent'] ?? 0));
                            $ok = abs($t - 100) < 0.01;
                            $bahan = (float) $get('output_qty') * (float) $get('material_per_unit');

                            return new \Illuminate\Support\HtmlString('<div class="at-resep-ringkas"><span>Sekali produksi memakai <b>'.e(Item::angka($bahan)).' '.e($get('material_unit') ?: 'kg').'</b> bahan (belum termasuk susut).</span>'
                                .($t > 0 ? '<span class="'.($ok ? 'ok' : 'kurang').'">Total komposisi <b>'.e(Item::angka($t, 2)).'%</b>'.($ok ? '' : ' · harus 100%').'</span>' : '').'</div>');
                        }),
                    Repeater::make('bahan')->relationship('bahan')->orderColumn('sort')->defaultItems(0)->live()
                        ->label(fn (Get $get) => match (static::alur($get)) {
                            'KM' => 'Isi yang dikemas (barang jadi atau curah)',
                            'OL', 'MR' => 'Bahan yang diolah (komposisi %)',
                            default => 'Bahan (komposisi %)',
                        })
                        ->addActionLabel(fn (Get $get) => static::alur($get) === 'KM' ? 'Pilih isi' : 'Tambah bahan')
                        ->maxItems(fn (Get $get) => static::alur($get) === 'KM' ? 1 : null)
                        ->table([
                            $Kolom::make('Bahan / isi')->markAsRequired()->width('40%'),
                            $Kolom::make('Komposisi')->markAsRequired()->width('18%'),
                            $Kolom::make('Susut')->width('16%'),
                            $Kolom::make('Kebutuhan sekali produksi'),
                        ])
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => $data + ['role' => 'bahan'])
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => $data + ['role' => 'bahan'])
                        ->rules([fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            $baris = collect((array) $value);
                            if ($baris->isEmpty()) {
                                return;
                            }
                            if ((float) $get('material_per_unit') <= 0) {
                                $fail('Isi "Isi bahan per unit" di tab Resep.');
                            }
                            $t = $baris->sum(fn ($k) => (float) ($k['percent'] ?? 0));
                            if (abs($t - 100) >= 0.01) {
                                $fail('Total komposisi bahan harus 100% (sekarang '.Item::angka($t, 2).'%).');
                            }
                            $satuan = $get('material_unit') ?: 'kg';
                            $beda = Item::query()->whereIn('id', $baris->pluck('item_id')->filter())->where('unit', '!=', $satuan)->pluck('name');
                            if ($beda->isNotEmpty()) {
                                $fail('Satuan bahan harus sama dengan satuan isi ('.$satuan.'). Beda satuan: '.$beda->implode(', ').'.');
                            }
                        }])
                        ->schema([
                            Select::make('item_id')->hiddenLabel()->required()->searchable()->distinct()->live()
                                ->options(fn (Get $get) => static::pilihanBahan($get('../../item_id'), ['Bahan baku', 'Setengah jadi', 'Produk'])),
                            TextInput::make('percent')->hiddenLabel()->numeric()->required()->gt(0)->maxValue(100)->suffix('%')->live(onBlur: true)
                                ->default(100)->readOnly(fn (Get $get) => static::alur($get, '../../') === 'KM'),
                            TextInput::make('loss_pct')->hiddenLabel()->numeric()->minValue(0)->maxValue(95)->default(0)->suffix('%')->live(onBlur: true),
                            Placeholder::make('butuh')->hiddenLabel()
                                ->content(fn (Get $get) => Item::angka((float) $get('../../output_qty') * (float) $get('../../material_per_unit') * (float) $get('percent') / 100 * static::faktor($get('loss_pct')), 2).' '.($get('../../material_unit') ?: 'kg')),
                        ]),
                    Repeater::make('komponen')->label('Komponen (per unit hasil)')->relationship('komponen')->orderColumn('sort')->defaultItems(0)
                        ->addActionLabel('Tambah komponen')->live()
                        ->table([
                            $Kolom::make('Komponen')->markAsRequired()->width('40%'),
                            $Kolom::make('Per unit')->markAsRequired()->width('18%'),
                            $Kolom::make('Susut')->width('16%'),
                            $Kolom::make('Kebutuhan sekali produksi'),
                        ])
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => $data + ['role' => 'komponen'])
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => $data + ['role' => 'komponen'])
                        ->rules([fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            if (empty($value) && empty($get('bahan'))) {
                                $fail('Isi minimal satu bahan atau komponen.');
                            }
                        }])
                        ->schema([
                            Select::make('item_id')->hiddenLabel()->required()->searchable()->distinct()->live()
                                ->options(fn (Get $get) => static::pilihanBahan($get('../../item_id'), ['Komponen', 'Bahan baku', 'Setengah jadi', 'Produk'])),
                            TextInput::make('per_unit')->hiddenLabel()->numeric()->required()->gt(0)->live(onBlur: true)
                                ->suffix(fn (Get $get) => static::satuan($get('item_id'))),
                            TextInput::make('loss_pct')->hiddenLabel()->numeric()->minValue(0)->maxValue(95)->default(0)->suffix('%')->live(onBlur: true),
                            Placeholder::make('butuh')->hiddenLabel()
                                ->content(fn (Get $get) => Item::angka((float) $get('../../output_qty') * (float) $get('per_unit') * static::faktor($get('loss_pct')), 2).' '.static::satuan($get('item_id'))),
                        ]),
                    Placeholder::make('info_susut')->hiddenLabel()
                        ->content('Susut = bagian yang hilang atau terbuang saat diayak, dijemur, dicampur, atau dikemas. Kebutuhan dihitung: jumlah bersih ÷ (1 − susut). Contoh 100 kg dengan susut 5% → 105,26 kg.'),
                ]),

                // 3. Biaya dan HPP
                $Tab::make('Biaya & HPP')->icon(Heroicon::OutlinedCalculator)->visible($harga)->columns(3)->schema([
                    TextInput::make('labor_people')->label('Jumlah orang')->numeric()->integer()->minValue(0)->default(0)->suffix('orang')->live(onBlur: true),
                    \App\Filament\Forms\Components\Rupiah::make('labor_rate')->label('Upah per orang, sekali produksi')->numeric()->minValue(0)->default(0)->prefix('Rp')->live(onBlur: true),
                    \App\Filament\Forms\Components\Rupiah::make('overhead_cost')->label('Overhead sekali produksi')->numeric()->minValue(0)->default(0)->prefix('Rp')->live(onBlur: true)
                        ->helperText('Listrik mesin, bahan bakar, penyusutan alat, bagian sewa tempat produksi.'),
                    Placeholder::make('rincian_hpp')->label('Rincian HPP')->columnSpanFull()
                        ->content(function (Get $get) {
                            $h = static::hitungForm($get);
                            $satuan = static::satuan($get('item_id')) ?: 'unit';
                            $baris = [['Bahan (termasuk susut)', $h['bahan']], ['Komponen', $h['komponen']], ['Tenaga kerja', $h['tenaga']], ['Overhead', $h['overhead']]];
                            $html = '<table class="at-hpp"><tbody>';
                            foreach ($baris as [$l, $n]) {
                                $html .= '<tr><td>'.e($l).'</td><td>'.e(static::rp($n)).'</td><td>'.($h['total'] > 0 ? e(Item::angka($n / $h['total'] * 100, 1)).'%' : '').'</td></tr>';
                            }
                            $html .= '<tr class="jumlah"><td>Total sekali produksi ('.e(Item::angka($h['hasil'])).' '.e($satuan).')</td><td>'.e(static::rp($h['total'])).'</td><td></td></tr>';
                            $html .= '<tr class="utama"><td>HPP per '.e($satuan).'</td><td>'.e(static::rp($h['per_unit'])).'</td><td></td></tr></tbody></table>';
                            $html .= '<p class="at-hpp-ket">Harga bahan memakai HPP rata-rata stok. Bahan buatan sendiri yang belum punya stok memakai perkiraan dari resepnya, bahan hasil sendiri memakai taksiran harga pasar.</p>';

                            return new \Illuminate\Support\HtmlString($html);
                        }),
                    Placeholder::make('saran_harga')->label('Saran harga jual')->columnSpanFull()
                        ->content(function (Get $get) {
                            $h = static::hitungForm($get);
                            $harga = \App\Models\ProductVariant::query()->where('item_id', $get('item_id'))->value('price');

                            return new \Illuminate\Support\HtmlString(\App\Support\Harga::tabel($h['per_unit'], $harga ? (int) $harga : null, static::satuan($get('item_id')) ?: 'unit'));
                        }),
                ]),

                // 4. Cara produksi (patokan tim)
                $Tab::make('Cara produksi')->icon(Heroicon::OutlinedClipboardDocumentList)->schema([
                    TextInput::make('duration_minutes')->label('Perkiraan waktu sekali produksi')->numeric()->integer()->minValue(0)->suffix('menit')->maxWidth('xs'),
                    Repeater::make('steps')->label('Langkah kerja')->defaultItems(0)->reorderableWithButtons()->collapsible()->cloneable()
                        ->addActionLabel('Tambah langkah')
                        ->itemLabel(fn (array $state): ?string => filled($state['judul'] ?? null) ? $state['judul'].(filled($state['menit'] ?? null) ? ' · '.$state['menit'].' menit' : '') : null)
                        ->columns(6)
                        ->schema([
                            TextInput::make('judul')->label('Langkah')->required()->maxLength(120)->columnSpan(4)->placeholder('Mis. Ayak sekam bakar')->live(onBlur: true),
                            TextInput::make('menit')->label('Waktu')->numeric()->integer()->minValue(0)->suffix('menit')->columnSpan(1),
                            Toggle::make('cek')->label('Titik cek mutu')->inline(false)->columnSpan(1),
                            Textarea::make('instruksi')->label('Cara melakukannya')->rows(2)->columnSpanFull()
                                ->placeholder('Tulis singkat dan jelas, mis. ayak dengan saringan 5 mm, buang gumpalan dan batu.'),
                        ]),
                    Textarea::make('quality_check')->label('Standar hasil yang diterima')->rows(3)
                        ->placeholder('Mis. warna merata, tidak menggumpal, kadar air ±30%, berat per kemasan 5 kg ± 50 g.'),
                    Textarea::make('notes')->label('Catatan keselamatan / lain-lain')->rows(2)->placeholder('Mis. pakai masker saat mengayak.'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $harga = Stok::bolehLihatHarga();

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['item', 'components.item'])->withCount('components'))
            ->columns([
                TextColumn::make('name')->label('Resep')->searchable()->weight('bold')->description(fn (Recipe $r) => $r->item?->name),
                TextColumn::make('alur')->label('Alur')->badge()->state(fn (Recipe $r) => $r->item?->alurLabel() ?? '-')
                    ->color(fn (Recipe $r) => Item::ALUR[$r->item?->flow][2] ?? 'gray')
                    ->description(fn (Recipe $r) => $r->bertingkat() ? 'bertingkat' : null),
                TextColumn::make('output_qty')->label('Hasil')->formatStateUsing(fn ($state, Recipe $r) => Item::angka($state).' '.$r->item?->unit),
                TextColumn::make('komposisi')->label('Komposisi bahan')->state(fn (Recipe $r) => $r->ringkasanKomposisi() ?: '-')->wrap()->limit(80),
                TextColumn::make('langkah')->label('Cara produksi')->state(fn (Recipe $r) => count((array) $r->steps) ? count((array) $r->steps).' langkah' : 'Belum diisi')
                    ->color(fn (Recipe $r) => count((array) $r->steps) ? null : 'warning'),
                TextColumn::make('components_count')->label('Baris')->alignEnd()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('perkiraan')->label('Perkiraan HPP')->visible($harga)->alignEnd()
                    ->state(fn (Recipe $r) => $r->perkiraanHpp())->formatStateUsing(fn ($state, Recipe $r) => 'Rp '.Item::angka($state, 2).' / '.$r->item?->unit),
                IconColumn::make('is_default')->label('Utama')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Aktif')->default(true)])
            ->recordUrl(fn (Recipe $record) => static::getUrl('view', ['record' => $record]))
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecipes::route('/'),
            'create' => CreateRecipe::route('/create'),
            'view' => ViewRecipe::route('/{record}'),
            'edit' => EditRecipe::route('/{record}/edit'),
        ];
    }
}
