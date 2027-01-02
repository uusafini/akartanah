<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Produksi": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Produksi extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $navigationLabel = 'Produksi';

    protected static ?string $clusterBreadcrumb = 'Produksi';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'produksi';
}
