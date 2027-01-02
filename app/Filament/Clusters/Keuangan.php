<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Keuangan": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Keuangan extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedWallet;

    protected static ?string $navigationLabel = 'Keuangan';

    protected static ?string $clusterBreadcrumb = 'Keuangan';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan & SDM';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'keuangan';
}
