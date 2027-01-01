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
    use Berizin;

    protected static string $izin = 'website';

    protected static ?string $model = Popup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'popup promo';

    protected static ?string $pluralModelLabel = 'Popup promo';

    protected static ?string $recordTitleAttribute = 'name';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Dasar dan jadwal')->columns(3)->schema([
                TextInput::make('name')->label('Nama internal')->required(),
                Select::make('status')->options(['Aktif' => 'Aktif', 'Draf' => 'Draf', 'Nonaktif' => 'Nonaktif'])->default('Draf')->required(),
                TextInput::make('priority')->label('Urutan prioritas')->numeric()->default(1),
                DatePicker::make('starts_on')->label('Mulai'),
                DatePicker::make('ends_on')->label('Selesai')->afterOrEqual('starts_on'),
                Select::make('frequency')->label('Frekuensi')->options(['sesi' => 'Sekali per kunjungan', 'hari' => 'Sekali per hari', 'sekali' => 'Sekali saja', 'selalu' => 'Setiap kali'])->default('hari'),
                CheckboxList::make('days')->label('Hari tampil (kosong = setiap hari)')->options(['1' => 'Sen', '2' => 'Sel', '3' => 'Rab', '4' => 'Kam', '5' => 'Jum', '6' => 'Sab', '0' => 'Min'])->columns(7)->columnSpanFull(),
                TimePicker::make('time_start')->label('Jam mulai')->seconds(false),
                TimePicker::make('time_end')->label('Jam selesai')->seconds(false),
                TextInput::make('delay_seconds')->label('Lama tunggu khusus (detik)')->numeric()->maxValue(600),
            ]),
            Section::make('Konten')->columns(2)->schema([
                FileUpload::make('image')->label('Gambar')->image()->imageResizeMode('contain')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('1200')->imageResizeUpscale(false)->maxSize(5120)->disk('public')->directory('media/popup'),
                TextInput::make('ribbon')->label('Label pita')->default('🌱 Penawaran spesial'),
                TextInput::make('headline')->label('Teks besar')->placeholder('HEMAT 25%'),
                TextInput::make('subtitle')->label('Subjudul'),
                TextInput::make('title')->label('Judul promo')->required()->columnSpanFull(),
                Textarea::make('description')->label('Keterangan')->rows(2)->columnSpanFull(),
                TextInput::make('price_before')->label('Harga coret (Rp)')->numeric(),
                TextInput::make('price_after')->label('Harga promo (Rp)')->numeric(),
                TextInput::make('voucher_code')->label('Kode voucher'),
                Toggle::make('countdown')->label('Hitung mundur ke tanggal selesai')->default(true),
            ]),
            Section::make('Tombol')->columns(2)->schema([
                TextInput::make('cta_label')->label('Teks tombol')->default('Ambil Promo Sekarang'),
                Select::make('cta_action')->label('Saat diklik')->options(['wa' => 'Buka WhatsApp', 'produk' => 'Buka produk', 'tautan' => 'Buka tautan'])->default('wa')->live(),
                Select::make('product_id')->label('Produk')->relationship('product', 'name')->searchable()->visible(fn (Get $get) => $get('cta_action') === 'produk'),
                TextInput::make('cta_url')->label('Tautan')->visible(fn (Get $get) => $get('cta_action') === 'tautan'),
                TextInput::make('footnote')->label('Catatan kecil')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Popup')->searchable()->description(fn (Popup $r) => $r->title),
                TextColumn::make('starts_on')->label('Mulai')->date('j M Y'),
                TextColumn::make('ends_on')->label('Selesai')->date('j M Y'),
                TextColumn::make('priority')->label('Prioritas')->sortable(),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state): string => match ($state) {
                    'Terbit', 'Aktif', 'Tampil', 'Lolos', 'Selesai', 'Dibayar' => 'success',
                    'Perlu ditinjau', 'Uji pasar', 'Menunggu uji', 'Menunggu bayar', 'Dikemas' => 'warning',
                    'Dikirim' => 'info',
                    'Dibatalkan', 'Ditahan' => 'danger',
                    default => 'gray',
                }),
            ])
            ->filters([

            ])
            ->recordActions([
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
