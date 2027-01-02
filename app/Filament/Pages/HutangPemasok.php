<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\Pembelian;
use App\Filament\Resources\Purchases\PurchaseResource;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Tab "Hutang" di modul Pembelian: membuka daftar nota dengan tab hutang. */
class HutangPemasok extends Page
{
    protected static ?string $cluster = Pembelian::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $navigationLabel = 'Hutang';

    protected static ?string $title = 'Hutang';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'hutang';

    protected string $view = 'filament.pages.kosong';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('pembelian.lihat') && \App\Support\Stok::bolehLihatHarga();
    }

    public static function getNavigationBadge(): ?string
    {
        return \App\Filament\Support\Lencana::hutang();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationItems(): array
    {
        return [
            NavigationItem::make(static::getNavigationLabel())
                ->icon(static::$navigationIcon)->sort(static::$navigationSort)
                ->badge(static::getNavigationBadge(), color: 'danger')
                ->url(fn () => PurchaseResource::getUrl('index', ['tab' => 'hutang']))
                ->isActiveWhen(fn (): bool => request()->routeIs(PurchaseResource::getRouteBaseName().'.index') && request()->query('tab') === 'hutang'),
        ];
    }

    public function mount(): void
    {
        $this->redirect(PurchaseResource::getUrl('index', ['tab' => 'hutang']), navigate: true);
    }
}
