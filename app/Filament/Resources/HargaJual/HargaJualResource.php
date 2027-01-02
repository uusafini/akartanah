<?php

namespace App\Filament\Resources\HargaJual;

use App\Filament\Resources\HargaJual\Pages\ListHargaJual;
use App\Filament\Resources\Products\ProductResource;
use App\Models\ProductVariant;
use App\Support\Harga;
use App\Support\Stok;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu tempat untuk mengatur harga jual semua varian. Hanya Owner & Superadmin (izin produk.harga) yang bisa
 * mengubah; Admin hanya melihat. Setiap perubahan tercatat di Log aktivitas.
 */
class HargaJualResource extends Resource
{
    protected static ?string $model = ProductVariant::class;

    protected static ?string $cluster = \App\Filament\Clusters\Katalog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $navigationLabel = 'Harga jual';

    protected static ?string $modelLabel = 'harga jual';

    protected static ?string $pluralModelLabel = 'Harga jual';

    protected static ?string $slug = 'harga-jual';

    protected static ?int $navigationSort = 3;

    public static function getBreadcrumb(): string { return 'Harga jual'; }

    /** @var array<int, array> hasil Harga::cek per varian, agar tidak dihitung berulang dalam satu permintaan */
    protected static array $cekCache = [];

    public static function cek(ProductVariant $v): array
    {
        return static::$cekCache[$v->id] ??= Harga::cek($v);
    }

    public static function canViewAny(): bool
    {
        $u = auth()->user();

        return (bool) ($u?->can('produk.harga') || $u?->can('produk.ubah'));
    }

    public static function canCreate(): bool { return false; }

    public static function canEdit(Model $record): bool { return false; }

    public static function canDelete(Model $record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        if (! Harga::bolehUbah()) {
            return null;
        }
        $n = ProductVariant::query()->where('price_pending', true)->whereHas('product')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string { return 'warning'; }

    public static function getNavigationBadgeTooltip(): ?string { return 'Varian menunggu harga'; }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('product')->with(['product:id,name,code,status,category_id', 'product.category:id,name', 'item'])
            ->orderByDesc('price_pending')->orderBy(\App\Models\Product::query()->select('name')->whereColumn('products.id', 'product_variants.product_id'))->orderBy('sort');
    }

    public static function table(Table $table): Table
    {
        $boleh = Harga::bolehUbah();
        $lihatHpp = Stok::bolehLihatHarga();
        $rp = fn ($n) => $n === null ? '–' : 'Rp '.number_format((float) $n, 0, ',', '.');

        $kolomHarga = $boleh
            ? static::kolomRupiah('price', 'Harga jual (Rp)', wajib: true)
                ->afterStateUpdated(fn (ProductVariant $record) => static::setelahUbah($record))
            : TextColumn::make('price')->label('Harga jual')->alignEnd()->formatStateUsing(fn ($state, ProductVariant $record) => $record->price_pending ? 'Menunggu' : $rp($state));

        $kolomCoret = $boleh
            ? static::kolomRupiah('compare_price', 'Harga coret (Rp)', wajib: false)
                ->tooltip('Kosongkan bila tidak ada. Isi hanya bila harga ini benar pernah berlaku.')
            : TextColumn::make('compare_price')->label('Harga coret')->alignEnd()->formatStateUsing(fn ($state) => $state ? $rp($state) : '–');

        return $table
            ->columns([
                TextColumn::make('product.name')->label('Produk')->searchable()->wrap()
                    ->description(fn (ProductVariant $r) => $r->name.' · '.$r->sku)
                    ->url(fn (ProductVariant $r) => ProductResource::canEdit($r->product) ? ProductResource::getUrl('edit', ['record' => $r->product_id]) : null),
                TextColumn::make('status_harga')->label('Status')->badge()
                    ->state(fn (ProductVariant $r) => $r->price_pending ? 'Menunggu harga' : ($r->is_active ? 'Tayang' : 'Nonaktif'))
                    ->color(fn (string $state) => match ($state) { 'Menunggu harga' => 'warning', 'Tayang' => 'success', default => 'gray' }),
                TextColumn::make('hpp')->label('HPP')->alignEnd()->visible($lihatHpp)
                    ->state(fn (ProductVariant $r) => $rp(($h = static::cek($r)['hpp']) ? round($h) : null)),
                $kolomHarga,
                $kolomCoret,
                TextColumn::make('margin')->label('Margin web')->alignEnd()->badge()->visible($lihatHpp)
                    ->state(fn (ProductVariant $r) => ($m = static::cek($r)['margin']) === null ? '–' : $m.'%')
                    ->color(fn (ProductVariant $r) => match (static::cek($r)['status']) { 'rugi' => 'danger', 'tipis' => 'warning', 'aman' => 'success', default => 'gray' })
                    ->tooltip(fn (ProductVariant $r) => 'Target '.static::cek($r)['target'].'% (Pengaturan situs › Harga jual)'),
                TextColumn::make('saran')->label('Saran harga')->alignEnd()->visible($lihatHpp)->color('gray')
                    ->state(fn (ProductVariant $r) => $rp(static::cek($r)['saran'])),
            ])
            ->filters([
                SelectFilter::make('kategori')->label('Kategori')
                    ->options(fn () => \App\Models\Category::query()->orderBy('sort')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->whereHas('product', fn ($p) => $p->where('category_id', $data['value'])) : $query),
            ])
            ->recordActions([
                Action::make('pakaiSaran')->label('Pakai saran')->icon(Heroicon::OutlinedSparkles)->color('gray')->button()->size('sm')
                    ->visible(fn (ProductVariant $r) => $boleh && $lihatHpp && ($s = static::cek($r)['saran']) && (int) $s !== (int) $r->price)
                    ->requiresConfirmation()->modalHeading('Pakai saran harga?')
                    ->modalDescription(fn (ProductVariant $r) => $r->product?->name.' – '.$r->name.': '.$rp($r->price).' → '.$rp(static::cek($r)['saran']).'. Harga coret dikosongkan bila tidak lagi lebih tinggi.')
                    ->action(function (ProductVariant $record) {
                        $baru = (int) static::cek($record)['saran'];
                        $record->price = $baru;
                        if ($record->compare_price && $record->compare_price <= $baru) {
                            $record->compare_price = null;
                        }
                        $record->save();
                        static::setelahUbah($record);
                    }),
            ])
            ->paginated([25, 50, 100])->defaultPaginationPageOption(50)
            ->emptyStateHeading('Tidak ada varian')
            ->emptyStateIcon(Heroicon::OutlinedCurrencyDollar);
    }

