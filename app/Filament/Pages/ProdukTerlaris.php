<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Support\Situs;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * Daftar "Produk Terlaris" di beranda, dipilih dan diurutkan tim (strategi penjualan).
 * Disimpan di settings (kunci "terlaris"). Urutannya juga dipakai sebagai urutan "Disarankan" di katalog.
 */
class ProdukTerlaris extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?string $navigationLabel = 'Terlaris';

    protected static ?string $title = 'Terlaris';

    public function getSubheading(): ?string
    {
        return 'Urutan produk terlaris pilihan perusahaan yang tampil di halaman pengunjung. Produk teratas tampil paling depan.';
    }
    protected static ?string $cluster = \App\Filament\Clusters\Konten::class;


    protected static ?int $navigationSort = 5;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('promo.lihat');
    }

    public function mount(): void
    {
        $cfg = (array) Setting::ambil('terlaris', []);
        if (empty($cfg['daftar'])) {
            // Belum pernah diatur: mulai dari urutan unggulan yang sudah ada
            $cfg['daftar'] = Product::query()->whereNotNull('featured_rank')->orderBy('featured_rank')
                ->get(['id'])->map(fn ($p) => ['product_id' => $p->id, 'variant_id' => null])->all();
        }
        $this->form->fill([
            'judul' => $cfg['judul'] ?? 'Produk Terlaris',
            'label' => $cfg['label'] ?? 'No. 1 terlaris',
            'daftar' => $cfg['daftar'],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $bolehUbah = (bool) auth()->user()?->can('promo.ubah');

        return $schema->disabled(! $bolehUbah)->components([
            Section::make('Judul bagian')->columns(2)->schema([
                TextInput::make('judul')->label('Judul di beranda')->required()->maxLength(40),
                TextInput::make('label')->label('Label produk pertama')->required()->maxLength(30),
            ]),
            Section::make('Urutan produk')
                ->description('Produk pertama tampil besar, sisanya berurutan di bawahnya. Ubah urutan dengan tombol panah naik/turun, atau tarik ikon di kiri. Disarankan 5 produk.')
                ->schema([
                    Repeater::make('daftar')->hiddenLabel()->reorderable()->reorderableWithButtons()
                        ->minItems(1)->maxItems(10)->defaultItems(0)->addActionLabel('Tambah produk')
                        ->itemLabel(fn (array $state) => ($n = Product::query()->whereKey($state['product_id'] ?? 0)->value('name')) ? $n : 'Produk baru')
                        ->schema([
                            Select::make('product_id')->label('Produk')->required()->searchable()->live()
                                ->options(fn () => Product::query()->whereIn('status', ['Aktif', 'Uji pasar'])->orderBy('name')->pluck('name', 'id'))
                                ->afterStateUpdated(fn ($set) => $set('variant_id', null))
                                ->distinct()
                                ->columnSpan(2),
                            Select::make('variant_id')->label('Varian yang ditampilkan')
                                ->placeholder('Varian pertama')
                                ->options(fn (Get $get) => ProductVariant::query()->where('product_id', $get('product_id'))->where('is_active', true)->orderBy('sort')
                                    ->get()->mapWithKeys(fn ($v) => [$v->id => $v->name.' ('.Situs::rupiah($v->price).')'])),
                        ])->columns(3),
                ]),
        ])->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan urutan')->submit('simpan')
                            ->visible(fn () => (bool) auth()->user()?->can('promo.ubah')),
                        Action::make('lihat')->label('Lihat beranda')->color('gray')->url(fn () => route('beranda'))->openUrlInNewTab(),
                    ]),
                ]),
        ]);
    }

    public function simpan(): void
    {
        abort_unless(auth()->user()?->can('promo.ubah'), 403);
        $d = $this->form->getState();
        $daftar = collect($d['daftar'] ?? [])->values()
            ->map(fn ($b) => ['product_id' => (int) $b['product_id'], 'variant_id' => $b['variant_id'] ? (int) $b['variant_id'] : null])->all();

        DB::transaction(function () use ($d, $daftar) {
            Setting::simpan('terlaris', ['judul' => $d['judul'], 'label' => $d['label'], 'daftar' => $daftar]);
            // Samakan urutan "Disarankan" di katalog
            Product::query()->whereNotNull('featured_rank')->update(['featured_rank' => null]);
            foreach ($daftar as $i => $b) {
                Product::query()->whereKey($b['product_id'])->update(['featured_rank' => $i + 1]);
            }
        });

        Notification::make()->title('Urutan produk terlaris tersimpan')->success()->send();
    }
}
