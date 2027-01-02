<?php

namespace App\Filament\Resources\Batches;

use App\Filament\Resources\Batches\Pages\CreateBatch;
use App\Filament\Resources\Batches\Pages\EditBatch;
use App\Filament\Resources\Batches\Pages\ListBatches;
use App\Models\Batch;
use App\Filament\Concerns\Berizin;
use BackedEnum;
use Filament\Actions\Action;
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
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

class BatchResource extends Resource
{
    use Berizin;

    protected static string $izin = 'batch';

    protected static ?string $model = Batch::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;
    protected static ?string $cluster = \App\Filament\Clusters\Produksi::class;


    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'batch';

    protected static ?string $pluralModelLabel = 'Batch & Kartu Mutu';

    protected static ?string $recordTitleAttribute = 'code';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Batch')->description('Data ini tampil di halaman Cek Batch saat pembeli memindai QR atau mengetik kode di kemasan.')->columns(3)->schema([
                TextInput::make('code')->label('Kode batch')->required()->unique(ignoreRecord: true)->maxLength(40)
                    ->placeholder('GL-CP-2611-08')->regex('/^[A-Za-z0-9-]+$/')
                    ->validationMessages(['regex' => 'Kode hanya boleh huruf, angka, dan tanda strip.']),
                Select::make('product_id')->label('Produk')->relationship('product', 'name')->searchable()->preload(),
                TextInput::make('size')->label('Ukuran / kemasan')->placeholder('Blok 1 kg'),
                TextInput::make('origin')->label('Asal bahan')->placeholder('Sabut: Kec. Cisaga & Rajadesa, Ciamis')->columnSpanFull(),
                DatePicker::make('produced_at')->label('Diproduksi')->native(false)->displayFormat('d M Y'),
                DatePicker::make('packed_at')->label('Dikemas')->native(false)->displayFormat('d M Y'),
                DatePicker::make('best_before')->label('Terbaik dipakai sebelum')->native(false)->displayFormat('M Y')
                    ->helperText('Tampil sebagai bulan dan tahun.'),
            ]),
            Section::make('Hasil uji')->columns(4)->schema([
                Select::make('status')->options(Batch::STATUS)->default('Menunggu uji')->required()->columnSpan(2)
                    ->helperText('Hasil uji hanya ditampilkan ke pembeli bila status Lolos.'),
                TextInput::make('tested_by')->label('Diuji oleh')->placeholder('Tim Mutu Cisaga')->columnSpan(2),
                Repeater::make('extra_tests')->label('Daftar uji')->columnSpanFull()->columns(4)->reorderable()
                    ->addActionLabel('Tambah uji')->defaultItems(0)
                    ->itemLabel(fn (array $state): ?string => trim(($state['uji'] ?? '').' '.($state['hasil'] ?? '')) ?: null)
                    ->schema([
                        TextInput::make('uji')->label('Uji')->required()->placeholder('pH'),
                        TextInput::make('hasil')->label('Hasil')->required()->placeholder('6,1'),
                        TextInput::make('batas')->label('Batas / rentang ideal')->placeholder('5,5 – 6,5'),
                        TextInput::make('metode')->label('Metode')->placeholder('EN 13037'),
                    ]),
                TextInput::make('ph')->label('pH (angka)')->numeric()->step(0.01),
                TextInput::make('ec')->label('EC mS/cm (angka)')->numeric()->step(0.01),
                TextInput::make('moisture')->label('Kadar air % (angka)')->numeric()->step(0.1)
                    ->helperText('Tiga angka ini dipakai kartu ringkas di beranda.')->columnSpan(2),
            ]),
            Section::make('Perjalanan batch')->schema([
                Repeater::make('timeline')->hiddenLabel()->columns(3)->reorderable()->addActionLabel('Tambah tahap')->defaultItems(0)
                    ->itemLabel(fn (array $state): ?string => trim(($state['tanggal'] ?? '').' · '.($state['kegiatan'] ?? ''), ' ·') ?: null)
                    ->schema([
                        TextInput::make('tanggal')->label('Tanggal')->required()->placeholder('18 Nov'),
                        TextInput::make('kegiatan')->label('Kegiatan')->required()->placeholder('Sabut diterima & diperiksa')->columnSpan(2),
                    ]),
                Textarea::make('notes')->label('Catatan untuk pembeli')->rows(2),
            ]),
        ]);
    }

    public static function qrAction(): Action
    {
        return Action::make('qr')->label('QR kemasan')->icon(Heroicon::OutlinedQrCode)->color('gray')
            ->modalHeading(fn (Batch $record) => 'QR Kartu Mutu '.$record->code)
            ->modalDescription('Cetak QR ini di kemasan. Saat dipindai dari HP, pembeli langsung melihat Kartu Mutu batch ini.')
            ->modalSubmitAction(false)->modalCancelActionLabel('Tutup')->modalWidth('sm')
            ->modalContent(fn (Batch $record) => new HtmlString(
                '<div style="display:flex;flex-direction:column;align-items:center;gap:12px">'
                .'<div style="width:240px;background:#fff;padding:8px;border-radius:12px">'.$record->qrSvg().'</div>'
                .'<code style="font-size:13px;word-break:break-all;text-align:center">'.e($record->urlPublik()).'</code>'
                .'<a download="qr-'.e($record->code).'.svg" href="data:image/svg+xml;base64,'.base64_encode('<?xml version="1.0" encoding="UTF-8"?>'.$record->qrSvg()).'" '
                .'style="padding:8px 16px;border-radius:999px;background:#2D4F3E;color:#FAF8EF;font-weight:600;font-size:14px">Unduh QR (SVG)</a>'
                .'<a href="'.e($record->urlPublik()).'" target="_blank" rel="noopener" style="font-size:13px;text-decoration:underline">Buka Kartu Mutu</a>'
                .'</div>'
            ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->weight('bold'),
                TextColumn::make('product.name')->label('Produk')->searchable()->wrap()->description(fn (Batch $r) => $r->size),
                TextColumn::make('packed_at')->label('Dikemas')->date('d M Y')->sortable(),
                TextColumn::make('extra_tests')->label('Uji')->formatStateUsing(fn ($state, Batch $r) => count($r->hasilUji()).' uji'),
                TextColumn::make('status')->label('Status')->badge()->color(fn (string $state): string => match ($state) {
                    'Lolos' => 'success',
                    'Menunggu uji' => 'warning',
                    'Ditahan' => 'danger',
                    default => 'gray',
                }),
            ])
            ->filters([
                SelectFilter::make('status')->options(Batch::STATUS),
            ])
            ->recordActions([
                static::qrAction(),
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
            'create' => CreateBatch::route('/create'),
            'edit' => EditBatch::route('/{record}/edit'),
            'index' => ListBatches::route('/'),
        ];
    }
}
