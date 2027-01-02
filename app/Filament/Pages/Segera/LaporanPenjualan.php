<?php

namespace App\Filament\Pages\Segera;

use Filament\Support\Icons\Heroicon;

class LaporanPenjualan extends HalamanSegera
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Penjualan';

    protected static ?string $title = 'Penjualan';

    protected static string|\UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'segera/laporan-penjualan';

    protected static string $izinLihat = 'pesanan.lihat';

    protected static string $guna = 'Ringkasan kinerja penjualan per periode, kanal, produk, dan pelanggan.';

    protected static array $rencana = [
        'Omzet, jumlah pesanan, dan nilai rata-rata per pesanan',
        'Per kanal: website, chat, marketplace, toko',
        'Per produk, kategori, dan wilayah pengiriman',
        'Pelanggan baru vs pelanggan kembali',
        'Unduh Excel/PDF',
    ];
}
