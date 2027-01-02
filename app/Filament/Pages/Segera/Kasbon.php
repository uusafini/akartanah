<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class Kasbon extends HalamanSegera
{
    protected static ?string $cluster = \App\Filament\Clusters\Sdm::class;

    protected static ?int $navigationSort = 4;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?string $navigationLabel = 'Kasbon';

    protected static ?string $title = 'Kasbon';

    protected static ?string $slug = 'kasbon';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Catat pinjaman karyawan dan cicilannya yang otomatis dipotong dari gaji.';

    protected static array $rencana = [
        'Pengajuan dan persetujuan kasbon',
        'Jumlah cicilan per periode gaji',
        'Potongan otomatis saat penggajian',
        'Sisa kasbon per karyawan',
        'Tercatat sebagai piutang karyawan di Keuangan',
    ];
}
