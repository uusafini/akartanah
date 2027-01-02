<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Katalog": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Katalog extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Katalog';

    protected static ?string $clusterBreadcrumb = 'Katalog';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'katalog';
}
