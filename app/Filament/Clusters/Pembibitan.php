<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

/** Modul "Pembibitan": satu item di sidebar, sub-menunya tampil sebagai tab di atas halaman. */
class Pembibitan extends Cluster
{
    protected static string|\BackedEnum|null $navigationIcon = 'at-bibit';

    protected static ?string $navigationLabel = 'Pembibitan';

    protected static ?string $clusterBreadcrumb = 'Pembibitan';

    protected static string|\UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'pembibitan';

    public static function getNavigationBadge(): ?string
    {
        return auth()->user()?->can('pembibitan.lihat') && ($n = count(\App\Models\NurseryBatch::jadwalJatuhTempo())) ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
