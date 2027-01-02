<?php

namespace App\Filament\Resources\KbItems;

use App\Filament\Resources\KbItems\Pages\CreateKbItem;
use App\Filament\Resources\KbItems\Pages\EditKbItem;
use App\Filament\Resources\KbItems\Pages\ListKbItems;
use App\Models\KbItem;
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

class KbItemResource extends Resource
{
    use Berizin;

    protected static string $izin = 'chat';

    protected static ?string $model = KbItem::class;

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;
    protected static ?string $cluster = \App\Filament\Clusters\ChatAi::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'item pengetahuan';

    protected static ?string $pluralModelLabel = 'Basis pengetahuan';

    protected static ?string $recordTitleAttribute = 'title';

    protected static int $kolomForm = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(static::$kolomForm)->components([
            Section::make('Isi')->columns(2)->schema([
                TextInput::make('title')->label('Judul topik')->required(),
                Select::make('kb_category_id')->label('Kategori')->relationship('category', 'name')->preload(),
                Select::make('type')->label('Jenis')->options(array_combine($j = ['Fakta', 'Tanya jawab', 'Prosedur', 'Harga & biaya', 'Kebijakan', 'Batasan', 'Istilah'], $j))->default('Fakta'),
                TextInput::make('code')->label('Kode')->required()->unique(ignoreRecord: true)
                    ->default(fn () => sprintf('KB-%03d', (KbItem::withTrashed()->count() + 1))),
                Textarea::make('answer')->label('Isi jawaban')->rows(5)->required()->columnSpanFull()
                    ->helperText('Kalimat lengkap yang bisa berdiri sendiri. Tanpa klaim SNI/ISO/halal dan tanpa klaim medis. Format harga "Rp 12.000".'),
                TagsInput::make('questions')->label('Variasi pertanyaan pelanggan')->columnSpanFull(),
                TagsInput::make('keywords')->label('Kata kunci')->columnSpanFull(),
                Textarea::make('limits')->label('Batasan: jangan dikatakan')->rows(2)->columnSpanFull(),
            ]),
            Section::make('Aturan pakai')->columns(3)->schema([
                Select::make('follow_up')->label('Tindak lanjut')->options(['tidak' => 'Tidak ada', 'admin' => 'Tawarkan admin WhatsApp', 'penawaran' => 'Arahkan ke penawaran', 'klaim' => 'Arahkan ke klaim', 'cs' => 'Teruskan ke Customer Care'])->default('tidak'),
                Select::make('personas')->label('Persona (kosong = semua)')->multiple()->options(fn () => \App\Models\Persona::query()->pluck('name', 'code')),
                Select::make('status')->options(['Aktif' => 'Aktif', 'Draf' => 'Draf'])->default('Aktif'),
                Toggle::make('important')->label('Penting'),
                DatePicker::make('valid_until')->label('Berlaku sampai'),
                DatePicker::make('verified_at')->label('Terakhir diverifikasi')->default(now()),
                TextInput::make('source')->label('Sumber informasi')->columnSpan(2),
                Textarea::make('internal_note')->label('Catatan internal')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }

    public static function kartu($record): array
    {
        return [
            'atas' => trim($record->code.' · '.$record->category?->name, ' ·'),
            'judul' => $record->title,
            'kutipan' => \Illuminate\Support\Str::limit(strip_tags((string) $record->answer), 120) ?: null,
            'lencana' => [[$record->status ?: 'Draf', \App\Filament\Support\Warna::status($record->status)], $record->important ? ['Penting', 'warning'] : null],
            'meta' => [$record->type],
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn ($record) => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('code')->label('Kode')->sortable()->searchable(),
                TextColumn::make('title')->label('Topik')->searchable()->wrap()->description(fn (KbItem $r) => Str::limit($r->answer, 100)),
                TextColumn::make('category.name')->label('Kategori')->toggleable(),
                TextColumn::make('type')->label('Jenis')->toggleable(),
                IconColumn::make('important')->label('Penting')->boolean(),
                TextColumn::make('status')->label('Status')->badge()->color(fn (?string $state): string => \App\Filament\Support\Warna::status($state)),
            ])
            ->filters([
                TrashedFilter::make(),
                SelectFilter::make('kb_category_id')->label('Kategori')->relationship('category', 'name'),
                SelectFilter::make('status')->options(['Aktif' => 'Aktif', 'Draf' => 'Draf']),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateKbItem::route('/create'),
            'edit' => EditKbItem::route('/{record}/edit'),
            'view' => \App\Filament\Resources\KbItems\Pages\ViewKbItem::route('/{record}'),
            'index' => ListKbItems::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
