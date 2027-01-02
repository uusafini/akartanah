<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Konten": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Konten extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedNewspaper;

    protected static ?string $navigationLabel = 'Konten';

    protected static ?string $clusterBreadcrumb = 'Konten';

    protected static string|\UnitEnum|null $navigationGroup = 'Konten & layanan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'konten';
}
