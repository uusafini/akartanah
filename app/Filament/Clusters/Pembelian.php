<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Pembelian": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Pembelian extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Pembelian';

    protected static ?string $clusterBreadcrumb = 'Pembelian';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'pembelian';

    public static function getNavigationBadge(): ?string
    {
        return \App\Support\Stok::bolehLihatHarga() ? \App\Filament\Support\Lencana::hutang() : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
