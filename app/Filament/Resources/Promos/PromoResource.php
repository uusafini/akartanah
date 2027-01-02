<?php

namespace App\Filament\Resources\Promos;

use App\Filament\Concerns\Berizin;
use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\ProductVariant;
use App\Models\Promo;
use App\Support\Situs;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Promo khusus di beranda: pilih produk/varian (boleh paket), tentukan harga promo, jadwal, dan kuota. */
class PromoResource extends Resource
{
    protected static ?string $navigationLabel = 'Promo khusus';

    use Berizin;

    protected static string $izin = 'promo';

    protected static ?string $model = Promo::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;
    protected static ?string $cluster = \App\Filament\Clusters\Pemasaran::class;


    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'promo khusus';

    protected static ?string $pluralModelLabel = 'Promo khusus';

    protected static ?string $recordTitleAttribute = 'title';

    /** Harga normal dari isi paket di form (selalu dari harga varian terkini). */
    protected static function hargaNormal(Get $get): int
    {
        $items = collect($get('items') ?? [])->filter(fn ($i) => ! empty($i['product_variant_id']));
        if ($items->isEmpty()) {
            return 0;
        }
        $harga = ProductVariant::query()->whereIn('id', $items->pluck('product_variant_id'))->pluck('price', 'id');

        return (int) $items->sum(fn ($i) => (int) ($harga[$i['product_variant_id']] ?? 0) * max(1, (int) ($i['qty'] ?? 1)));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Isi promo')->description('Pilih satu produk atau beberapa produk sekaligus untuk paket. Harga normal dihitung otomatis dari harga varian saat ini.')->schema([
                TextInput::make('title')->label('Judul di kartu')->required()->maxLength(120)
                    ->placeholder('Mis. Starter Kit Panen Kota: 2 Cocopeat Washed + 5 Planter Bag'),
                Repeater::make('items')->label('Produk di dalam promo')->relationship()->orderColumn('sort')
                    ->schema([
                        Select::make('product_variant_id')->label('Produk dan varian')->required()->searchable()->live()
                            ->options(fn () => ProductVariant::query()->with('product:id,name')->where('is_active', true)->get()
                                ->sortBy(fn ($v) => $v->product?->name.' '.$v->name)
                                ->mapWithKeys(fn ($v) => [$v->id => $v->product?->name.' — '.$v->name.' ('.Situs::rupiah($v->price).')']))
                            ->columnSpan(3),
                        TextInput::make('qty')->label('Jumlah')->numeric()->minValue(1)->maxValue(100)->default(1)->required()->live(onBlur: true),
                    ])->columns(4)->minItems(1)->defaultItems(1)->addActionLabel('Tambah produk ke paket')->live(),
                Placeholder::make('normal')->label('Harga normal paket')
                    ->content(fn (Get $get) => Situs::rupiah(static::hargaNormal($get))),
                \App\Filament\Forms\Components\Rupiah::make('promo_price')->label('Harga promo (Rp)')->numeric()->minValue(1)->required()->live(onBlur: true)
                    ->rule(fn (Get $get) => function ($attr, $value, $fail) use ($get) {
                        $normal = static::hargaNormal($get);
                        if ($normal > 0 && (int) $value >= $normal) {
                            $fail('Harga promo harus lebih rendah dari harga normal ('.Situs::rupiah($normal).').');
                        }
                    }),
                Placeholder::make('hemat')->label('Pelanggan hemat')
                    ->content(function (Get $get) {
                        $normal = static::hargaNormal($get);
                        $promo = (int) $get('promo_price');
                        if (! $normal || ! $promo || $promo >= $normal) {
                            return '-';
                        }

                        return Situs::rupiah($normal - $promo).' (HEMAT '.floor(($normal - $promo) / $normal * 100).'%)';
                    }),
            ]),
            Section::make('Tampilan')->columns(2)->schema([
                TextInput::make('badge')->label('Label')->placeholder('Kosongkan untuk otomatis: HEMAT xx%')->maxLength(30),
                TextInput::make('cta_label')->label('Teks tombol')->default('Pesan')->required()->maxLength(20),
                FileUpload::make('image')->label('Gambar (opsional)')->helperText('Kosongkan untuk memakai foto produk pertama.')
                    ->image()->imageResizeMode('contain')->imageResizeTargetWidth('800')->imageResizeTargetHeight('800')->imageResizeUpscale(false)
                    ->disk('public')->directory('media/promo')->columnSpanFull(),
                Toggle::make('show_on_home')->label('Tampil di beranda')->default(true),
                TextInput::make('priority')->label('Urutan')->numeric()->minValue(1)->default(1)->helperText('Bila ada beberapa promo, angka terkecil tampil di beranda.'),
            ]),
            Section::make('Jadwal dan kuota')->columns(2)->schema([
                Select::make('status')->label('Status')->options(Promo::STATUS)->default('Draf')->required()
                    ->helperText('Hanya promo "Aktif" dalam jadwal yang tampil dan bisa dibeli.'),
                Placeholder::make('terpakai')->label('Sudah dipesan')
                    ->content(fn (?Promo $record) => $record ? $record->jumlahTerpakai().' paket'.($record->quota ? ' dari '.$record->quota : '') : '-'),
                DateTimePicker::make('starts_at')->label('Mulai')->seconds(false)->native(false),
                DateTimePicker::make('ends_at')->label('Berakhir')->seconds(false)->native(false)->after('starts_at')
                    ->helperText('Kosongkan bila tanpa batas waktu. Label "Promo berakhir" dan hitung mundur tampil bila diisi.'),
                TextInput::make('quota')->label('Kuota paket')->numeric()->minValue(1)->helperText('Kosongkan bila tanpa batas.'),
                TextInput::make('max_per_order')->label('Maksimal per pesanan')->numeric()->minValue(1)->maxValue(100)->default(5)->required(),
                Textarea::make('notes')->label('Catatan internal')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('items.variant'))
            ->defaultSort('priority')
            ->columns([
                TextColumn::make('title')->label('Promo')->searchable()->weight('bold')->wrap()
                    ->description(fn (Promo $r) => $r->items->count().' produk'),
                TextColumn::make('promo_price')->label('Harga promo')->formatStateUsing(fn ($state) => Situs::rupiah($state))
                    ->description(fn (Promo $r) => 'Normal '.Situs::rupiah($r->hargaNormal())),
                TextColumn::make('hemat')->label('Hemat')->state(fn (Promo $r) => $r->persenHemat() ? $r->persenHemat().'%' : '-'),
                TextColumn::make('keadaan')->label('Keadaan')->badge()
                    ->state(function (Promo $r) {
                        if ($r->status !== 'Aktif') {
                            return $r->status;
                        }
                        if ($r->starts_at && $r->starts_at->isFuture()) {
                            return 'Terjadwal';
                        }
                        if ($r->ends_at && $r->ends_at->isPast()) {
                            return 'Berakhir';
                        }

                        return $r->sisaKuota() === 0 ? 'Kuota habis' : 'Berlaku';
                    })
                    ->color(fn ($state) => match ($state) { 'Berlaku' => 'success', 'Terjadwal' => 'info', 'Berakhir', 'Kuota habis' => 'danger', default => 'gray' }),
                TextColumn::make('ends_at')->label('Berakhir')->dateTime('j M Y H:i')->placeholder('Tanpa batas')->sortable(),
                TextColumn::make('terpakai')->label('Dipesan')->state(fn (Promo $r) => $r->jumlahTerpakai().($r->quota ? ' / '.$r->quota : '')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromos::route('/'),
            'create' => CreatePromo::route('/create'),
            'edit' => EditPromo::route('/{record}/edit'),
        ];
    }
}
