<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Gudang": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Gudang extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Gudang';

    protected static ?string $clusterBreadcrumb = 'Gudang';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'gudang';
}
