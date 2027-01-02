<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class KlaimGaransi extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Klaim garansi';

    protected static ?string $title = 'Klaim garansi';

    protected static string|\UnitEnum|null $navigationGroup = 'Layanan pelanggan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'segera/klaim-garansi';

    protected static string $izinLihat = 'pesanan.lihat';

    protected static string $guna = 'Kelola klaim produk rusak atau tidak sesuai yang diajukan pembeli dari website.';

    protected static array $rencana = [
        'Klaim masuk dari halaman Garansi di website',
        'Cek nomor pesanan dan batch produk',
        'Foto bukti dan catatan pemeriksaan',
        'Keputusan: kirim ulang, refund, atau tolak dengan alasan',
        'Status yang bisa dipantau pembeli',
    ];
}
