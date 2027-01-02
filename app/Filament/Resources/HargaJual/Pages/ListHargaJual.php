<?php

namespace App\Filament\Resources\HargaJual\Pages;

use App\Filament\Resources\HargaJual\HargaJualResource;
use App\Models\ProductVariant;
use App\Support\Harga;
use App\Support\Stok;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListHargaJual extends ListRecords
{
    protected static string $resource = HargaJualResource::class;

    protected static ?string $title = 'Harga jual';

    protected static ?string $breadcrumb = 'Daftar';

    public function getSubheading(): ?string
    {
        return Harga::bolehUbah()
            ? 'Klik angka harga untuk mengubahnya. Margin dihitung dari HPP terhadap target di Pengaturan situs › Harga jual. Setiap perubahan tercatat di Log aktivitas.'
            : 'Harga jual diatur oleh Owner atau Superadmin. Halaman ini hanya untuk dilihat.';
    }

    /** Varian yang harganya di bawah HPP atau di bawah target margin. */
    protected function perluDicek(): array
    {
        return once(fn () => HargaJualResource::getEloquentQuery()->where('price_pending', false)->get()
            ->filter(fn (ProductVariant $v) => in_array(HargaJualResource::cek($v)['status'], ['rugi', 'tipis'], true))
            ->pluck('id')->all());
    }

    public function getTabs(): array
    {
        $menunggu = ProductVariant::query()->where('price_pending', true)->whereHas('product')->count();
        $tabs = [
            'semua' => Tab::make('Semua')->icon('heroicon-o-squares-2x2'),
            'menunggu' => Tab::make('Menunggu harga')->icon('heroicon-o-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('price_pending', true))
                ->badge($menunggu ?: null)->badgeColor('warning'),
        ];
        if (Stok::bolehLihatHarga()) {
            $cek = $this->perluDicek();
            $tabs['cek'] = Tab::make('Di bawah target')->icon('heroicon-o-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('product_variants.id', $cek ?: [0]))
                ->badge(count($cek) ?: null)->badgeColor('danger');
        }
        $tabs['tayang'] = Tab::make('Tayang')->icon('heroicon-o-eye')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true)->where('price_pending', false));

        return $tabs;
    }
}
