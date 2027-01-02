<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class LaporanProduksi extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $navigationLabel = 'Produksi & HPP';

    protected static ?string $title = 'Produksi & HPP';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'segera/laporan-produksi';

    protected static string $izinLihat = 'produksi.lihat';

    protected static string $guna = 'Bandingkan HPP standar resep dengan HPP aktual tiap produksi dan batch bibit.';

    protected static array $rencana = [
        'HPP standar vs aktual per produksi',
        'Selisih pemakaian bahan dan susut',
        'Biaya tenaga dan overhead aktual',
        'Daya tumbuh dan HPP per batch bibit',
        'Tren HPP per produk',
    ];
}
