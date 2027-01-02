<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class AbsensiJamKerja extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Absensi';

    protected static ?string $title = 'Absensi';
    protected static ?string $cluster = \App\Filament\Clusters\Sdm::class;


    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'absensi';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Admin mencatat kehadiran harian semua karyawan dalam satu layar, termasuk izin, sakit, cuti, dan lembur.';

    protected static array $rencana = [
        'Isi kehadiran harian semua karyawan sekaligus',
        'Status: hadir, izin, sakit, cuti, libur, alpa',
        'Jam lembur yang masuk ke penggajian',
        'Saldo dan riwayat cuti tahunan',
        'Rekap bulanan per karyawan',
    ];
}
