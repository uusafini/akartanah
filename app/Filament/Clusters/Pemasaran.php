<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Pemasaran": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Pemasaran extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Pemasaran';

    protected static ?string $clusterBreadcrumb = 'Pemasaran';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'pemasaran';
}
