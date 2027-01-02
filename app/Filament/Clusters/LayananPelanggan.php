<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Layanan pelanggan": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class LayananPelanggan extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedLifebuoy;

    protected static ?string $navigationLabel = 'Layanan pelanggan';

    protected static ?string $clusterBreadcrumb = 'Layanan pelanggan';

    protected static string|\UnitEnum|null $navigationGroup = 'Konten & layanan';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'layanan-pelanggan';

    public static function getNavigationBadge(): ?string
    {
        return \App\Filament\Support\Lencana::testimoni();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
