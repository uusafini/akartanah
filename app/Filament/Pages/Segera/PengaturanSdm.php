<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class PengaturanSdm extends HalamanSegera
{
    protected static ?string $cluster = \App\Filament\Clusters\Sdm::class;

    protected static ?int $navigationSort = 6;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Pengaturan SDM';

    protected static ?string $title = 'Pengaturan SDM';

    protected static ?string $slug = 'pengaturan';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Atur komponen gaji, tarif BPJS, tabel PPh 21 (TER), hari kerja, dan jatah cuti. Bisa diubah bila aturan berganti.';

    protected static array $rencana = [
        'Komponen gaji: pokok, tunjangan, upah harian, lembur, potongan',
        'Tarif BPJS Ketenagakerjaan dan Kesehatan serta batas upahnya',
        'Tabel PPh 21 metode TER dan status PTKP',
        'Hari dan jam kerja, hari libur',
        'Jatah cuti tahunan',
    ];
}
