<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "SDM": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Sdm extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'SDM';

    protected static ?string $clusterBreadcrumb = 'SDM';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan & SDM';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'sdm';
}
