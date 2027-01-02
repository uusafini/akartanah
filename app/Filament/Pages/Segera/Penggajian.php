<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class Penggajian extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Penggajian';

    protected static ?string $title = 'Penggajian';
    protected static ?string $cluster = \App\Filament\Clusters\Sdm::class;


    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'penggajian';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Hitung gaji dan upah dari data absensi, lalu catat otomatis ke Keuangan.';

    protected static array $rencana = [
        'Gaji bulanan, upah harian, dan borongan dihitung dari absensi',
        'PPh 21 metode TER dan iuran BPJS otomatis',
        'Tunjangan, lembur, potongan, dan cicilan kasbon',
        'THR',
        'Slip gaji PDF',
        'Tercatat otomatis sebagai "Gaji & upah" di Keuangan',
    ];
}
