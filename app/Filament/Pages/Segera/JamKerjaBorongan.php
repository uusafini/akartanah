<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class JamKerjaBorongan extends HalamanSegera
{
    protected static ?string $cluster = \App\Filament\Clusters\Sdm::class;

    protected static ?int $navigationSort = 3;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Jam kerja & borongan';

    protected static ?string $title = 'Jam kerja & borongan';

    protected static ?string $slug = 'jam-kerja';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Catat jam kerja per produksi dan per batch bibit, serta hasil borongan per satuan, sebagai dasar upah dan biaya tenaga aktual.';

    protected static array $rencana = [
        'Jam kerja per karyawan per produksi / batch bibit',
        'Hasil borongan per satuan (karung, bibit, kemasan) dengan tarif per satuan',
        'Biaya tenaga aktual masuk ke HPP produksi dan pembibitan',
        'Rekap untuk penggajian',
    ];
}
