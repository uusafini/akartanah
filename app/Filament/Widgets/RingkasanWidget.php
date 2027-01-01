<?php

namespace App\Filament\Widgets;

use App\Models\Article;
use App\Models\KbItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\Testimonial;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('ringkasan.lihat');
    }

    protected function getStats(): array
    {
        $rp = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');
        $bulanIni = Order::query()->whereNotIn('status', ['Dibatalkan', 'Menunggu bayar'])
            ->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);

        return [
            Stat::make('Penjualan bulan ini', $rp((int) $bulanIni->sum('total')))
                ->description($bulanIni->count().' pesanan lunas'),
            Stat::make('Perlu diproses', Order::query()->whereIn('status', ['Menunggu bayar', 'Dibayar', 'Dikemas'])->count())
                ->description('menunggu bayar, dibayar, atau dikemas'),
            Stat::make('Produk aktif', Product::query()->where('status', 'Aktif')->count())
                ->description(Product::query()->where('status', 'Uji pasar')->count().' uji pasar'),
            Stat::make('Perlu ditinjau', Article::query()->where('status', 'Perlu ditinjau')->count() + Testimonial::query()->where('status', 'Tampil')->where('consent', false)->count())
                ->description('artikel menunggu terbit, testimoni tanpa izin'),
            Stat::make('Basis pengetahuan', KbItem::query()->where('status', 'Aktif')->count().' item')
                ->description(KbItem::query()->whereNotNull('valid_until')->where('valid_until', '<', now())->count().' kedaluwarsa'),
        ];
    }
}
