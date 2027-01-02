<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\Rupiah;
use App\Models\Category;
use App\Models\Item;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Production;
use App\Models\Recipe;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Support\Stok;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Kemas produk: satu layar per produk untuk (1) mengatur resep kemas semua ukuran dan (2) mengemas sekarang.
 * Contoh: Sekam bakar (curah, kg) → Sekam Bakar Galuh 1 kg / 5 kg / 20 kg. Stok isi dan kemasan langsung terpotong,
 * hasil memakai batch curah (paling lama dulu), tiap pengemasan tercatat sebagai produksi Kemas.
 */
class KemasProduk extends Page
{
    protected static ?string $cluster = \App\Filament\Clusters\Produksi::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Kemas produk';

    protected static ?string $title = 'Kemas produk';

    protected static ?string $slug = 'kemas';

    protected static ?int $navigationSort = 3;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->can('produksi.ubah'));
    }

    public function getSubheading(): ?string
    {
        return 'Pilih produk, atur isi dan kemasan tiap ukuran, lalu isi jumlah yang dikemas. Stok isi dan kemasan langsung terpotong dan hasilnya masuk stok.';
    }

    public function mount(): void
    {
        $this->form->fill([
            'warehouse_id' => Warehouse::query()->where('is_active', true)->value('id'),
            'tanggal' => today()->toDateString(),
            'product_id' => request()->integer('produk') ?: null,
        ]);
        if ($this->data['product_id'] ?? null) {
            $this->muatProduk((int) $this->data['product_id']);
        }
    }

    /* ---------------- Data ---------------- */

    private static function sumber(?int $id): ?Item
    {
        return $id ? Item::query()->find($id) : null;
    }

    /** Resep kemas utama sebuah varian. */
    private static function resepVarian(ProductVariant $v): ?Recipe
    {
        return $v->item_id ? Recipe::query()->where('item_id', $v->item_id)->where('is_active', true)->orderByDesc('is_default')->with('components')->first() : null;
    }

    /** Isi baris ukuran dari varian produk dan resep kemas yang sudah ada. */
    public function muatProduk(?int $produkId): void
    {
        $produk = $produkId ? Product::query()->with('variants.item')->find($produkId) : null;
        $baris = [];
        $sumber = null;
        foreach ($produk?->variants->sortBy('sort') ?? [] as $v) {
            $r = static::resepVarian($v);
            $isi = $r?->components->firstWhere('role', 'bahan');
            $sumber ??= $isi?->item_id;
            $baris[] = [
                'variant_id' => $v->id,
                'nama' => $v->name,
                'isi' => $r ? (float) $r->material_per_unit : null,
                'tenaga' => $r && (float) $r->output_qty > 0 ? (int) round(((int) $r->labor_people * (int) $r->labor_rate) / (float) $r->output_qty) : 0,
                'kemasan' => $r ? $r->components->where('role', 'komponen')->map(fn ($k) => ['item_id' => $k->item_id, 'per_unit' => (float) $k->per_unit])->values()->all() : [],
                'jumlah' => null,
            ];
        }
        $this->data['ukuran'] = $baris;
        $this->data['sumber_id'] = $sumber ?? ($this->data['sumber_id'] ?? null);
        $this->pilihBatchAwal();
    }

    /** Pilihan asal isi: batch curah yang masih ada sisanya (paling lama dulu), lalu stok tanpa batch. */
    public function pilihanBatch(): array
    {
        $sumber = static::sumber($this->data['sumber_id'] ?? null);
        $gudang = (int) ($this->data['warehouse_id'] ?? 0);
        if (! $sumber || ! $gudang) {
            return [];
        }
        $out = [];
        foreach (Production::curahTersedia($sumber->id, $gudang) as $p) {
            $out[$p->id] = ($p->batch?->code ?? $p->number).' · sisa '.Item::angka($p->sisaCurah()).' '.$sumber->unit.' · '.$p->produced_on?->format('d M Y')
                .($p->is_held ? ' · belum lolos uji' : '');
        }
        $umum = $this->stokUmum($sumber, $gudang);
        if ($umum > 0) {
            $out['umum'] = 'Stok tanpa batch · '.Item::angka($umum).' '.$sumber->unit;
        }

        return $out;
    }

    /** Stok isi di gudang yang tidak berasal dari batch curah (mis. dibeli jadi). */
    private function stokUmum(Item $sumber, int $gudang): float
    {
        $total = (float) StockLevel::query()->where('item_id', $sumber->id)->where('warehouse_id', $gudang)->value('qty');
        $batch = Production::curahTersedia($sumber->id, $gudang)->sum(fn (Production $p) => $p->sisaCurah());

        return max(0, round($total - $batch, 3));
    }

    private function pilihBatchAwal(): void
    {
        $this->data['asal'] = array_key_first($this->pilihanBatch());
    }

    /* ---------------- Formulir ---------------- */

    public function form(Schema $schema): Schema
    {
        $harga = Stok::bolehLihatHarga();

        return $schema->components([
            Section::make('Produk dan isi')->columns(3)->schema([
                Select::make('product_id')->label('Produk')->required()->searchable()->live()->columnSpan(2)
                    ->options(fn () => Product::query()->whereHas('category', fn ($q) => $q->where('name', '!=', 'Paket & Edukasi'))
                        ->orWhereNull('category_id')->orderBy('name')->pluck('name', 'id')->all())
                    ->afterStateUpdated(fn ($state) => $this->muatProduk($state ? (int) $state : null))
                    ->createOptionForm(auth()->user()?->can('produk.ubah') ? [
                        TextInput::make('name')->label('Nama produk')->required()->maxLength(255)->placeholder('Sekam Bakar Galuh'),
                        Select::make('category_id')->label('Kategori katalog')->required()->native(false)
                            ->options(fn () => Category::query()->orderBy('sort')->pluck('name', 'id')->all()),
                        TagsInput::make('ukuran')->label('Ukuran')->required()->placeholder('Ketik lalu Enter, mis. 1 kg')
                            ->helperText('Tiap ukuran jadi satu varian. Produk dibuat Nonaktif dan harganya menunggu Owner.'),
                    ] : null)
                    ->createOptionUsing(fn (array $data) => static::buatProduk($data))
                    ->createOptionModalHeading('Produk baru')
                    ->helperText('Produk baru dibuat Nonaktif (belum tampil di website); lengkapi foto dan deskripsi di Katalog.'),
                Select::make('sumber_id')->label('Isi dari')->required()->searchable()->live()
                    ->options(fn () => Item::query()->aktif()->whereIn('type', ['Setengah jadi', 'Bahan baku', 'Produk'])->orderByRaw("case type when 'Setengah jadi' then 1 when 'Bahan baku' then 2 else 3 end")->orderBy('name')->get()
                        ->groupBy('type')->map(fn ($g) => $g->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' ('.$i->unit.')'])->all())->all())
                    ->afterStateUpdated(fn () => $this->pilihBatchAwal())
                    ->helperText('Barang curah yang dikemas, mis. Sekam bakar.'),
            ]),

            Section::make('Ukuran')->description('Isi per unit dalam satuan barang isi. Kemasan dan tenaga dihitung per unit.')
                ->visible(fn (Get $get) => filled($get('product_id')))
                ->schema([
                    Repeater::make('ukuran')->hiddenLabel()->addable(false)->deletable(false)->reorderable(false)->columns(12)
                        ->itemLabel(fn (array $state) => $state['nama'] ?? null)
                        ->schema([
                            TextInput::make('isi')->label('Isi per unit')->numeric()->minValue(0)->columnSpan(3)->live(onBlur: true)
                                ->suffix(fn (Get $get) => static::sumber($get('../../sumber_id'))?->unit),
                            Rupiah::make('tenaga')->label('Tenaga per unit')->prefix('Rp')->minValue(0)->default(0)->columnSpan(3)->visible($harga)->live(onBlur: true),
                            TextInput::make('jumlah')->label('Kemas sekarang')->numeric()->integer()->minValue(0)->columnSpan(3)->live(onBlur: true)
                                ->suffix('unit')->placeholder('0'),
                            Placeholder::make('hpp')->label('Perkiraan HPP')->columnSpan(3)->visible($harga)
                                ->content(fn (Get $get) => static::perkiraanHpp($get)),
                            Repeater::make('kemasan')->label('Kemasan per unit')->columnSpanFull()->defaultItems(0)->addActionLabel('Tambah kemasan')->live()
                                ->table([
                                    \Filament\Forms\Components\Repeater\TableColumn::make('Kemasan / label')->width('60%'),
                                    \Filament\Forms\Components\Repeater\TableColumn::make('Per unit'),
                                ])
                                ->schema([
                                    Select::make('item_id')->hiddenLabel()->required()->searchable()->distinct()->live()
                                        ->options(fn () => Item::query()->aktif()->where('type', 'Komponen')->orderBy('name')->get()
                                            ->mapWithKeys(fn (Item $i) => [$i->id => $i->name.' ('.$i->unit.')'])->all()),
                                    TextInput::make('per_unit')->hiddenLabel()->numeric()->required()->gt(0)->default(1)->live(onBlur: true),
                                ]),
                            TextInput::make('variant_id')->hidden()->dehydratedWhenHidden(),
                            TextInput::make('nama')->hidden()->dehydratedWhenHidden(),
                        ]),
                ]),

            Section::make('Kemas sekarang')->columns(3)
                ->visible(fn (Get $get) => filled($get('product_id')))
                ->schema([
                    Select::make('warehouse_id')->label('Gudang')->required()->native(false)->live()
                        ->options(fn () => Warehouse::query()->where('is_active', true)->pluck('name', 'id')->all())
                        ->afterStateUpdated(fn () => $this->pilihBatchAwal()),
                    Select::make('asal')->label('Ambil isi dari')->native(false)
                        ->options(fn () => $this->pilihanBatch())
                        ->helperText('Otomatis batch paling lama. Bila sisanya kurang, dilanjutkan ke batch berikutnya.')
                        ->placeholder('Stok isi belum ada'),
                    DatePicker::make('tanggal')->label('Tanggal kemas')->required()->native(false)->maxDate(today()),
                    Placeholder::make('ringkas')->hiddenLabel()->columnSpanFull()->content(fn (Get $get) => $this->ringkasan()),
                ]),
        ])->statePath('data');
    }

    public static function perkiraanHpp(Get $get): string
    {
        $sumber = static::sumber($get('../../sumber_id'));
        $isi = (float) $get('isi') * ($sumber?->hppAcuan() ?? 0);
        $kemasan = collect($get('kemasan') ?? [])->sum(fn ($k) => (float) ($k['per_unit'] ?? 0) * (float) (Item::query()->find($k['item_id'] ?? 0)?->hppAcuan() ?? 0));
        $total = $isi + $kemasan + \App\Support\Rupiah::angka($get('tenaga'));

        return $total > 0 ? 'Rp '.number_format($total, 0, ',', '.').' / unit' : '-';
    }

    /** Ringkasan kebutuhan isi & kemasan untuk jumlah yang diisi, beserta stok di gudang. */
    public function ringkasan(): HtmlString
    {
        $butuh = $this->kebutuhan();
        if (! $butuh) {
            return new HtmlString('<p style="font-size:14px;opacity:.75">Isi kolom "Kemas sekarang" pada ukuran yang akan dikemas.</p>');
        }
        $gudang = (int) ($this->data['warehouse_id'] ?? 0);
        $html = '<table class="atr-tabel"><thead><tr><th>Barang</th><th class="k">Perlu</th><th class="k">Stok di gudang</th></tr></thead><tbody>';
        foreach ($butuh as $b) {
            $ada = (float) StockLevel::query()->where('item_id', $b['item']->id)->where('warehouse_id', $gudang)->value('qty');
            $kurang = $ada + 0.0005 < $b['qty'];
            $html .= '<tr><td><b>'.e($b['item']->name).'</b></td><td class="k">'.e(Item::angka($b['qty'])).' '.e($b['item']->unit).'</td>'
                .'<td class="k" style="'.($kurang ? 'color:#b42318;font-weight:600' : '').'">'.e(Item::angka($ada)).' '.e($b['item']->unit).($kurang ? ' · kurang '.e(Item::angka($b['qty'] - $ada)) : ' ✓').'</td></tr>';
        }

        return new HtmlString($html.'</tbody></table>');
    }

    /** @return list<array{item: Item, qty: float}> */
    private function kebutuhan(): array
    {
        $sumber = static::sumber($this->data['sumber_id'] ?? null);
        $out = [];
        foreach ((array) ($this->data['ukuran'] ?? []) as $u) {
            $n = (float) ($u['jumlah'] ?? 0);
            if ($n <= 0) {
                continue;
            }
            if ($sumber && (float) ($u['isi'] ?? 0) > 0) {
                $out[$sumber->id] = ($out[$sumber->id] ?? 0) + $n * (float) $u['isi'];
            }
            foreach ((array) ($u['kemasan'] ?? []) as $k) {
                if ($k['item_id'] ?? null) {
                    $out[(int) $k['item_id']] = ($out[(int) $k['item_id']] ?? 0) + $n * (float) ($k['per_unit'] ?? 0);
                }
            }
        }
        $items = Item::query()->whereIn('id', array_keys($out))->get()->keyBy('id');

        return collect($out)->map(fn ($q, $id) => ['item' => $items[$id], 'qty' => round($q, 3)])->filter(fn ($b) => $b['item'])->values()->all();
    }

    /* ---------------- Aksi ---------------- */

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->footer([
                Actions::make([$this->aksiKemas(), $this->aksiSimpan()]),
            ]),
        ]);
    }

    public function aksiSimpan(): Action
    {
        return Action::make('simpanResep')->label('Simpan resep kemas')->color('gray')->icon(Heroicon::OutlinedBookmark)
            ->visible(fn () => filled($this->data['product_id'] ?? null))
            ->action(function () {
                $this->form->validate();
                $n = $this->simpanResep();
                Notification::make()->success()->title('Resep kemas disimpan')->body($n.' ukuran. Produk ini sekarang beralur Kemas.')->send();
            });
    }

    public function aksiKemas(): Action
    {
        return Action::make('kemasSekarang')->label('Kemas sekarang')->icon(Heroicon::OutlinedArchiveBox)
            ->visible(fn () => filled($this->data['product_id'] ?? null))
            ->requiresConfirmation()->modalHeading('Kemas sekarang?')
            ->modalDescription(function () {
                $baris = collect((array) ($this->data['ukuran'] ?? []))->filter(fn ($u) => (float) ($u['jumlah'] ?? 0) > 0)
                    ->map(fn ($u) => Item::angka($u['jumlah']).' × '.$u['nama'])->implode(', ');

                return $baris ? $baris.'. Stok isi dan kemasan langsung terpotong, hasil masuk stok.' : 'Belum ada jumlah yang diisi.';
            })
            ->modalSubmitActionLabel('Kemas sekarang')
            ->action(function (Action $action) {
                $this->form->validate();
                try {
                    $hasil = $this->kemasSekarang();
                } catch (\Throwable $e) {
                    Notification::make()->danger()->title('Belum bisa dikemas')->body($e->getMessage())->persistent()->send();
                    $action->halt();

                    return;
                }
                $batch = collect($hasil)->map(fn (Production $p) => $p->batch?->code)->filter()->unique()->implode(', ');
                Notification::make()->success()->title('Selesai dikemas')
                    ->body(collect($hasil)->groupBy('item_id')->map(fn ($g) => Item::angka($g->sum('actual_qty')).' × '.$g->first()->item?->name)->implode(', ')
                        .($batch ? ' · batch '.$batch : ''))->send();
                foreach ($this->data['ukuran'] as $i => $u) {
                    $this->data['ukuran'][$i]['jumlah'] = null;
                }
                $this->pilihBatchAwal();
            });
    }

    /** Simpan resep kemas tiap ukuran (satu resep per varian, hasil 1 unit). @return int jumlah ukuran tersimpan */
    public function simpanResep(): int
    {
        $sumber = static::sumber($this->data['sumber_id'] ?? null) ?? throw new \RuntimeException('Pilih barang isi.');
        $n = 0;
        DB::transaction(function () use ($sumber, &$n) {
            foreach ((array) ($this->data['ukuran'] ?? []) as $u) {
                $v = ProductVariant::query()->with(['product', 'item'])->find($u['variant_id'] ?? 0);
                if (! $v || (float) ($u['isi'] ?? 0) <= 0) {
                    continue;
                }
                $item = $v->item ?? Item::query()->create([
                    'code' => strtoupper($v->sku), 'name' => trim($v->product?->name.' · '.$v->name), 'type' => 'Produk', 'flow' => 'KM', 'unit' => 'pcs',
                ]);
                if (! $v->item_id) {
                    $v->forceFill(['item_id' => $item->id])->saveQuietly();
                }
                $item->forceFill(['type' => 'Produk', 'flow' => 'KM'])->save();

                $r = Recipe::query()->where('item_id', $item->id)->orderByDesc('is_default')->first() ?? new Recipe(['item_id' => $item->id]);
                $tenaga = (int) \App\Support\Rupiah::angka($u['tenaga'] ?? 0);
                $r->fill([
                    'name' => 'Kemas '.$v->name, 'output_qty' => 1, 'material_per_unit' => (float) $u['isi'], 'material_unit' => $sumber->unit,
                    'labor_people' => $tenaga > 0 ? 1 : 0, 'labor_rate' => $tenaga, 'overhead_cost' => (int) ($r->overhead_cost ?? 0),
                    'is_default' => true, 'is_active' => true,
                ]);
                if (! $r->exists || $r->isDirty()) {
                    $r->extra_cost = $tenaga + (int) $r->overhead_cost;
                }
                $r->save();
                $r->components()->delete();
                $r->components()->create(['role' => 'bahan', 'item_id' => $sumber->id, 'percent' => 100, 'loss_pct' => 0, 'sort' => 0]);
                foreach (array_values((array) ($u['kemasan'] ?? [])) as $i => $k) {
                    if ($k['item_id'] ?? null) {
                        $r->components()->create(['role' => 'komponen', 'item_id' => (int) $k['item_id'], 'per_unit' => (float) $k['per_unit'], 'loss_pct' => 0, 'sort' => $i + 1]);
                    }
                }
                $n++;
            }
        });

        return $n;
    }

    /**
     * Kemas sekarang: simpan resep, cek stok, lalu bagi jumlah tiap ukuran ke batch curah (pilihan dulu, lalu paling lama),
     * terakhir stok tanpa batch. Satu bagian = satu produksi Kemas yang langsung selesai.
     * @return list<Production>
     */
    public function kemasSekarang(): array
    {
        $baris = collect((array) ($this->data['ukuran'] ?? []))->filter(fn ($u) => (float) ($u['jumlah'] ?? 0) > 0)->values();
        if ($baris->isEmpty()) {
            throw new \RuntimeException('Isi jumlah "Kemas sekarang" minimal pada satu ukuran.');
        }
        $sumber = static::sumber($this->data['sumber_id'] ?? null) ?? throw new \RuntimeException('Pilih barang isi.');
        $gudang = (int) $this->data['warehouse_id'];
        $tanggal = (string) $this->data['tanggal'];
        foreach ($baris as $u) {
            if ((float) ($u['isi'] ?? 0) <= 0) {
                throw new \RuntimeException('Isi per unit untuk ukuran '.$u['nama'].' belum diisi.');
            }
        }

        // Stok kemasan & isi harus cukup (Superadmin boleh minus sesuai aturan stok)
        if (! Stok::bolehMinus()) {
            $kurang = [];
            foreach ($this->kebutuhan() as $b) {
                $ada = (float) StockLevel::query()->where('item_id', $b['item']->id)->where('warehouse_id', $gudang)->value('qty');
                if ($ada + 0.0005 < $b['qty']) {
                    $kurang[] = $b['item']->name.' kurang '.Item::angka($b['qty'] - $ada).' '.$b['item']->unit;
                }
            }
            if ($kurang) {
                throw new \RuntimeException('Stok belum cukup: '.implode('; ', $kurang).'.');
            }
        }

        return DB::transaction(function () use ($baris, $sumber, $gudang, $tanggal) {
            $this->simpanResep();

            // Urutan asal isi: pilihan pengguna, lalu batch lain dari yang paling lama, lalu stok tanpa batch
            $batch = Production::curahTersedia($sumber->id, $gudang);
            $pilih = $this->data['asal'] ?? null;
            $urut = $batch->sortBy(fn (Production $p) => (string) $p->id === (string) $pilih ? 0 : 1)->values();
            $asal = $urut->map(fn (Production $p) => ['induk' => $p, 'sisa' => $p->sisaCurah()])->all();
            $asal[] = ['induk' => null, 'sisa' => Stok::bolehMinus() ? INF : $this->stokUmum($sumber, $gudang)];

            $bagian = []; // [index asal][recipe_id] => jumlah
            foreach ($baris as $u) {
                $v = ProductVariant::query()->find($u['variant_id']);
                $resep = Recipe::query()->where('item_id', $v?->item_id)->where('is_active', true)->orderByDesc('is_default')->firstOrFail();
                $isi = (float) $u['isi'];
                $sisaUnit = (int) $u['jumlah'];
                foreach ($asal as $i => &$a) {
                    if ($sisaUnit <= 0) {
                        break;
                    }
                    $muat = (int) min($sisaUnit, floor(($a['sisa'] + 0.0005) / $isi));
                    if ($muat <= 0) {
                        continue;
                    }
                    $bagian[$i][$resep->id] = ($bagian[$i][$resep->id] ?? 0) + $muat;
                    $a['sisa'] -= $muat * $isi;
                    $sisaUnit -= $muat;
                }
                unset($a);
                if ($sisaUnit > 0) {
                    throw new \RuntimeException($sumber->name.' tidak cukup untuk '.$sisaUnit.' × '.$u['nama'].'.');
                }
            }

            $hasil = [];
            foreach ($bagian as $i => $resepJumlah) {
                $induk = $asal[$i]['induk'];
                if ($induk) {
                    array_push($hasil, ...$induk->refresh()->kemas($resepJumlah, $tanggal));
                } else {
                    foreach ($resepJumlah as $rid => $jml) {
                        $hasil[] = Production::kemasLangsung(Recipe::query()->findOrFail($rid), $jml, $gudang, $tanggal, 'Dikemas dari stok '.$sumber->name.' tanpa batch');
                    }
                }
            }

            return $hasil;
        });
    }

    /** Produk baru dari halaman kemas: Nonaktif, varian per ukuran menunggu harga Owner, barang per varian beralur Kemas. */
    public static function buatProduk(array $data): int
    {
        return DB::transaction(function () use ($data) {
            $kat = Category::query()->find($data['category_id']);
            $dasar = 'AT-'.strtoupper($kat?->code ?: 'XX').'-'.substr(preg_replace('/[^A-Z]/', '', strtoupper(Str::ascii($data['name']))) ?: 'PRD', 0, 4);
            $kode = $dasar;
            for ($i = 2; Product::withTrashed()->where('code', $kode)->exists(); $i++) {
                $kode = $dasar.$i;
            }
            $slug = Str::slug($data['name']);
            for ($i = 2; Product::withTrashed()->where('slug', $slug)->exists(); $i++) {
                $slug = Str::slug($data['name']).'-'.$i;
            }
            $p = Product::query()->create(['name' => $data['name'], 'code' => $kode, 'slug' => $slug, 'category_id' => $kat?->id, 'status' => 'Nonaktif']);
            foreach (array_values(array_filter((array) $data['ukuran'])) as $i => $ukuran) {
                $sku = $kode.'-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $ukuran));
                for ($j = 2; ProductVariant::query()->where('sku', $sku)->exists(); $j++) {
                    $sku = $kode.'-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $ukuran)).$j;
                }
                $v = $p->variants()->create(['name' => $ukuran, 'sku' => $sku, 'price' => 0, 'is_active' => false, 'price_pending' => true, 'sort' => $i]);
                $v->refresh()->item?->forceFill(['flow' => 'KM'])->save();
            }
            \App\Support\Aktivitas::aksi('Katalog', 'Produk baru dari Kemas produk: '.$p->name, $p);

            return $p->id;
        });
    }
}
