<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class AbsensiJamKerja extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Absensi & jam kerja';

    protected static ?string $title = 'Absensi & jam kerja';

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'segera/absensi';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Catat kehadiran dan jam kerja harian, termasuk jam kerja di produksi dan pembibitan.';

    protected static array $rencana = [
        'Absen masuk/pulang per hari',
        'Lembur, izin, sakit, cuti',
        'Jam kerja per produksi dan batch bibit (untuk biaya tenaga aktual)',
        'Rekap bulanan per karyawan',
    ];
}
