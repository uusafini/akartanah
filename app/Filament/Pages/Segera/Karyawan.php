<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class Karyawan extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Karyawan';

    protected static ?string $title = 'Karyawan';

    protected static string|\UnitEnum|null $navigationGroup = 'SDM';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'segera/karyawan';

    protected static string $izinLihat = 'keuangan.lihat';

    protected static string $guna = 'Data karyawan tetap, harian, dan borongan beserta jabatan dan tarif upahnya.';

    protected static array $rencana = [
        'Biodata, jabatan, lokasi kerja, tanggal masuk',
        'Jenis: tetap, harian, borongan',
        'Tarif gaji, upah harian, atau upah per satuan',
        'Dokumen (KTP, kontrak) tersimpan privat',
        'Terhubung ke akun pengguna dashboard bila ada',
    ];
}
