<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class Penggajian extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Penggajian';

    protected static ?string $title = 'Penggajian';

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'segera/penggajian';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Hitung gaji dan upah dari data absensi, lalu catat otomatis ke Keuangan.';

    protected static array $rencana = [
        'Gaji bulanan, upah harian, dan borongan dari absensi',
        'Tunjangan, potongan, kasbon',
        'Slip gaji (PDF / WhatsApp)',
        'Pembayaran tercatat otomatis sebagai "Gaji & upah" di Keuangan',
        'Rekap biaya tenaga per bulan',
    ];
}