    /** Kolom harga yang bisa diketik langsung, tampil dengan titik ribuan ("39.000"), tersimpan sebagai angka. */
    protected static function kolomRupiah(string $kolom, string $label, bool $wajib): TextInputColumn
    {
        return TextInputColumn::make($kolom)->label($label)->width('9rem')->type('text')
            ->mask(\Filament\Support\RawJs::make('$money($input, \',\', \'.\', 0)'))
            ->extraInputAttributes(['inputmode' => 'numeric', 'x-on:focus' => '$el.select()', 'class' => 'at-rupiah'])
            ->getStateUsing(fn (ProductVariant $record) => $record->{$kolom} ? \App\Support\Rupiah::format($record->{$kolom}) : ($wajib ? '0' : null))
            ->rules(fn (ProductVariant $record) => [function (string $attribute, mixed $value, \Closure $fail) use ($record, $kolom, $wajib) {
                $n = \App\Support\Rupiah::parse($value, false);
                if ($n === false) {
                    $fail('Isi dengan angka, mis. 39.000.');
                } elseif ($wajib && (! $n || $n < 1)) {
                    $fail('Harga jual wajib diisi, minimal Rp 1.');
                } elseif ($kolom === 'compare_price' && $n && $n <= (int) $record->price) {
                    $fail('Harga coret harus lebih tinggi dari harga jual ('.\App\Support\Rupiah::format($record->price).').');
                }
            }])
            ->updateStateUsing(function (ProductVariant $record, mixed $state) use ($kolom) {
                $n = \App\Support\Rupiah::parse($state, false);
                $record->{$kolom} = $n ?: null;
                if ($kolom === 'price') {
                    $record->price = (int) $n;
                }
                $record->save();

                return $state;
            });
    }

    protected static function setelahUbah(ProductVariant $record): void
    {
        $record->refresh()->load(['product', 'item']);
        unset(static::$cekCache[$record->id]);
        $peringatan = Stok::bolehLihatHarga() ? Harga::peringatan($record) : null;
        $n = Notification::make()->title('Harga disimpan')->body(trim($record->product?->name.' – '.$record->name.': Rp '.number_format((int) $record->price, 0, ',', '.')));
        if ($peringatan) {
            $n->warning()->title('Harga disimpan, tapi perlu dicek')->body($peringatan)->persistent();
        } else {
            $n->success();
        }
        $n->send();
    }

    public static function getPages(): array
    {
        return ['index' => ListHargaJual::route('/')];
    }
}
