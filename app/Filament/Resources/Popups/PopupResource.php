<?php

namespace App\Filament\Resources\Popups;

use App\Filament\Resources\Popups\Pages\CreatePopup;
use App\Filament\Resources\Popups\Pages\EditPopup;
use App\Filament\Resources\Popups\Pages\ListPopups;
use App\Models\Popup;
use App\Filament\Concerns\Berizin;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

class PopupResource extends Resource
{
    protected static ?string $navigationLabel = 'Popup promo';

    use Berizin;

    protected static string $izin = 'website';

    protected static ?string $model = Popup::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;
    protected static ?string $cluster = \App\Filament\Clusters\Pemasaran::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'popup promo';

    protected static ?string $pluralModelLabel = 'Popup promo';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Dasar dan jadwal')->columns(3)->schema([
                TextInput::make('name')->label('Nama internal')->required(),
                Select::make('status')->options(['Aktif' => 'Aktif', 'Draf' => 'Draf', 'Nonaktif' => 'Nonaktif'])->default('Draf')->required()
                    ->helperText('Hanya popup Aktif yang tampil di website.'),
                TextInput::make('priority')->label('Urutan prioritas')->numeric()->default(1)
                    ->helperText('Angka kecil didahulukan bila beberapa popup berlaku bersamaan.'),
                DatePicker::make('starts_on')->label('Mulai'),
                DatePicker::make('ends_on')->label('Selesai')->afterOrEqual('starts_on'),
                Select::make('frequency')->label('Frekuensi per pengunjung')->options(['sesi' => 'Sekali per kunjungan', 'hari' => 'Sekali per hari', 'sekali' => 'Sekali saja', 'selalu' => 'Setiap kali'])->default('hari'),
                CheckboxList::make('days')->label('Hari tampil (kosong = setiap hari)')->options(['1' => 'Sen', '2' => 'Sel', '3' => 'Rab', '4' => 'Kam', '5' => 'Jum', '6' => 'Sab', '0' => 'Min'])->columns(7)->columnSpanFull(),
                TimePicker::make('time_start')->label('Jam mulai')->seconds(false),
                TimePicker::make('time_end')->label('Jam selesai')->seconds(false),
                TextInput::make('delay_seconds')->label('Lama tunggu khusus (detik)')->numeric()->minValue(0)->maxValue(600)
                    ->helperText('Kosong = ikut Pengaturan situs (bawaan 15 detik).'),
            ]),
            Section::make('Konten')->columns(2)->schema([
                FileUpload::make('image')->label('Gambar')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->disk('public')->directory('media/popup'),
                TextInput::make('ribbon')->label('Label pita')->default('🌱 Penawaran spesial'),
                TextInput::make('headline')->label('Teks besar')->placeholder('HEMAT 25%')->maxLength(24)
                    ->helperText('Persen di sini (mis. 25%) juga muncul sebagai lencana di gambar. Pastikan sesuai potongan sebenarnya.'),
                TextInput::make('subtitle')->label('Subjudul'),
                TextInput::make('title')->label('Judul promo')->required()->columnSpanFull(),
                Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
                \App\Filament\Forms\Components\Rupiah::make('price_before')->label('Harga coret (Rp)')->numeric()->minValue(0)
                    ->helperText('Harus harga normal yang benar-benar berlaku. Kosongkan bila tidak ada.')
                    ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                        $promo = (int) $get('price_after');
                        if ($value !== null && $value !== '' && $promo > 0 && (int) $value <= $promo) {
                            $fail('Harga coret harus lebih tinggi dari harga promo.');
                        }
                    }),
                \App\Filament\Forms\Components\Rupiah::make('price_after')->label('Harga promo (Rp)')->numeric()->minValue(0),
                TextInput::make('voucher_code')->label('Kode voucher'),
                Toggle::make('countdown')->label('Hitung mundur ke tanggal selesai')->default(true)
                    ->helperText('Hanya tampil bila tanggal selesai diisi. Hitung mundur berakhir pukul 23.59 WIB.'),
            ]),
            Section::make('Tombol')->columns(2)->schema([
                TextInput::make('cta_label')->label('Teks tombol')->default('Ambil Promo Sekarang'),
                Select::make('cta_action')->label('Saat diklik')->options(['wa' => 'Buka WhatsApp', 'produk' => 'Buka produk', 'tautan' => 'Buka tautan'])->default('wa')->live(),
                Select::make('product_id')->label('Produk')->relationship('product', 'name')->searchable()->preload()
                    ->visible(fn (Get $get) => $get('cta_action') === 'produk')->required(fn (Get $get) => $get('cta_action') === 'produk'),
                TextInput::make('cta_url')->label('Tautan')->visible(fn (Get $get) => $get('cta_action') === 'tautan')
                    ->required(fn (Get $get) => $get('cta_action') === 'tautan')
                    ->regex('/^(https:\/\/|\/(?!\/))/')->validationMessages(['regex' => 'Tautan harus diawali https:// atau / (halaman di situs ini).'])
                    ->placeholder('/katalog atau https://…'),
                TextInput::make('footnote')->label('Catatan kecil')->columnSpanFull()
                    ->helperText('Kosong = "Berlaku s.d. [tanggal selesai]". Jangan menulis "stok terbatas" bila tidak benar.'),
            ]),
        ]);
    }

    /** Buka beranda dengan popup ini langsung tampil (hanya terlihat oleh tim yang login), tanpa mengubah hitungan frekuensi. */
    public static function aksiPratinjau(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('pratinjau')->label('Pratinjau')->icon(Heroicon::OutlinedEye)->color('gray')
            ->url(fn (Popup $record) => route('beranda', ['pratinjau_popup' => $record->id]))
            ->openUrlInNewTab();
    }

    public static function kartu($record): array
    {
        $kini = $record->status === 'Aktif' && \App\Support\PopupPromo::berlaku($record, now(\App\Support\PopupPromo::ZONA));

        return [
            'gambar' => \App\Support\Gambar::kecil($record->image, 480),
            'rasio' => '4/3',
            'badge' => [$record->status, \App\Filament\Support\Warna::status($record->status)],
            'atas' => $record->headline,
            'judul' => $record->title,
            'sub' => $record->name,
            'lencana' => [$kini ? ['Tampil sekarang', 'success'] : ['Tidak tampil sekarang', 'gray']],
            'meta' => [
                $record->starts_on || $record->ends_on ? trim(($record->starts_on?->translatedFormat('j M') ?? '…').' – '.($record->ends_on?->translatedFormat('j M Y') ?? '…')) : 'Tanpa batas tanggal',
                'Prioritas '.$record->priority,
            ],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateHeading('Belum ada popup promo')->emptyStateDescription('Buat popup untuk menawarkan promo kepada pengunjung website.')->emptyStateIcon(Heroicon::OutlinedMegaphone)
            ->columns([
                TextColumn::make('name')->label('Popup')->searchable()->description(fn (Popup $r) => $r->title),
                TextColumn::make('starts_on')->label('Mulai')->date('j M Y'),
                TextColumn::make('ends_on')->label('Selesai')->date('j M Y'),
                TextColumn::make('priority')->label('Prioritas')->sortable(),
                IconColumn::make('tampil_kini')->label('Tampil sekarang')->boolean()
                    ->state(fn (Popup $r) => $r->status === 'Aktif' && \App\Support\PopupPromo::berlaku($r, now(\App\Support\PopupPromo::ZONA)))
                    ->tooltip('Aktif dan berlaku pada tanggal, hari, dan jam ini (WIB)'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state): string => \App\Filament\Support\Warna::status($state)),
            ])
            ->filters([

            ])
            ->defaultSort('priority')
            ->recordActions([
                static::aksiPratinjau(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreatePopup::route('/create'),
            'edit' => EditPopup::route('/{record}/edit'),
            'index' => ListPopups::route('/'),
        ];
    }
}
