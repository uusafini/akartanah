<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class PiutangReseller extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Piutang reseller';

    protected static ?string $title = 'Piutang reseller';

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'segera/piutang-reseller';

    protected static string $izinLihat = 'pesanan.lihat';

    protected static string $guna = 'Pantau tagihan reseller dan pembeli B2B yang membayar tempo.';

    protected static array $rencana = [
        'Batas kredit dan tempo per pelanggan',
        'Daftar tagihan jatuh tempo dan terlambat',
        'Catat pembayaran sebagian atau lunas',
        'Pengingat tagihan lewat WhatsApp',
        'Umur piutang (0–30, 31–60, >60 hari)',
    ];
}
