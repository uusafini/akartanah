<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class LogAktivitas extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Log aktivitas';

    protected static ?string $title = 'Log aktivitas';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'segera/log-aktivitas';

    protected static string $izinLihat = 'pengguna.lihat';

    protected static string $guna = 'Jejak siapa mengubah apa dan kapan, terutama untuk data keuangan, harga, dan stok.';

    protected static array $rencana = [
        'Catatan buat/ubah/hapus per data',
        'Nilai sebelum dan sesudah diubah',
        'Filter per pengguna, modul, dan tanggal',
        'Riwayat login',
    ];
}
